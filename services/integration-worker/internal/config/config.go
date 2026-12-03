package config

import (
	"fmt"
	"os"
	"strconv"
	"strings"
	"time"
)

// Config centraliza parâmetros operacionais do worker Lambda Go.
type Config struct {
	Environment        string
	WorkerID           string
	MybpBaseURL        string
	InternalKeyID      string
	InternalSecret     string
	InternalSecretSSM  string
	AWSRegion          string
	HTTPTimeout        time.Duration
	MaxPagesPerRun     int
	MaxResponseBytes   int64
	MaxBatchItems      int
	AllowRealPontomais bool
	AllowedMybpHosts   []string
}

// LoadFromEnv carrega e valida variáveis de ambiente com defaults seguros.
func LoadFromEnv() (Config, error) {
	cfg := Config{
		Environment:        getEnv("INTEGRATION_ENV", "dev"),
		WorkerID:           getEnv("INTEGRATION_WORKER_ID", hostnameOrDefault()),
		MybpBaseURL:        strings.TrimRight(os.Getenv("MYBP_INTERNAL_API_BASE_URL"), "/"),
		InternalKeyID:      getEnv("MYBP_INTERNAL_KEY_ID", "v1"),
		InternalSecret:     os.Getenv("MYBP_INTERNAL_SECRET"),
		InternalSecretSSM:  os.Getenv("MYBP_INTERNAL_SECRET_SSM_PATH"),
		AWSRegion:          getEnv("AWS_REGION", "us-east-1"),
		HTTPTimeout:        time.Duration(getEnvInt("INTEGRATION_HTTP_TIMEOUT_SECONDS", 15)) * time.Second,
		MaxPagesPerRun:     getEnvInt("INTEGRATION_MAX_PAGES_PER_RUN", 10),
		MaxResponseBytes:   int64(getEnvInt("INTEGRATION_MAX_RESPONSE_BYTES", 2*1024*1024)),
		MaxBatchItems:      getEnvInt("INTEGRATION_MAX_BATCH_ITEMS", 100),
		AllowRealPontomais: strings.EqualFold(os.Getenv("INTEGRATION_HUB_ALLOW_REAL_PONTOMAIS"), "true"),
		AllowedMybpHosts:   splitCSV(os.Getenv("MYBP_ALLOWED_INTERNAL_HOSTS")),
	}

	if cfg.MybpBaseURL == "" {
		return Config{}, fmt.Errorf("MYBP_INTERNAL_API_BASE_URL is required")
	}
	if cfg.InternalSecret == "" && cfg.InternalSecretSSM == "" {
		return Config{}, fmt.Errorf("either MYBP_INTERNAL_SECRET or MYBP_INTERNAL_SECRET_SSM_PATH must be set")
	}
	if cfg.MaxPagesPerRun <= 0 || cfg.MaxPagesPerRun > 100 {
		cfg.MaxPagesPerRun = 10
	}
	if cfg.MaxBatchItems <= 0 || cfg.MaxBatchItems > 200 {
		cfg.MaxBatchItems = 100
	}

	return cfg, nil
}

func getEnv(key, fallback string) string {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		return v
	}
	return fallback
}

func getEnvInt(key string, fallback int) int {
	raw := strings.TrimSpace(os.Getenv(key))
	if raw == "" {
		return fallback
	}
	v, err := strconv.Atoi(raw)
	if err != nil {
		return fallback
	}
	return v
}

func splitCSV(raw string) []string {
	if strings.TrimSpace(raw) == "" {
		return nil
	}
	parts := strings.Split(raw, ",")
	out := make([]string, 0, len(parts))
	for _, p := range parts {
		if trimmed := strings.TrimSpace(p); trimmed != "" {
			out = append(out, strings.ToLower(trimmed))
		}
	}
	return out
}

func hostnameOrDefault() string {
	if h, err := os.Hostname(); err == nil && h != "" {
		return h
	}
	return "lambda-worker"
}
