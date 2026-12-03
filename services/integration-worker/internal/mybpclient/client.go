package mybpclient

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"strings"
	"time"

	"github.com/mybp/integration-worker/internal/security"
)

// ConflictError representa resposta 409 (ex.: conexão ocupada, lease expirada, fencing inválido).
type ConflictError struct {
	Code              string
	Message           string
	RetryAfterSeconds int
}

func (e *ConflictError) Error() string {
	return fmt.Sprintf("conflict (%s): %s", e.Code, e.Message)
}

type ClaimRequest struct {
	WorkerID      string `json:"worker_id"`
	TenantID      int64  `json:"tenant_id"`
	ConnectionID  int64  `json:"connection_id"`
	ConfigVersion int    `json:"config_version"`
}

type ClaimResponse struct {
	Success       bool           `json:"success"`
	Action        string         `json:"action"` // proceed | cancel | already_terminal
	Reason        string         `json:"reason,omitempty"`
	ExecutionID   string         `json:"execution_id"`
	FencingToken  string         `json:"fencing_token,omitempty"`
	LeaseUntil    string         `json:"lease_until,omitempty"`
	Provider      string         `json:"provider,omitempty"`
	Operation     string         `json:"operation,omitempty"`
	CredentialRef string         `json:"credential_ref,omitempty"`
	AllowedHosts  []string       `json:"allowed_hosts,omitempty"`
	Cursor        string         `json:"cursor,omitempty"`
	Settings      map[string]any `json:"settings,omitempty"`
}

type ImportItem struct {
	ResourceType   string         `json:"resource_type"`
	ExternalID     string         `json:"external_id"`
	SourceOrigin   string         `json:"source_origin"`
	DisplayName    string         `json:"display_name,omitempty"`
	DocumentMasked string         `json:"document_masked,omitempty"`
	Payload        map[string]any `json:"payload,omitempty"`
}

type BatchRequest struct {
	FencingToken     string       `json:"fencing_token"`
	BatchID          string       `json:"batch_id"`
	CheckpointCursor string       `json:"checkpoint_cursor,omitempty"`
	Items            []ImportItem `json:"items"`
}

type BatchResponse struct {
	Success      bool   `json:"success"`
	ExecutionID  string `json:"execution_id"`
	BatchID      string `json:"batch_id"`
	Received     int    `json:"received"`
	Created      int    `json:"created"`
	Updated      int    `json:"updated"`
	Deduplicated int    `json:"deduplicated"`
}

type CompleteRequest struct {
	FencingToken string         `json:"fencing_token"`
	NextCursor   string         `json:"next_cursor,omitempty"`
	HasMore      bool           `json:"has_more"`
	Summary      map[string]any `json:"summary,omitempty"`
}

type FailRequest struct {
	FencingToken      string `json:"fencing_token"`
	ErrorCode         string `json:"error_code"`
	ErrorCategory     string `json:"error_category"`
	ErrorMessage      string `json:"error_message"`
	RetryEligible     bool   `json:"retry_eligible"`
	RetryAfterSeconds int    `json:"retry_after_seconds,omitempty"`
	CheckpointCursor  string `json:"checkpoint_cursor,omitempty"`
}

type FailResponse struct {
	Success   bool   `json:"success"`
	Status    string `json:"status"`
	WillRetry bool   `json:"will_retry"`
}

// API define o contrato do cliente interno para facilitar mocks e testes de contrato.
type API interface {
	Claim(ctx context.Context, executionID string, req ClaimRequest) (ClaimResponse, error)
	SubmitBatch(ctx context.Context, executionID string, req BatchRequest) (BatchResponse, error)
	Complete(ctx context.Context, executionID string, req CompleteRequest) error
	Fail(ctx context.Context, executionID string, req FailRequest) (FailResponse, error)
}

type HTTPClient struct {
	baseURL    string
	httpClient *http.Client
	signer     *security.Signer
	maxBytes   int64
}

func NewHTTPClient(baseURL string, httpClient *http.Client, signer *security.Signer) *HTTPClient {
	if httpClient == nil {
		httpClient = &http.Client{Timeout: 15 * time.Second}
	}
	return &HTTPClient{
		baseURL:    strings.TrimRight(baseURL, "/"),
		httpClient: httpClient,
		signer:     signer,
		maxBytes:   1 << 20, // 1 MiB
	}
}

func (c *HTTPClient) Claim(ctx context.Context, executionID string, req ClaimRequest) (ClaimResponse, error) {
	var resp ClaimResponse
	err := c.postJSON(ctx, fmt.Sprintf("/api/v3/internal/integrations/executions/%s/claim", executionID), req, &resp)
	return resp, err
}

func (c *HTTPClient) SubmitBatch(ctx context.Context, executionID string, req BatchRequest) (BatchResponse, error) {
	var resp BatchResponse
	err := c.postJSON(ctx, fmt.Sprintf("/api/v3/internal/integrations/executions/%s/batches", executionID), req, &resp)
	return resp, err
}

func (c *HTTPClient) Complete(ctx context.Context, executionID string, req CompleteRequest) error {
	return c.postJSON(ctx, fmt.Sprintf("/api/v3/internal/integrations/executions/%s/complete", executionID), req, nil)
}

func (c *HTTPClient) Fail(ctx context.Context, executionID string, req FailRequest) (FailResponse, error) {
	var resp FailResponse
	err := c.postJSON(ctx, fmt.Sprintf("/api/v3/internal/integrations/executions/%s/fail", executionID), req, &resp)
	return resp, err
}

func (c *HTTPClient) postJSON(ctx context.Context, path string, body any, out any) error {
	raw, err := json.Marshal(body)
	if err != nil {
		return fmt.Errorf("marshal request: %w", err)
	}

	req, err := http.NewRequestWithContext(ctx, http.MethodPost, c.baseURL+path, bytes.NewReader(raw))
	if err != nil {
		return fmt.Errorf("create request: %w", err)
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")

	if err := c.signer.SignRequest(req, raw); err != nil {
		return fmt.Errorf("sign request: %w", err)
	}

	resp, err := c.httpClient.Do(req)
	if err != nil {
		return fmt.Errorf("http call %s: %w", path, err)
	}
	defer resp.Body.Close()

	respBytes, err := io.ReadAll(io.LimitReader(resp.Body, c.maxBytes))
	if err != nil {
		return fmt.Errorf("read response: %w", err)
	}

	if resp.StatusCode == http.StatusConflict {
		var errPayload struct {
			Code              string `json:"code"`
			Msg               string `json:"msg"`
			RetryAfterSeconds int    `json:"retry_after_seconds"`
		}
		_ = json.Unmarshal(respBytes, &errPayload)
		return &ConflictError{
			Code:              errPayload.Code,
			Message:           errPayload.Msg,
			RetryAfterSeconds: errPayload.RetryAfterSeconds,
		}
	}

	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		return fmt.Errorf("mybp internal api %s returned status %d: %s",
			path, resp.StatusCode, security.SanitizeMessage(string(respBytes), 200))
	}

	if out != nil && len(respBytes) > 0 {
		if err := json.Unmarshal(respBytes, out); err != nil {
			return fmt.Errorf("decode response: %w", err)
		}
	}
	return nil
}

// IsConflict verifica se o erro retornado é um 409 Conflict da API interna.
func IsConflict(err error) (*ConflictError, bool) {
	var ce *ConflictError
	if errors.As(err, &ce) {
		return ce, true
	}
	return nil, false
}
