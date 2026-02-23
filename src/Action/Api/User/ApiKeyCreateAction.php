<?php

/**
 * API key creation action.
 *
 * Creates a new API key for the authenticated user and returns the raw key.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyCreateAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param ApiKeyManager $apiKeyManager The API key management service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly ApiKeyManager $apiKeyManager,
    ) {
    }

    /**
     * Create a new API key.
     *
     * Accepts a JSON body with "name" (required) and optional "expires_at".
     * Returns 201 with the key metadata including the raw key value,
     * which is only available at creation time.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with created API key data.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $body = (array) $request->getParsedBody();

        $name = (string) ($body['name'] ?? '');
        $expiresAt = isset($body['expires_at']) && $body['expires_at'] !== '' ? (string) $body['expires_at'] : null;

        if ($name === '') {
            return $this->responder->error(
                $response,
                422,
                'Validation Error',
                'The name field is required.',
            );
        }

        // Normalize ISO 8601 to MySQL datetime format
        if ($expiresAt !== null) {
            try {
                $dt = new \DateTimeImmutable($expiresAt);
                $expiresAt = $dt->format('Y-m-d H:i:s');
            } catch (\Exception) {
                return $this->responder->error($response, 422, 'Validation Error', 'Invalid expires_at date format.');
            }
        }

        try {
            $result = $this->apiKeyManager->create($userId, $name, $expiresAt);
        } catch (\RuntimeException $e) {
            $code = (int) ($e->getCode() ?: 500);
            $status = ($code >= 100 && $code < 600) ? $code : 500;
            return $this->responder->error(
                $response,
                $status,
                match ($status) {
                    404 => 'Not Found',
                    default => 'Error',
                },
                $e->getMessage(),
            );
        }

        $keyData = $result['data'];

        return $this->responder->created($response, [
            'id' => $keyData->id,
            'name' => $keyData->name,
            'key' => $result['key'],
            'key_prefix' => $keyData->keyPrefix,
            'expires_at' => $keyData->expiresAt,
            'is_active' => $keyData->isActive,
            'created_at' => $keyData->createdAt,
        ]);
    }
}
