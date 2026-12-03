package main

import (
	"context"
	"encoding/json"
	"flag"
	"fmt"
	"net/http"
	"net/url"
	"os"
	"strings"

	"github.com/aws/aws-lambda-go/events"
	"github.com/aws/aws-lambda-go/lambda"

	"github.com/mybp/integration-worker/internal/config"
	"github.com/mybp/integration-worker/internal/connector"
	"github.com/mybp/integration-worker/internal/mybpclient"
	"github.com/mybp/integration-worker/internal/observability"
	"github.com/mybp/integration-worker/internal/providers/simulated"
	"github.com/mybp/integration-worker/internal/providers/vrpontomais"
	"github.com/mybp/integration-worker/internal/security"
	"github.com/mybp/integration-worker/internal/ssm"
)

func main() {
	localEventPath := flag.String("local-event", "", "Caminho de arquivo JSON com evento SQS para smoke test local")
	flag.Parse()

	logger := observability.NewLogger(os.Stdout)

	cfg, err := config.LoadFromEnv()
	if err != nil {
		logger.Error("config_load_failed", "error", err.Error())
		os.Exit(1)
	}

	ctx := context.Background()

	var credReader ssm.CredentialReader
	if *localEventPath != "" && cfg.InternalSecret != "" {
		credReader = ssm.NewMemoryStore(nil)
	} else {
		awsStore, storeErr := ssm.NewAWSStore(ctx, cfg.AWSRegion)
		if storeErr != nil {
			logger.Error("aws_ssm_init_failed", "error", storeErr.Error())
			os.Exit(1)
		}
		credReader = awsStore
	}

	hmacSecret := cfg.InternalSecret
	if hmacSecret == "" && cfg.InternalSecretSSM != "" {
		resolved, secretErr := credReader.ReadRawSecret(ctx, cfg.InternalSecretSSM)
		if secretErr != nil {
			logger.Error("hmac_secret_load_failed", "error", secretErr.Error())
			os.Exit(1)
		}
		hmacSecret = strings.TrimSpace(resolved)
	}

	internalHTTPClient, err := buildInternalHTTPClient(cfg)
	if err != nil {
		logger.Error("internal_http_client_init_failed", "error", err.Error())
		os.Exit(1)
	}

	apiClient := mybpclient.NewHTTPClient(
		cfg.MybpBaseURL,
		internalHTTPClient,
		&security.Signer{
			KeyID:  cfg.InternalKeyID,
			Secret: hmacSecret,
		},
	)

	registry := connector.NewRegistry(
		simulated.New(),
		vrpontomais.New(),
	)

	dispatcher := &connector.Dispatcher{
		WorkerID:      cfg.WorkerID,
		API:           apiClient,
		Creds:         credReader,
		Registry:      registry,
		Logger:        logger,
		HTTPTimeout:   cfg.HTTPTimeout,
		MaxPages:      cfg.MaxPagesPerRun,
		MaxBatchItems: cfg.MaxBatchItems,
	}

	handler := func(reqCtx context.Context, sqsEvent events.SQSEvent) (events.SQSEventResponse, error) {
		var failures []events.SQSBatchItemFailure
		for _, record := range sqsEvent.Records {
			requeue, procErr := dispatcher.ProcessMessage(reqCtx, record.Body)
			if requeue {
				failures = append(failures, events.SQSBatchItemFailure{
					ItemIdentifier: record.MessageId,
				})
				if procErr != nil {
					logger.Warn("sqs_item_requeued", "message_id", record.MessageId, "error", procErr.Error())
				}
			}
		}
		return events.SQSEventResponse{BatchItemFailures: failures}, nil
	}

	if *localEventPath != "" {
		raw, readErr := os.ReadFile(*localEventPath)
		if readErr != nil {
			fmt.Fprintf(os.Stderr, "read local event: %v\n", readErr)
			os.Exit(1)
		}
		var evt events.SQSEvent
		if unmarshalErr := json.Unmarshal(raw, &evt); unmarshalErr != nil {
			fmt.Fprintf(os.Stderr, "parse local event: %v\n", unmarshalErr)
			os.Exit(1)
		}
		res, runErr := handler(ctx, evt)
		if runErr != nil {
			fmt.Fprintf(os.Stderr, "handler error: %v\n", runErr)
			os.Exit(1)
		}
		out, _ := json.MarshalIndent(res, "", "  ")
		fmt.Println(string(out))
		return
	}

	lambda.Start(handler)
}

func buildInternalHTTPClient(cfg config.Config) (*http.Client, error) {
	parsed, err := url.Parse(cfg.MybpBaseURL)
	if err != nil || parsed.Hostname() == "" {
		return nil, fmt.Errorf("invalid MYBP_INTERNAL_API_BASE_URL")
	}

	hosts := cfg.AllowedMybpHosts
	if len(hosts) == 0 {
		hosts = []string{strings.ToLower(parsed.Hostname())}
	}

	isLocalEnv := cfg.Environment == "local" || cfg.Environment == "test"

	return security.NewSafeHTTPClient(security.SafeHTTPClientConfig{
		AllowedHosts:    hosts,
		RequireHTTPS:    !isLocalEnv,
		AllowPrivateIPs: isLocalEnv,
		Timeout:         cfg.HTTPTimeout,
	}), nil
}
