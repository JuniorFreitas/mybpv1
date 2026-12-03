package connector_test

import (
	"bytes"
	"context"
	"encoding/json"
	"strings"
	"sync"
	"testing"
	"time"

	"github.com/mybp/integration-worker/internal/connector"
	"github.com/mybp/integration-worker/internal/mybpclient"
	"github.com/mybp/integration-worker/internal/observability"
	"github.com/mybp/integration-worker/internal/providers/simulated"
	"github.com/mybp/integration-worker/internal/providers/vrpontomais"
	"github.com/mybp/integration-worker/internal/ssm"
)

type fakeMybpAPI struct {
	mu           sync.Mutex
	claimResp    mybpclient.ClaimResponse
	claimErr     error
	batchErr     error
	batches      []mybpclient.BatchRequest
	completed    []mybpclient.CompleteRequest
	failures     []mybpclient.FailRequest
	failResponse mybpclient.FailResponse
}

func (f *fakeMybpAPI) Claim(_ context.Context, _ string, _ mybpclient.ClaimRequest) (mybpclient.ClaimResponse, error) {
	f.mu.Lock()
	defer f.mu.Unlock()
	return f.claimResp, f.claimErr
}

func (f *fakeMybpAPI) SubmitBatch(_ context.Context, executionID string, req mybpclient.BatchRequest) (mybpclient.BatchResponse, error) {
	f.mu.Lock()
	defer f.mu.Unlock()
	if f.batchErr != nil {
		return mybpclient.BatchResponse{}, f.batchErr
	}
	f.batches = append(f.batches, req)
	return mybpclient.BatchResponse{
		Success:     true,
		ExecutionID: executionID,
		BatchID:     req.BatchID,
		Received:    len(req.Items),
		Created:     len(req.Items),
	}, nil
}

func (f *fakeMybpAPI) Complete(_ context.Context, _ string, req mybpclient.CompleteRequest) error {
	f.mu.Lock()
	defer f.mu.Unlock()
	f.completed = append(f.completed, req)
	return nil
}

func (f *fakeMybpAPI) Fail(_ context.Context, _ string, req mybpclient.FailRequest) (mybpclient.FailResponse, error) {
	f.mu.Lock()
	defer f.mu.Unlock()
	f.failures = append(f.failures, req)
	return f.failResponse, nil
}

func makeMsg(provider, op string) string {
	raw, _ := json.Marshal(connector.QueueMessage{
		SchemaVersion:  1,
		ExecutionID:    "11111111-1111-4111-8111-111111111111",
		TenantID:       10,
		ConnectionID:   48,
		ConfigVersion:  2,
		Provider:       provider,
		Operation:      op,
		Trigger:        "manual",
		IdempotencyKey: "conn-48-manual-1",
		CorrelationID:  "22222222-2222-4222-8222-222222222222",
	})
	return string(raw)
}

func newDispatcher(api mybpclient.API, secrets map[string]string, logBuf *bytes.Buffer, extra ...connector.Connector) *connector.Dispatcher {
	conns := []connector.Connector{simulated.New(), vrpontomais.New()}
	conns = append(conns, extra...)
	return &connector.Dispatcher{
		WorkerID:      "test-worker",
		API:           api,
		Creds:         ssm.NewMemoryStore(secrets),
		Registry:      connector.NewRegistry(conns...),
		Logger:        observability.NewLogger(logBuf),
		HTTPTimeout:   5 * time.Second,
		MaxPages:      5,
		MaxBatchItems: 100,
		SleepFn:       func(context.Context, time.Duration) error { return nil },
	}
}

func TestDispatcher_SimulatedEmployeesPull_Success(t *testing.T) {
	var logs bytes.Buffer
	api := &fakeMybpAPI{
		claimResp: mybpclient.ClaimResponse{
			Success:       true,
			Action:        "proceed",
			ExecutionID:   "11111111-1111-4111-8111-111111111111",
			FencingToken:  "aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa",
			Provider:      "simulated_portal",
			Operation:     "employees.pull",
			CredentialRef: "/mybp/test/tenant-10/conn-48/v1",
			AllowedHosts:  []string{"simulated.internal.invalid"},
		},
	}

	d := newDispatcher(api, map[string]string{
		"/mybp/test/tenant-10/conn-48/v1": `{"username":"tenant10_user","password":"super_secret_password"}`,
	}, &logs)

	requeue, err := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
	if err != nil || requeue {
		t.Fatalf("expected success without requeue, got requeue=%v err=%v", requeue, err)
	}
	if len(api.batches) != 2 {
		t.Fatalf("expected 2 batches, got %d", len(api.batches))
	}
	if len(api.completed) != 1 || api.completed[0].NextCursor != "2" {
		t.Fatalf("expected complete with NextCursor=2, got %+v", api.completed)
	}
	if strings.Contains(logs.String(), "super_secret_password") {
		t.Fatalf("secret leaked in logs: %s", logs.String())
	}
}

