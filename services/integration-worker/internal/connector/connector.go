package connector

import (
	"context"
	"fmt"
	"sync"
	"time"

	"github.com/mybp/integration-worker/internal/mybpclient"
	"github.com/mybp/integration-worker/internal/ssm"
)

type Capability struct {
	Operation string
	Direction string
	Supported bool
}

type ConnectionConfig struct {
	TenantID     int64
	ConnectionID int64
	ProviderCode string
	Credentials  ssm.Credentials
	AllowedHosts []string
	Settings     map[string]any
	HTTPTimeout  time.Duration
}

type OperationRequest struct {
	ExecutionID   string
	CorrelationID string
	Operation     string
	Cursor        string
	MaxPages      int
	MaxBatchItems int
	Config        ConnectionConfig
}

type OperationResult struct {
	NextCursor       string
	HasMore          bool
	PagesProcessed   int
	RecordsProcessed int
}

// BatchSink envia lotes normalizados de volta ao MyBP.
type BatchSink func(ctx context.Context, batchID string, items []mybpclient.ImportItem, checkpointCursor string) error

// Connector define o contrato extensível de qualquer fornecedor no Hub (PRD §9).
type Connector interface {
	Code() string
	Capabilities() []Capability
	TestConnection(ctx context.Context, cfg ConnectionConfig) error
	Execute(ctx context.Context, req OperationRequest, sink BatchSink) (OperationResult, error)
}

// ErrorCategory classifica erros para retry, suspensão de agendamento ou falha permanente.
type ErrorCategory string

const (
	CategoryTransient           ErrorCategory = "transient"
	CategoryAuth                ErrorCategory = "auth"
	CategoryMFARequired         ErrorCategory = "mfa_required"
	CategoryRateLimit           ErrorCategory = "rate_limit"
	CategoryPermanent           ErrorCategory = "permanent"
	CategorySSRFBlocked         ErrorCategory = "ssrf_blocked"
	CategoryProviderUnavailable ErrorCategory = "provider_unavailable"
)

// ProviderError representa falha classificada retornada por um Connector.
type ProviderError struct {
	Code             string
	Category         ErrorCategory
	Message          string
	RetryEligible    bool
	RetryAfter       time.Duration
	CheckpointCursor string
}

func (e *ProviderError) Error() string {
	return fmt.Sprintf("%s (%s): %s", e.Code, e.Category, e.Message)
}

// Registry resolve providers por código permitido sem acoplamento ao dispatcher (OCP/RF16).
type Registry struct {
	mu        sync.RWMutex
	providers map[string]Connector
}

func NewRegistry(connectors ...Connector) *Registry {
	r := &Registry{providers: make(map[string]Connector, len(connectors))}
	for _, c := range connectors {
		r.Register(c)
	}
	return r
}

func (r *Registry) Register(c Connector) {
	r.mu.Lock()
	defer r.mu.Unlock()
	r.providers[c.Code()] = c
}

func (r *Registry) Resolve(code string) (Connector, bool) {
	r.mu.RLock()
	defer r.mu.RUnlock()
	c, ok := r.providers[code]
	return c, ok
}

// Supports verifica se o connector declara a operação como suportada.
func Supports(c Connector, operation string) bool {
	for _, cap := range c.Capabilities() {
		if cap.Operation == operation && cap.Supported {
			return true
		}
	}
	return false
}
