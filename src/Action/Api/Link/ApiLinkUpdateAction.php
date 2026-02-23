<?php

/**
 * API link update action.
 *
 * Updates an existing shortened URL identified by its code.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlUpdater;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkUpdateAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param UrlUpdater    $urlUpdater    The URL update service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
        private readonly UrlUpdater $urlUpdater,
    ) {
    }

    /**
     * Update a shortened URL.
     *
     * Looks up the link by its short code, then delegates to the UrlUpdater
     * service to apply and validate the changes. Returns the updated link data.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "code".
     *
     * @return ResponseInterface JSON response with updated link data or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $code = (string) ($args['code'] ?? '');
        $body = (array) $request->getParsedBody();

        $link = $this->urlRepository->findByShortCode($code);

        if ($link === null) {
            return $this->responder->error(
                $response,
                404,
                'Not Found',
                'The requested link was not found.',
            );
        }

        try {
            $updatedLink = $this->urlUpdater->update($link->id, $body, $userId);
        } catch (\RuntimeException $e) {
            $status = $e->getCode() ?: 500;
            return $this->responder->error(
                $response,
                $status,
                match ($status) {
                    403 => 'Forbidden',
                    404 => 'Not Found',
                    default => 'Error',
                },
                $e->getMessage(),
            );
        }

        return $this->responder->json($response, [
            'id' => $updatedLink->id,
            'user_id' => $updatedLink->userId,
            'original_url' => $updatedLink->originalUrl,
            'short_code' => $updatedLink->shortCode,
            'custom_alias' => $updatedLink->customAlias,
            'title' => $updatedLink->title,
            'expires_at' => $updatedLink->expiresAt,
            'is_active' => $updatedLink->isActive,
            'max_clicks' => $updatedLink->maxClicks,
            'click_count' => $updatedLink->clickCount,
            'created_at' => $updatedLink->createdAt,
            'updated_at' => $updatedLink->updatedAt,
        ]);
    }
}
