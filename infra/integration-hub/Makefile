SHELL := /bin/bash
WORKER_DIR := ../../services/integration-worker
DIST_DIR := $(WORKER_DIR)/dist

.PHONY: build test vet fmt clean

build:
	mkdir -p $(DIST_DIR)
	cd $(WORKER_DIR) && CGO_ENABLED=0 GOOS=linux GOARCH=arm64 go build -trimpath -ldflags="-s -w" -tags lambda.norpc -o dist/bootstrap ./cmd/lambda

test:
	cd $(WORKER_DIR) && go test -race -cover ./...

vet:
	cd $(WORKER_DIR) && go vet ./...

fmt:
	cd $(WORKER_DIR) && gofmt -l .

clean:
	rm -rf $(DIST_DIR)
