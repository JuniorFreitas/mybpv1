package connector

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"log/slog"
	"math/rand/v2"
	"time"

	"github.com/mybp/integration-worker/internal/mybpclient"
	"github.com/mybp/integration-worker/internal/security"
	"github.com/mybp/integration-worker/internal/ssm"
)

// QueueMessage segue estritamente o schema_version=1 definido no PRD §9.
type QueueMessage struct {
	SchemaVersion  int    `json:"schema_version"`
	ExecutionID    string `json:"execution_id"`
	TenantID       int64  `json:"tenant_id"`
	ConnectionID   int64  `json:"connection_id"`
	ConfigVersion  int    `json:"config_version"`
	Provider       string `json:"provider"`
	Operation      string `json:"operation"`
	Trigger        string `json:"trigger"`
	IdempotencyKey string `json:"idempotency_key"`
	CorrelationID  string `json:"correlation_id"`
}

// Dispatcher coordena o ciclo completo de uma mensagem SQS (claim -> SSM -> provider -> batches -> complete/fail).
type Dispatcher struct {
	WorkerID      string
	API           mybpclient.API
	Creds         ssm.CredentialReader
	Registry      *Registry
	Logger        *slog.Logger
	HTTPTimeout   time.Duration
	MaxPages      int
	MaxBatchItems int
	SleepFn       func(ctx context.Context, d time.Duration) error
}

