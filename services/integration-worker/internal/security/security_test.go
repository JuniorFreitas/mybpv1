package security

import (
	"bytes"
	"context"
	"crypto/hmac"
	"crypto/sha256"
	"encoding/hex"
	"errors"
	"net/http"
	"net/http/httptest"
	"net/url"
	"strings"
	"testing"
	"time"
)

func TestSanitizer_MasksSecretsAndCPF(t *testing.T) {
	raw := "Falha CPF 123.456.789-01 authorization: Bearer supersecret123 cookie=sid_xyz password=minhasenha"
	sanitized := SanitizeMessage(raw, 500)

	for _, forbidden := range []string{"123.456.789-01", "supersecret123", "sid_xyz", "minhasenha"} {
		if strings.Contains(sanitized, forbidden) {
			t.Fatalf("expected %q to be redacted in %q", forbidden, sanitized)
		}
	}
	if !strings.Contains(sanitized, "***.***.***-**") {
		t.Fatalf("expected masked CPF in %q", sanitized)
	}
	if got := MaskCPF("12345678901"); got != "***.456.***-01" {
		t.Fatalf("unexpected masked cpf: %s", got)
	}
}

func TestSigner_GeneratesValidHMACHeaders(t *testing.T) {
	fixedTime := time.Unix(1764730000, 0).UTC()
	signer := &Signer{
		KeyID:  "v1",
		Secret: "super-secret-key",
		Now:    func() time.Time { return fixedTime },
	}

	body := []byte(`{"worker_id":"w1"}`)
	req, err := http.NewRequest(http.MethodPost, "https://sistema.mybp.com.br/api/v3/internal/integrations/executions/abc/claim", bytes.NewReader(body))
	if err != nil {
		t.Fatalf("new request: %v", err)
	}

	if err := signer.SignRequest(req, body); err != nil {
		t.Fatalf("sign request: %v", err)
	}

	if req.Header.Get(HeaderKeyID) != "v1" {
		t.Fatalf("unexpected key id: %s", req.Header.Get(HeaderKeyID))
	}
	if req.Header.Get(HeaderTimestamp) != "1764730000" {
		t.Fatalf("unexpected timestamp: %s", req.Header.Get(HeaderTimestamp))
	}
	nonce := req.Header.Get(HeaderNonce)
	if len(nonce) < 16 {
		t.Fatalf("expected nonce >= 16 chars, got %q", nonce)
	}

	expectedHashBytes := sha256.Sum256(body)
	expectedHash := hex.EncodeToString(expectedHashBytes[:])
	if req.Header.Get(HeaderContentSHA256) != expectedHash {
		t.Fatalf("body hash mismatch")
	}

	canonical := "POST\n/api/v3/internal/integrations/executions/abc/claim\n1764730000\n" + nonce + "\n" + expectedHash
	mac := hmac.New(sha256.New, []byte("super-secret-key"))
	mac.Write([]byte(canonical))
	expectedSig := hex.EncodeToString(mac.Sum(nil))
	if req.Header.Get(HeaderSignature) != expectedSig {
		t.Fatalf("signature mismatch: got %s want %s", req.Header.Get(HeaderSignature), expectedSig)
	}
}

func TestSafeHTTPClient_BlocksSSRFAndRedirect(t *testing.T) {
	// 1) Bloqueio de host metadata e host fora da allowlist
	client := NewSafeHTTPClient(SafeHTTPClientConfig{
		AllowedHosts: []string{"api.exemplo-autorizado.com"},
		RequireHTTPS: true,
		Timeout:      2 * time.Second,
	})

	req, _ := http.NewRequestWithContext(context.Background(), http.MethodGet, "https://169.254.169.254/latest/meta-data/", nil)
	_, err := client.Do(req)
	if !errors.Is(err, ErrSSRFBlocked) {
		t.Fatalf("expected ErrSSRFBlocked for metadata IP, got %v", err)
	}

	// 2) Bloqueio de HTTP plano quando RequireHTTPS=true
	u, _ := url.Parse("http://api.exemplo-autorizado.com/data")
	err = ValidateOutboundURL(u, map[string]struct{}{"api.exemplo-autorizado.com": {}}, true)
	if !errors.Is(err, ErrSSRFBlocked) {
		t.Fatalf("expected ErrSSRFBlocked for non-HTTPS url, got %v", err)
	}

	// 3) Bloqueio de redirect para host fora da allowlist
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		http.Redirect(w, r, "https://evil.internal.local/steal", http.StatusFound)
	}))
	defer srv.Close()

	srvURL, _ := url.Parse(srv.URL)
	redirectClient := NewSafeHTTPClient(SafeHTTPClientConfig{
		AllowedHosts:    []string{srvURL.Hostname()},
		RequireHTTPS:    false,
		AllowPrivateIPs: true,
		Timeout:         2 * time.Second,
	})
	req2, _ := http.NewRequestWithContext(context.Background(), http.MethodGet, srv.URL, nil)
	_, err = redirectClient.Do(req2)
	if !errors.Is(err, ErrSSRFBlocked) {
		t.Fatalf("expected ErrSSRFBlocked on redirect outside allowlist, got %v", err)
	}
}
