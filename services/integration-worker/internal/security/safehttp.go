package security

import (
	"context"
	"crypto/tls"
	"errors"
	"fmt"
	"net"
	"net/http"
	"net/netip"
	"net/url"
	"strings"
	"time"
)

var (
	// ErrSSRFBlocked indica tentativa bloqueada pela política de allowlist / anti-SSRF.
	ErrSSRFBlocked = errors.New("outbound request blocked by SSRF allowlist policy")
)

// SafeHTTPClientConfig controla allowlist e política de saída contra SSRF.
type SafeHTTPClientConfig struct {
	AllowedHosts    []string
	RequireHTTPS    bool
	AllowPrivateIPs bool
	Timeout         time.Duration
}

// NewSafeHTTPClient cria um cliente HTTP isolado por execução com TLS >= 1.2,
// allowlist de hosts, bloqueio de IPs privados/metadata no dialer e validação de redirects.
func NewSafeHTTPClient(cfg SafeHTTPClientConfig) *http.Client {
	allowed := make(map[string]struct{}, len(cfg.AllowedHosts))
	for _, h := range cfg.AllowedHosts {
		trimmed := strings.ToLower(strings.TrimSpace(h))
		if trimmed != "" {
			allowed[trimmed] = struct{}{}
		}
	}

	timeout := cfg.Timeout
	if timeout <= 0 {
		timeout = 15 * time.Second
	}

	dialer := &net.Dialer{
		Timeout:   5 * time.Second,
		KeepAlive: 30 * time.Second,
	}

	transport := &http.Transport{
		TLSClientConfig: &tls.Config{
			MinVersion: tls.VersionTLS12,
		},
		MaxIdleConns:          10,
		IdleConnTimeout:       30 * time.Second,
		TLSHandshakeTimeout:   5 * time.Second,
		ResponseHeaderTimeout: timeout,
		DialContext: func(ctx context.Context, network, addr string) (net.Conn, error) {
			host, port, err := net.SplitHostPort(addr)
			if err != nil {
				return nil, fmt.Errorf("%w: invalid address", ErrSSRFBlocked)
			}

			if !isHostAllowed(host, allowed) {
				return nil, fmt.Errorf("%w: host %s not in allowlist", ErrSSRFBlocked, host)
			}

			ips, err := net.DefaultResolver.LookupIPAddr(ctx, host)
			if err != nil {
				return nil, err
			}
			if len(ips) == 0 {
				return nil, fmt.Errorf("%w: dns returned no ips", ErrSSRFBlocked)
			}

			var safeIP string
			for _, ipAddr := range ips {
				parsed, ok := netip.AddrFromSlice(ipAddr.IP)
				if !ok {
					continue
				}
				parsed = parsed.Unmap()
				if !cfg.AllowPrivateIPs && isBlockedIP(parsed) {
					return nil, fmt.Errorf("%w: private or reserved ip blocked", ErrSSRFBlocked)
				}
				if safeIP == "" {
					safeIP = parsed.String()
				}
			}
			if safeIP == "" {
				return nil, fmt.Errorf("%w: no usable ip", ErrSSRFBlocked)
			}

			return dialer.DialContext(ctx, network, net.JoinHostPort(safeIP, port))
		},
	}

	return &http.Client{
		Timeout:   timeout,
		Transport: transport,
		CheckRedirect: func(req *http.Request, via []*http.Request) error {
			if len(via) >= 3 {
				return fmt.Errorf("%w: too many redirects", ErrSSRFBlocked)
			}
			return ValidateOutboundURL(req.URL, allowed, cfg.RequireHTTPS)
		},
	}
}

// ValidateOutboundURL valida esquema e host antes de disparar qualquer chamada.
func ValidateOutboundURL(u *url.URL, allowed map[string]struct{}, requireHTTPS bool) error {
	if u == nil {
		return fmt.Errorf("%w: empty url", ErrSSRFBlocked)
	}
	scheme := strings.ToLower(u.Scheme)
	if requireHTTPS && scheme != "https" {
		return fmt.Errorf("%w: https is required", ErrSSRFBlocked)
	}
	if scheme != "https" && scheme != "http" {
		return fmt.Errorf("%w: unsupported scheme", ErrSSRFBlocked)
	}
	host := strings.ToLower(u.Hostname())
	if !isHostAllowed(host, allowed) {
		return fmt.Errorf("%w: host %s not allowed", ErrSSRFBlocked, host)
	}
	return nil
}

func isHostAllowed(host string, allowed map[string]struct{}) bool {
	if len(allowed) == 0 {
		return false
	}
	_, ok := allowed[strings.ToLower(strings.TrimSpace(host))]
	return ok
}

func isBlockedIP(ip netip.Addr) bool {
	if !ip.IsValid() {
		return true
	}
	return ip.IsLoopback() ||
		ip.IsPrivate() ||
		ip.IsLinkLocalUnicast() ||
		ip.IsLinkLocalMulticast() ||
		ip.IsMulticast() ||
		ip.IsUnspecified()
}