// ProcessMessage retorna (requeue bool, err error).
// requeue=true indica à Lambda SQS que deve reportar BatchItemFailure para reentrega/DLQ.
// requeue=false significa que a mensagem deve ser reconhecida/deletada da SQS.
func (d *Dispatcher) ProcessMessage(ctx context.Context, rawBody string) (bool, error) {
	started := time.Now()

	var msg QueueMessage
	if err := json.Unmarshal([]byte(rawBody), &msg); err != nil {
		d.logError("invalid_sqs_payload", msg, err, started)
		return false, fmt.Errorf("decode sqs message: %w", err)
	}
	if msg.SchemaVersion != 1 || msg.ExecutionID == "" || msg.TenantID <= 0 || msg.ConnectionID <= 0 {
		return false, fmt.Errorf("invalid message schema or missing identifiers")
	}

	claim, err := d.API.Claim(ctx, msg.ExecutionID, mybpclient.ClaimRequest{
		WorkerID:      d.WorkerID,
		TenantID:      msg.TenantID,
		ConnectionID:  msg.ConnectionID,
		ConfigVersion: msg.ConfigVersion,
	})
	if err != nil {
		if ce, ok := mybpclient.IsConflict(err); ok {
			d.Logger.Info("claim_conflict_requeue",
				"execution_id", msg.ExecutionID,
				"correlation_id", msg.CorrelationID,
				"tenant_id", msg.TenantID,
				"code", ce.Code,
			)
			return true, err
		}
		d.logError("claim_failed", msg, err, started)
		return true, err
	}

	if claim.Action == "cancel" || claim.Action == "already_terminal" {
		d.Logger.Info("execution_skipped",
			"execution_id", msg.ExecutionID,
			"correlation_id", msg.CorrelationID,
			"tenant_id", msg.TenantID,
			"action", claim.Action,
			"reason", claim.Reason,
		)
		return false, nil
	}

	prov, ok := d.Registry.Resolve(claim.Provider)
	if !ok {
		return d.reportFailure(ctx, msg, claim.FencingToken, &ProviderError{
			Code:          "UNKNOWN_PROVIDER",
			Category:      CategoryPermanent,
			Message:       "provider not registered in worker",
			RetryEligible: false,
		}, started)
	}

	if !Supports(prov, claim.Operation) {
		return d.reportFailure(ctx, msg, claim.FencingToken, &ProviderError{
			Code:          "UNSUPPORTED_CAPABILITY",
			Category:      CategoryProviderUnavailable,
			Message:       "operation not supported or pending discovery for provider",
			RetryEligible: false,
		}, started)
	}

	creds, err := d.Creds.ReadCredentials(ctx, claim.CredentialRef)
	if err != nil {
		return d.reportFailure(ctx, msg, claim.FencingToken, &ProviderError{
			Code:          "SSM_CREDENTIAL_READ_FAILED",
			Category:      CategoryTransient,
			Message:       "unable to load credentials from secure store",
			RetryEligible: true,
		}, started)
	}

	cfg := ConnectionConfig{
		TenantID:     msg.TenantID,
		ConnectionID: msg.ConnectionID,
		ProviderCode: claim.Provider,
		Credentials:  creds,
		AllowedHosts: claim.AllowedHosts,
		Settings:     claim.Settings,
		HTTPTimeout:  d.HTTPTimeout,
	}

	if claim.Operation == "connection.test" {
		err := d.runWithRetries(ctx, func() error {
			return prov.TestConnection(ctx, cfg)
		})
		if err != nil {
			return d.reportFailure(ctx, msg, claim.FencingToken, classifyError(err), started)
		}
		if err := d.API.Complete(ctx, msg.ExecutionID, mybpclient.CompleteRequest{
			FencingToken: claim.FencingToken,
			Summary:      map[string]any{"connection_test": "ok"},
		}); err != nil {
			return true, err
		}
		d.logSuccess(msg, OperationResult{}, started)
		return false, nil
	}

	var result OperationResult
	execErr := d.runWithRetries(ctx, func() error {
		var runErr error
		result, runErr = prov.Execute(ctx, OperationRequest{
			ExecutionID:   msg.ExecutionID,
			CorrelationID: msg.CorrelationID,
			Operation:     claim.Operation,
			Cursor:        claim.Cursor,
			MaxPages:      d.maxPages(),
			MaxBatchItems: d.maxBatchItems(),
			Config:        cfg,
		}, func(sinkCtx context.Context, batchID string, items []mybpclient.ImportItem, checkpointCursor string) error {
			_, submitErr := d.API.SubmitBatch(sinkCtx, msg.ExecutionID, mybpclient.BatchRequest{
				FencingToken:     claim.FencingToken,
				BatchID:          batchID,
				CheckpointCursor: checkpointCursor,
				Items:            items,
			})
			return submitErr
		})
		return runErr
	})

	if execErr != nil {
		if _, isConflict := mybpclient.IsConflict(execErr); isConflict {
			// Lease perdida ou desativada em corrida: não reprocessar sobre fencing revogado.
			d.logError("batch_conflict_aborted", msg, execErr, started)
			return false, nil
		}
		return d.reportFailure(ctx, msg, claim.FencingToken, classifyError(execErr), started)
	}

	if err := d.API.Complete(ctx, msg.ExecutionID, mybpclient.CompleteRequest{
		FencingToken: claim.FencingToken,
		NextCursor:   result.NextCursor,
		HasMore:      result.HasMore,
		Summary: map[string]any{
			"pages_processed":   result.PagesProcessed,
			"records_processed": result.RecordsProcessed,
		},
	}); err != nil {
		if _, isConflict := mybpclient.IsConflict(err); isConflict {
			return false, nil
		}
		return true, err
	}

	d.logSuccess(msg, result, started)
	return false, nil
}

// runWithRetries aplica política PRD §11:
// - Erros de auth: no máximo 1 tentativa de renovação por execução.
// - Erros transitórios/rate_limit: retry curto limitado com backoff + jitter respeitando Retry-After (limitado ao timeout).
func (d *Dispatcher) runWithRetries(ctx context.Context, fn func() error) error {
	authRetries := 0
	transientRetries := 0

	for {
		err := fn()
		if err == nil {
			return nil
		}

		if _, isConflict := mybpclient.IsConflict(err); isConflict {
			return err
		}

		pe := classifyError(err)

		if pe.Category == CategoryAuth && authRetries < 1 {
			authRetries++
			continue
		}

		if (pe.Category == CategoryTransient || pe.Category == CategoryRateLimit) && pe.RetryEligible && transientRetries < 2 {
			delay := pe.RetryAfter
			if delay <= 0 {
				baseMs := 150 * (1 << transientRetries)
				jitterMs := rand.IntN(100)
				delay = time.Duration(baseMs+jitterMs) * time.Millisecond
			}
			// Nunca dormir longamente dentro da Lambda (PRD §11): se Retry-After > 5s, delegar para reentrega via API/SQS.
			if delay > 5*time.Second {
				return pe
			}
			transientRetries++
			if sleepErr := d.sleep(ctx, delay); sleepErr != nil {
				return sleepErr
			}
			continue
		}

		return pe
	}
}

