<?php

/**
 * API link creation action.
 *
 * Creates a new shortened URL for the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Service\UrlShortener;
use App\Domain\User\Repository\UserRepository;
use App\Responder\JsonResponder;
use App\Service\SiteSettingsReader;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkCreateAction
{
    /**
     * @param JsonResponder        $responder      The JSON API responder.
     * @param UrlShortener         $urlShortener   The URL shortening service.
     * @param UserRepository       $userRepository The user persistence layer.
     * @param SiteSettingsReader   $siteSettings   The site settings reader.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlShortener $urlShortener,
        private readonly UserRepository $userRepository,
        private readonly SiteSettingsReader $siteSettings,
    ) {
    }

    /**
     * Create a new shortened URL.
     *
     * Accepts a JSON body with "original_url" (required), and optional fields:
     * "custom_alias", "title", "expires_at", "password", and "max_clicks".
     * Returns 201 with the created link data including the full short URL.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with created link data.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $userRole = (string) ($request->getAttribute('role') ?? 'user');
        $body = (array) $request->getParsedBody();

        $expiryExempt = false;
        $user = $this->userRepository->findById($userId);
        if ($user !== null) {
            $expiryExempt = $user->customAliasExpiryExempt;
        }

        $data = [
            'original_url' => $body['original_url'] ?? '',
            'custom_alias' => $body['custom_alias'] ?? null,
            'title' => $body['title'] ?? null,
            'expires_at' => $body['expires_at'] ?? null,
            'password' => $body['password'] ?? null,
            'max_clicks' => $body['max_clicks'] ?? null,
            'domain_id' => $body['domain_id'] ?? null,
        ];

        $urlData = $this->urlShortener->createShortUrl($data, $userId, $userRole, $expiryExempt);

        $code = $urlData->customAlias ?? $urlData->shortCode;
        $shortUrl = $this->siteSettings->buildShortUrl($code, $urlData->domainId);

        return $this->responder->created($response, [
            'id' => $urlData->id,
            'user_id' => $urlData->userId,
            'original_url' => $urlData->originalUrl,
            'short_code' => $urlData->shortCode,
            'custom_alias' => $urlData->customAlias,
            'title' => $urlData->title,
            'short_url' => $shortUrl,
            'expires_at' => $urlData->expiresAt,
            'is_active' => $urlData->isActive,
            'max_clicks' => $urlData->maxClicks,
            'click_count' => $urlData->clickCount,
            'created_at' => $urlData->createdAt,
            'updated_at' => $urlData->updatedAt,
        ]);
    }
}
