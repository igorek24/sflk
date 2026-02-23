<?php

/**
 * API key list action.
 *
 * Returns all API keys belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Api\User;

use App\Domain\ApiKey\Data\ApiKeyData;
use App\Domain\ApiKey\Service\ApiKeyManager;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiKeyListAction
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
     * List all API keys for the authenticated user.
     *
     * Returns key metadata including the prefix for identification.
     * The full key hash is never exposed in the response.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with API key list.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');

        $keys = $this->apiKeyManager->listForUser($userId);

        $items = array_map(static function (ApiKeyData $key): array {
            return [
                'id' => $key->id,
                'name' => $key->name,
                'key_prefix' => $key->keyPrefix,
                'last_used_at' => $key->lastUsedAt,
                'expires_at' => $key->expiresAt,
                'is_active' => $key->isActive,
                'created_at' => $key->createdAt,
            ];
        }, $keys);

        return $this->responder->json($response, $items);
    }
}
