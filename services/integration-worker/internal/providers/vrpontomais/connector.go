package vrpontomais

import (
	"context"

	"github.com/mybp/integration-worker/internal/connector"
)

// Connector registra o slot arquitetural do fornecedor VR Pontomais no Registry.
//
// IMPORTANTE (PRD §10 e Gate E0):
// Nenhum endpoint, fluxo de login ou payload real é inventado ou inferido.
// Enquanto a POC autorizada (E0) não for concluída com decisão GO e contrato oficial
// validado, todas as capacidades permanecem desabilitadas (fail-closed).
type Connector struct{}

func New() *Connector {
	return &Connector{}
}

func (c *Connector) Code() string {
	return "vr_pontomais"
}

func (c *Connector) Capabilities() []connector.Capability {
	return []connector.Capability{
		{Operation: "connection.test", Direction: "pull", Supported: false},
		{Operation: "employees.pull", Direction: "pull", Supported: false},
		{Operation: "attendance.pull", Direction: "pull", Supported: false},
	}
}

func (c *Connector) TestConnection(_ context.Context, _ connector.ConnectionConfig) error {
	return &connector.ProviderError{
		Code:          "PROVIDER_DISCOVERY_REQUIRED",
		Category:      connector.CategoryProviderUnavailable,
		Message:       "VR Pontomais connector blocked pending authorized E0 POC discovery and contract validation",
		RetryEligible: false,
	}
}

func (c *Connector) Execute(_ context.Context, _ connector.OperationRequest, _ connector.BatchSink) (connector.OperationResult, error) {
	return connector.OperationResult{}, &connector.ProviderError{
		Code:          "PROVIDER_DISCOVERY_REQUIRED",
		Category:      connector.CategoryProviderUnavailable,
		Message:       "VR Pontomais connector blocked pending authorized E0 POC discovery and contract validation",
		RetryEligible: false,
	}
}