func (d *Dispatcher) reportFailure(ctx context.Context, msg QueueMessage, fencingToken string, pe *ProviderError, started time.Time) (bool, error) {
	retryAfterSec := int(pe.RetryAfter.Seconds())
	if retryAfterSec < 0 {
		retryAfterSec = 0
	}

	failResp, err := d.API.Fail(ctx, msg.ExecutionID, mybpclient.FailRequest{
		FencingToken:      fencingToken,
		ErrorCode:         pe.Code,
		ErrorCategory:     string(pe.Category),
		ErrorMessage:      security.SanitizeMessage(pe.Message, 500),
		RetryEligible:     pe.RetryEligible,
		RetryAfterSeconds: retryAfterSec,
		CheckpointCursor:  pe.CheckpointCursor,
	})
	if err != nil {
		d.logError("report_fail_error", msg, err, started)
		return true, err
	}

	d.Logger.Warn("execution_failed",
		"execution_id", msg.ExecutionID,
		"correlation_id", msg.CorrelationID,
		"tenant_id", msg.TenantID,
		"provider", msg.Provider,
		"operation", msg.Operation,
		"error_code", pe.Code,
		"error_category", string(pe.Category),
		"will_retry", failResp.WillRetry,
		"duration_ms", time.Since(started).Milliseconds(),
	)

	// Reenfileira na SQS apenas se o backend determinou will_retry=true; erros permanentes ou esgotados reconhecem a msg.
	return failResp.WillRetry, nil
}

func (d *Dispatcher) sleep(ctx context.Context, dur time.Duration) error {
	if d.SleepFn != nil {
		return d.SleepFn(ctx, dur)
	}
	timer := time.NewTimer(dur)
	defer timer.Stop()
	select {
	case <-ctx.Done():
		return ctx.Err()
	case <-timer.C:
		return nil
	}
}

func (d *Dispatcher) maxPages() int {
	if d.MaxPages > 0 {
		return d.MaxPages
	}
	return 10
}

func (d *Dispatcher) maxBatchItems() int {
	if d.MaxBatchItems > 0 {
		return d.MaxBatchItems
	}
	return 100
}

func (d *Dispatcher) logSuccess(msg QueueMessage, res OperationResult, started time.Time) {
	d.Logger.Info("execution_succeeded",
		"execution_id", msg.ExecutionID,
		"correlation_id", msg.CorrelationID,
		"tenant_id", msg.TenantID,
		"provider", msg.Provider,
		"operation", msg.Operation,
		"pages", res.PagesProcessed,
		"records", res.RecordsProcessed,
		"duration_ms", time.Since(started).Milliseconds(),
	)
}

func (d *Dispatcher) logError(event string, msg QueueMessage, err error, started time.Time) {
	d.Logger.Error(event,
		"execution_id", msg.ExecutionID,
		"correlation_id", msg.CorrelationID,
		"tenant_id", msg.TenantID,
		"provider", msg.Provider,
		"operation", msg.Operation,
		"error", security.SanitizeMessage(err.Error(), 300),
		"duration_ms", time.Since(started).Milliseconds(),
	)
}

func classifyError(err error) *ProviderError {
	var pe *ProviderError
	if errors.As(err, &pe) {
		return pe
	}
	if errors.Is(err, security.ErrSSRFBlocked) {
		return &ProviderError{
			Code:          "SSRF_BLOCKED",
			Category:      CategorySSRFBlocked,
			Message:       "outbound host blocked by allowlist policy",
			RetryEligible: false,
		}
	}
	if errors.Is(err, context.DeadlineExceeded) || errors.Is(err, context.Canceled) {
		return &ProviderError{
			Code:          "TIMEOUT",
			Category:      CategoryTransient,
			Message:       "provider request timed out",
			RetryEligible: true,
		}
	}
	return &ProviderError{
		Code:          "UNEXPECTED_ERROR",
		Category:      CategoryTransient,
		Message:       security.SanitizeMessage(err.Error(), 300),
		RetryEligible: true,
	}
}