func TestDispatcher_StaleOrCancelledMessageSkipsProvider(t *testing.T) {
	var logs bytes.Buffer
	api := &fakeMybpAPI{
		claimResp: mybpclient.ClaimResponse{
			Success:     true,
			Action:      "cancel",
			Reason:      "stale_config_version",
			ExecutionID: "11111111-1111-4111-8111-111111111111",
		},
	}
	d := newDispatcher(api, nil, &logs)

	requeue, err := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
	if err != nil || requeue {
		t.Fatalf("expected cancel to ack without error, got requeue=%v err=%v", requeue, err)
	}
	if len(api.batches) != 0 || len(api.completed) != 0 || len(api.failures) != 0 {
		t.Fatalf("expected zero downstream calls on cancel")
	}
}

func TestDispatcher_AuthFailureAndMFARequired(t *testing.T) {
	cases := []struct {
		name     string
		user     string
		wantCat  string
		wantCode string
	}{
		{"invalid_credentials", "invalid_user", "auth", "INVALID_CREDENTIALS"},
		{"mfa_required", "mfa_user", "mfa_required", "MFA_CHALLENGE_REQUIRED"},
	}

	for _, tc := range cases {
		t.Run(tc.name, func(t *testing.T) {
			var logs bytes.Buffer
			api := &fakeMybpAPI{
				claimResp: mybpclient.ClaimResponse{
					Success:       true,
					Action:        "proceed",
					ExecutionID:   "11111111-1111-4111-8111-111111111111",
					FencingToken:  "bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb",
					Provider:      "simulated_portal",
					Operation:     "connection.test",
					CredentialRef: "/mybp/test/cred",
				},
				failResponse: mybpclient.FailResponse{Success: true, Status: "failed", WillRetry: false},
			}
			d := newDispatcher(api, map[string]string{
				"/mybp/test/cred": `{"username":"` + tc.user + `","password":"ok"}`,
			}, &logs)

			requeue, err := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "connection.test"))
			if err != nil || requeue {
				t.Fatalf("expected ack without requeue, got requeue=%v err=%v", requeue, err)
			}
			if len(api.failures) != 1 || api.failures[0].ErrorCategory != tc.wantCat || api.failures[0].ErrorCode != tc.wantCode {
				t.Fatalf("unexpected failure report: %+v", api.failures)
			}
		})
	}
}

func TestDispatcher_RateLimitAndInterruptedPagination(t *testing.T) {
	t.Run("rate_limit_requeues_with_retry_after", func(t *testing.T) {
		var logs bytes.Buffer
		api := &fakeMybpAPI{
			claimResp: mybpclient.ClaimResponse{
				Success:       true,
				Action:        "proceed",
				ExecutionID:   "11111111-1111-4111-8111-111111111111",
				FencingToken:  "cccccccc-cccc-4ccc-8ccc-cccccccccccc",
				Provider:      "simulated_portal",
				Operation:     "employees.pull",
				CredentialRef: "/mybp/test/cred",
				Settings:      map[string]any{"scenario": "rate_limit"},
			},
			failResponse: mybpclient.FailResponse{Success: true, Status: "retrying", WillRetry: true},
		}
		d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs)

		requeue, err := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
		if err != nil || !requeue {
			t.Fatalf("expected requeue=true on rate limit, got requeue=%v err=%v", requeue, err)
		}
		if len(api.failures) != 1 || api.failures[0].ErrorCategory != "rate_limit" || api.failures[0].RetryAfterSeconds != 60 {
			t.Fatalf("unexpected rate limit report: %+v", api.failures)
		}
	})

	t.Run("interrupted_pagination_preserves_page1_checkpoint", func(t *testing.T) {
		var logs bytes.Buffer
		api := &fakeMybpAPI{
			claimResp: mybpclient.ClaimResponse{
				Success:       true,
				Action:        "proceed",
				ExecutionID:   "11111111-1111-4111-8111-111111111111",
				FencingToken:  "dddddddd-dddd-4ddd-8ddd-dddddddddddd",
				Provider:      "simulated_portal",
				Operation:     "employees.pull",
				CredentialRef: "/mybp/test/cred",
				Settings:      map[string]any{"scenario": "interrupt_page_2"},
			},
			failResponse: mybpclient.FailResponse{Success: true, Status: "retrying", WillRetry: true},
		}
		d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs)

		requeue, _ := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
		if !requeue {
			t.Fatalf("expected requeue=true on interrupted pagination")
		}
		if len(api.batches) == 0 || api.batches[0].CheckpointCursor != "1" {
			t.Fatalf("expected page 1 batch checkpoint=1, got %+v", api.batches)
		}
		if len(api.failures) != 1 || api.failures[0].CheckpointCursor != "1" {
			t.Fatalf("expected fail checkpoint=1, got %+v", api.failures)
		}
	})
}

