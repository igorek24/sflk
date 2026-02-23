<?php

/**
 * Dashboard link delete action.
 *
 * Handles soft-deletion of a shortened URL after verifying
 * that the authenticated user owns the link.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlDeleter;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkDeleteAction
{
    /**
     * @param HtmlResponder $responder     The HTML responder for redirecting.
     * @param SessionInterface $session    The session manager.
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param UrlDeleter    $urlDeleter    The URL deletion service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly UrlDeleter $urlDeleter,
    ) {}

    /**
     * Soft-delete a shortened URL.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response A redirect response to the link list.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $code = $args['code'] ?? '';

        $url = $this->urlRepository->findByShortCode($code);

        if ($url === null || $url->userId !== $userId) {
            return $this->responder->redirectWithFlash(
                $response,
                '/dashboard/links',
                'error',
                'Link not found or access denied.',
            );
        }

        $this->urlDeleter->softDelete($url->id, $userId);

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard/links',
            'success',
            'Link deleted successfully.',
        );
    }
}
