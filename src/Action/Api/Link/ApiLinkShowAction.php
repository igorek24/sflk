<?php

/**
 * API link show action.
 *
 * Returns the details of a single shortened URL identified by its code.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Repository\UrlRepository;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkShowAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param UrlRepository $urlRepository The URL persistence layer.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
    ) {
    }

    /**
     * Show a single shortened URL by its short code.
     *
     * Verifies that the link exists and belongs to the authenticated user.
     * Returns the link data without the password hash.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "code".
     *
     * @return ResponseInterface JSON response with link data or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $code = (string) ($args['code'] ?? '');

        $link = $this->urlRepository->findByShortCode($code);

        if ($link === null) {
            return $this->responder->error(
                $response,
                404,
                'Not Found',
                'The requested link was not found.',
            );
        }

        if ($link->userId !== $userId) {
            return $this->responder->error(
                $response,
                403,
                'Forbidden',
                'You do not have permission to access this link.',
            );
        }

        return $this->responder->json($response, [
            'id' => $link->id,
            'user_id' => $link->userId,
            'original_url' => $link->originalUrl,
            'short_code' => $link->shortCode,
            'custom_alias' => $link->customAlias,
            'title' => $link->title,
            'expires_at' => $link->expiresAt,
            'is_active' => $link->isActive,
            'max_clicks' => $link->maxClicks,
            'click_count' => $link->clickCount,
            'created_at' => $link->createdAt,
            'updated_at' => $link->updatedAt,
        ]);
    }
}
