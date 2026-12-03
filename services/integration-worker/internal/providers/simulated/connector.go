package simulated

import (
	"context"
	"fmt"
	"net/http"
	"net/url"
	"strconv"
	"time"

	"github.com/mybp/integration-worker/internal/connector"
	"github.com/mybp/integration-worker/internal/mybpclient"
	"github.com/mybp/integration-worker/internal/security"
)

// Connector implementa um fornecedor simulado determinístico para desenvolvimento,
// testes E2E e validação de todos os cenários do PRD §15 sem depender do VR Pontomais real.
type Connector struct{}

func New() *Connector {
	return &Connector{}
}

func (c *Connector) Code() string {
	return "simulated_portal"
}

func (c *Connector) Capabilities() []connector.Capability {
	return []connector.Capability{
		{Operation: "connection.test", Direction: "pull", Supported: true},
		{Operation: "employees.pull", Direction: "pull", Supported: true},
		{Operation: "attendance.pull", Direction: "pull", Supported: true},
	}
}

func (c *Connector) TestConnection(ctx context.Context, cfg connector.ConnectionConfig) error {
	if err := ctx.Err(); err != nil {
		return err
	}
	return c.validateSimulatedCredentials(cfg)
}

func (c *Connector) Execute(ctx context.Context, req connector.OperationRequest, sink connector.BatchSink) (connector.OperationResult, error) {
	if err := c.validateSimulatedCredentials(req.Config); err != nil {
		return connector.OperationResult{}, err
	}

	scenario := stringSetting(req.Config.Settings, "scenario")

	if scenario == "ssrf_attempt" {
		client := security.NewSafeHTTPClient(security.SafeHTTPClientConfig{
			AllowedHosts: req.Config.AllowedHosts,
			RequireHTTPS: true,
			Timeout:      2 * time.Second,
		})
		target, _ := url.Parse("http://169.254.169.254/latest/meta-data/")
		httpReq, _ := http.NewRequestWithContext(ctx, http.MethodGet, target.String(), nil)
		_, err := client.Do(httpReq)
		if err != nil {
			return connector.OperationResult{}, err
		}
	}

	if scenario == "rate_limit" {
		return connector.OperationResult{}, &connector.ProviderError{
			Code:          "HTTP_429_RATE_LIMITED",
			Category:      connector.CategoryRateLimit,
			Message:       "provider rate limit reached; respecting Retry-After",
			RetryEligible: true,
			RetryAfter:    60 * time.Second,
		}
	}

	startPage := 1
	if req.Cursor != "" {
		if parsed, err := strconv.Atoi(req.Cursor); err == nil && parsed >= 1 {
			startPage = parsed + 1
		}
	}

	totalPages := 2
	if req.MaxPages > 0 && req.MaxPages < totalPages {
		totalPages = req.MaxPages
	}

	processed := 0
	pages := 0
	lastCursor := req.Cursor

	for page := startPage; page <= totalPages; page++ {
		if err := ctx.Err(); err != nil {
			return connector.OperationResult{NextCursor: lastCursor, PagesProcessed: pages, RecordsProcessed: processed}, err
		}

		if scenario == "interrupt_page_2" && page == 2 {
			return connector.OperationResult{
				NextCursor:       lastCursor,
				HasMore:          true,
				PagesProcessed:   pages,
				RecordsProcessed: processed,
			}, &connector.ProviderError{
				Code:             "PAGE_FETCH_INTERRUPTED",
				Category:         connector.CategoryTransient,
				Message:          "connection reset while fetching page 2",
				RetryEligible:    true,
				CheckpointCursor: lastCursor,
			}
		}

		items := buildSyntheticPage(req.Operation, req.Config.TenantID, page)
		cursorVal := strconv.Itoa(page)
		batchID := fmt.Sprintf("%s-p%d", req.Operation, page)

		if err := sink(ctx, batchID, items, cursorVal); err != nil {
			return connector.OperationResult{NextCursor: lastCursor, PagesProcessed: pages, RecordsProcessed: processed}, err
		}

		lastCursor = cursorVal
		pages++
		processed += len(items)
	}

	return connector.OperationResult{
		NextCursor:       lastCursor,
		HasMore:          false,
		PagesProcessed:   pages,
		RecordsProcessed: processed,
	}, nil
}

func (c *Connector) validateSimulatedCredentials(cfg connector.ConnectionConfig) error {
	switch cfg.Credentials.Username {
	case "invalid_user":
		return &connector.ProviderError{
			Code:          "INVALID_CREDENTIALS",
			Category:      connector.CategoryAuth,
			Message:       "authentication rejected by provider",
			RetryEligible: false,
		}
	case "mfa_user":
		return &connector.ProviderError{
			Code:          "MFA_CHALLENGE_REQUIRED",
			Category:      connector.CategoryMFARequired,
			Message:       "provider requires interactive MFA verification",
			RetryEligible: false,
		}
	}
	if cfg.Credentials.Password == "wrong" {
		return &connector.ProviderError{
			Code:          "INVALID_CREDENTIALS",
			Category:      connector.CategoryAuth,
			Message:       "invalid password",
			RetryEligible: false,
		}
	}
	return nil
}

func buildSyntheticPage(operation string, tenantID int64, page int) []mybpclient.ImportItem {
	if operation == "attendance.pull" {
		return []mybpclient.ImportItem{
			{
				ResourceType: "attendance",
				ExternalID:   fmt.Sprintf("att-t%d-p%d-1", tenantID, page),
				SourceOrigin: "simulated_portal",
				DisplayName:  fmt.Sprintf("Registro Ponto Sintetico P%d-1", page),
				Payload: map[string]any{
					"employee_external_id": fmt.Sprintf("emp-t%d-p%d-1", tenantID, page),
					"date":                 "2026-12-03",
					"punches":              []string{"08:00", "12:00", "13:00", "17:00"},
					"synthetic":            true,
				},
			},
		}
	}

	return []mybpclient.ImportItem{
		{
			ResourceType:   "employee",
			ExternalID:     fmt.Sprintf("emp-t%d-p%d-1", tenantID, page),
			SourceOrigin:   "simulated_portal",
			DisplayName:    fmt.Sprintf("Colaborador Sintetico %d-%dA", tenantID, page),
			DocumentMasked: security.MaskCPF("11122233344"),
			Payload: map[string]any{
				"department": "Operacoes",
				"role":       "Analista",
				"active":     true,
				"synthetic":  true,
			},
		},
		{
			ResourceType:   "employee",
			ExternalID:     fmt.Sprintf("emp-t%d-p%d-2", tenantID, page),
			SourceOrigin:   "simulated_portal",
			DisplayName:    fmt.Sprintf("Colaborador Sintetico %d-%dB", tenantID, page),
			DocumentMasked: security.MaskCPF("55566677788"),
			Payload: map[string]any{
				"department": "RH",
				"role":       "Assistente",
				"active":     true,
				"synthetic":  true,
			},
		},
	}
}

func stringSetting(settings map[string]any, key string) string {
	if settings == nil {
		return ""
	}
	v, ok := settings[key]
	if !ok {
		return ""
	}
	s, _ := v.(string)
	return s
}
