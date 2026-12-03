package ssm

import (
	"context"
	"encoding/json"
	"fmt"
	"sync"

	"github.com/aws/aws-sdk-go-v2/aws"
	awsconfig "github.com/aws/aws-sdk-go-v2/config"
	awsssm "github.com/aws/aws-sdk-go-v2/service/ssm"
)

// Credentials representa usuário e senha mantidos apenas em memória durante uma execução.
type Credentials struct {
	Username string `json:"username"`
	Password string `json:"password"`
}

// CredentialReader abstrai leitura de credenciais no SSM Parameter Store SecureString.
type CredentialReader interface {
	ReadCredentials(ctx context.Context, parameterPath string) (Credentials, error)
	ReadRawSecret(ctx context.Context, parameterPath string) (string, error)
}

// AWSStore lê parâmetros SecureString do AWS SSM com WithDecryption=true.
type AWSStore struct {
	client *awsssm.Client
}

// NewAWSStore inicializa o cliente SSM usando credenciais IAM da Lambda.
func NewAWSStore(ctx context.Context, region string) (*AWSStore, error) {
	cfg, err := awsconfig.LoadDefaultConfig(ctx, awsconfig.WithRegion(region))
	if err != nil {
		return nil, fmt.Errorf("load aws config: %w", err)
	}
	return &AWSStore{client: awsssm.NewFromConfig(cfg)}, nil
}

func (s *AWSStore) ReadCredentials(ctx context.Context, parameterPath string) (Credentials, error) {
	raw, err := s.ReadRawSecret(ctx, parameterPath)
	if err != nil {
		return Credentials{}, err
	}
	var creds Credentials
	if err := json.Unmarshal([]byte(raw), &creds); err != nil {
		return Credentials{}, fmt.Errorf("decode ssm credentials json: %w", err)
	}
	if creds.Username == "" || creds.Password == "" {
		return Credentials{}, fmt.Errorf("ssm credentials incomplete")
	}
	return creds, nil
}

func (s *AWSStore) ReadRawSecret(ctx context.Context, parameterPath string) (string, error) {
	if parameterPath == "" {
		return "", fmt.Errorf("empty ssm parameter path")
	}
	out, err := s.client.GetParameter(ctx, &awsssm.GetParameterInput{
		Name:           aws.String(parameterPath),
		WithDecryption: aws.Bool(true),
	})
	if err != nil {
		return "", fmt.Errorf("ssm get parameter failed: %w", err)
	}
	if out.Parameter == nil || out.Parameter.Value == nil {
		return "", fmt.Errorf("ssm parameter has empty value")
	}
	return *out.Parameter.Value, nil
}

// MemoryStore é usado exclusivamente em testes unitários/E2E locais sem AWS.
type MemoryStore struct {
	mu      sync.RWMutex
	secrets map[string]string
}

func NewMemoryStore(initial map[string]string) *MemoryStore {
	copyMap := make(map[string]string, len(initial))
	for k, v := range initial {
		copyMap[k] = v
	}
	return &MemoryStore{secrets: copyMap}
}

func (m *MemoryStore) ReadCredentials(_ context.Context, parameterPath string) (Credentials, error) {
	raw, err := m.ReadRawSecret(context.Background(), parameterPath)
	if err != nil {
		return Credentials{}, err
	}
	var creds Credentials
	if err := json.Unmarshal([]byte(raw), &creds); err != nil {
		return Credentials{}, fmt.Errorf("decode credentials: %w", err)
	}
	return creds, nil
}

func (m *MemoryStore) ReadRawSecret(_ context.Context, parameterPath string) (string, error) {
	m.mu.RLock()
	defer m.mu.RUnlock()
	val, ok := m.secrets[parameterPath]
	if !ok {
		return "", fmt.Errorf("parameter not found: %s", parameterPath)
	}
	return val, nil
}
