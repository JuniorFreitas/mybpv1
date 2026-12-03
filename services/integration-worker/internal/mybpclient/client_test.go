package mybpclient

import (
	"context"
	"encoding/json"
	"net/http"
	"net/http/httptest"
	"testing"

	"github.com/mybp/integration-worker/internal/security"
)

func TestHTTPClient_SignedClaimAndConflict(t *testing.T) {
	var capturedKeyID, capturedSig, capturedPath string

	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		capturedKeyID = r.Header.Get(security.HeaderKeyID)
		capturedSig = r.Header.Get(security.HeaderSignature)
		capturedPath = r.URL.Path

		if r.URL.Path == "/api/v3/internal/integrations/executions/exec-busy/claim" {
			w.WriteHeader(http.StatusConflict)
			_ = json.NewEncoder(w).Encode(map[string]any{
				"success":             false,
				"code":                "CONNECTION_BUSY",
				"msg":                 "busy",
				"retry_after_seconds": 15,
			})
			return
		}

		w.WriteHeader(http.StatusOK)
		_ = json.NewEncoder(w).Encode(ClaimResponse{
			Success:      true,
			Action:       "proceed",
			ExecutionID:  "exec-1",
			FencingToken: "tok-1",
		})
	}))
	defer srv.Close()

	client := NewHTTPClient(srv.URL, srv.Client(), &security.Signer{KeyID: "v1", Secret: "test-secret"})

	resp, err := client.Claim(context.Background(), "exec-1", ClaimRequest{
		WorkerID:      "w1",
		TenantID:      10,
		ConnectionID:  1,
		ConfigVersion: 1,
	})
	if err != nil {
		t.Fatalf("claim error: %v", err)
	}
	if resp.FencingToken != "tok-1" || capturedKeyID != "v1" || capturedSig == "" || capturedPath == "" {
		t.Fatalf("unexpected claim response or headers: %+v key=%s sig=%s", resp, capturedKeyID, capturedSig)
	}

	_, err = client.Claim(context.Background(), "exec-busy", ClaimRequest{WorkerID: "w1", TenantID: 10, ConnectionID: 1, ConfigVersion: 1})
	ce, ok := IsConflict(err)
	if !ok || ce.Code != "CONNECTION_BUSY" || ce.RetryAfterSeconds != 15 {
		t.Fatalf("expected CONNECTION_BUSY conflict, got %v", err)
	}
}
