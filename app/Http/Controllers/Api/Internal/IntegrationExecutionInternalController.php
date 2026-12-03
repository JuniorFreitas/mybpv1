<?php

namespace App\Http\Controllers\Api\Internal;

use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Domain\IntegrationHub\Services\ExecutionWorkerProtocolService;
use App\Http\Controllers\Controller;
use App\Http\Requests\IntegrationHub\InternalBatchRequest;
use App\Http\Requests\IntegrationHub\InternalClaimRequest;
use App\Http\Requests\IntegrationHub\InternalCompleteRequest;
use App\Http\Requests\IntegrationHub\InternalFailRequest;
use Illuminate\Http\JsonResponse;

class IntegrationExecutionInternalController extends Controller
{
    public function __construct(
        private readonly ExecutionWorkerProtocolService $protocol,
    ) {}

    public function claim(InternalClaimRequest $request, string $execution): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->protocol->claim(
                executionId: $execution,
                workerId: (string) $data['worker_id'],
                expectedTenantId: (int) $data['tenant_id'],
                expectedConnectionId: (int) $data['connection_id'],
                expectedConfigVersion: (int) $data['config_version'],
            );

            return response()->json($result, 200);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function batches(InternalBatchRequest $request, string $execution): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->protocol->applyBatch(
                executionId: $execution,
                fencingToken: (string) $data['fencing_token'],
                batchId: (string) $data['batch_id'],
                items: $data['items'],
                checkpointCursor: $data['checkpoint_cursor'] ?? null,
            );

            return response()->json($result, 200);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function complete(InternalCompleteRequest $request, string $execution): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->protocol->complete(
                executionId: $execution,
                fencingToken: (string) $data['fencing_token'],
                nextCursor: $data['next_cursor'] ?? null,
                hasMore: (bool) ($data['has_more'] ?? false),
                summary: is_array($data['summary'] ?? null) ? $data['summary'] : [],
            );

            return response()->json($result, 200);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function fail(InternalFailRequest $request, string $execution): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->protocol->fail(
                executionId: $execution,
                fencingToken: (string) $data['fencing_token'],
                errorCode: (string) $data['error_code'],
                errorCategory: (string) $data['error_category'],
                errorMessage: (string) $data['error_message'],
                retryEligible: (bool) $data['retry_eligible'],
                retryAfterSeconds: isset($data['retry_after_seconds']) ? (int) $data['retry_after_seconds'] : null,
                checkpointCursor: $data['checkpoint_cursor'] ?? null,
            );

            return response()->json($result, 200);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    private function errorResponse(IntegrationHubException $e): JsonResponse
    {
        return response()->json(array_merge([
            'success' => false,
            'code' => $e->errorCode,
            'msg' => $e->getMessage(),
        ], $e->context), $e->httpStatus);
    }
}