func TestDispatcher_SSRFBlockedAndDeactivationConflictAndVrPontomaisFailClosed(t *testing.T) {
	t.Run("ssrf_blocked", func(t *testing.T) {
		var logs bytes.Buffer
		api := &fakeMybpAPI{
			claimResp: mybpclient.ClaimResponse{
				Success:       true,
				Action:        "proceed",
				ExecutionID:   "11111111-1111-4111-8111-111111111111",
				FencingToken:  "eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee",
				Provider:      "simulated_portal",
				Operation:     "employees.pull",
				CredentialRef: "/mybp/test/cred",
				AllowedHosts:  []string{"simulated.internal.invalid"},
				Settings:      map[string]any{"scenario": "ssrf_attempt"},
			},
			failResponse: mybpclient.FailResponse{Success: true, Status: "failed", WillRetry: false},
		}
		d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs)
		requeue, _ := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
		if requeue || len(api.failures) != 1 || api.failures[0].ErrorCategory != "ssrf_blocked" {
			t.Fatalf("expected ssrf_blocked permanent failure, got requeue=%v failures=%+v", requeue, api.failures)
		}
	})

	t.Run("deactivated_mid_execution_aborts_cleanly", func(t *testing.T) {
		var logs bytes.Buffer
		api := &fakeMybpAPI{
			claimResp: mybpclient.ClaimResponse{
				Success:       true,
				Action:        "proceed",
				ExecutionID:   "11111111-1111-4111-8111-111111111111",
				FencingToken:  "ffffffff-ffff-4fff-8fff-ffffffffffff",
				Provider:      "simulated_portal",
				Operation:     "employees.pull",
				CredentialRef: "/mybp/test/cred",
			},
			batchErr: &mybpclient.ConflictError{Code: "CONNECTION_DEACTIVATED_MID_EXECUTION", Message: "cancelled"},
		}
		d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs)
		requeue, err := d.ProcessMessage(context.Background(), makeMsg("simulated_portal", "employees.pull"))
		if requeue || err != nil {
			t.Fatalf("expected clean abort without requeue on batch conflict, got requeue=%v err=%v", requeue, err)
		}
	})

	t.Run("vr_pontomais_fail_closed_pending_poc", func(t *testing.T) {
		var logs bytes.Buffer
		api := &fakeMybpAPI{
			claimResp: mybpclient.ClaimResponse{
				Success:       true,
				Action:        "proceed",
				ExecutionID:   "11111111-1111-4111-8111-111111111111",
				FencingToken:  "12121212-1212-4121-8121-121212121212",
				Provider:      "vr_pontomais",
				Operation:     "employees.pull",
				CredentialRef: "/mybp/test/cred",
			},
			failResponse: mybpclient.FailResponse{Success: true, Status: "failed", WillRetry: false},
		}
		d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs)
		requeue, _ := d.ProcessMessage(context.Background(), makeMsg("vr_pontomais", "employees.pull"))
		if requeue || len(api.failures) != 1 || api.failures[0].ErrorCategory != "provider_unavailable" {
			t.Fatalf("expected vr_pontomais fail-closed provider_unavailable, got requeue=%v failures=%+v", requeue, api.failures)
		}
	})
}

type customExtensibleConnector struct{}

func (c *customExtensibleConnector) Code() string { return "custom_fake_rf16" }
func (c *customExtensibleConnector) Capabilities() []connector.Capability {
	return []connector.Capability{{Operation: "connection.test", Direction: "pull", Supported: true}}
}
func (c *customExtensibleConnector) TestConnection(context.Context, connector.ConnectionConfig) error {
	return nil
}
func (c *customExtensibleConnector) Execute(context.Context, connector.OperationRequest, connector.BatchSink) (connector.OperationResult, error) {
	return connector.OperationResult{}, nil
}

func TestRegistry_ExtensibleWithoutEditingDispatcher_RF16(t *testing.T) {
	var logs bytes.Buffer
	api := &fakeMybpAPI{
		claimResp: mybpclient.ClaimResponse{
			Success:       true,
			Action:        "proceed",
			ExecutionID:   "11111111-1111-4111-8111-111111111111",
			FencingToken:  "34343434-3434-4343-8343-343434343434",
			Provider:      "custom_fake_rf16",
			Operation:     "connection.test",
			CredentialRef: "/mybp/test/cred",
		},
	}
	d := newDispatcher(api, map[string]string{"/mybp/test/cred": `{"username":"ok","password":"ok"}`}, &logs, &customExtensibleConnector{})
	requeue, err := d.ProcessMessage(context.Background(), makeMsg("custom_fake_rf16", "connection.test"))
	if err != nil || requeue || len(api.completed) != 1 {
		t.Fatalf("expected custom provider RF16 to execute seamlessly, got requeue=%v err=%v completed=%d", requeue, err, len(api.completed))
	}
}
