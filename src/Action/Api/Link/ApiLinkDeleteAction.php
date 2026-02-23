<?php

/**
 * API link deletion action.
 *
 * Soft-deletes a shortened URL identified by its code.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlDeleter;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkDeleteAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param UrlDeleter    $urlDeleter    The URL deletion service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
        private readonly UrlDeleter $urlDeleter,
    ) {
    }

    /**
     * Soft-delete a shortened URL.
     *
     * Verifies that the link exists and belongs to the authenticated user,
     * then delegates to the UrlDeleter service. Returns 204 No Content on success.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "code".
     *
     * @return ResponseInterface 204 response on success, or error response.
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
                'You do not have permission to delete this link.',
            );
        }

        $this->urlDeleter->softDelete($link->id, $userId);

        return $this->responder->noContent($response);
    }
}
