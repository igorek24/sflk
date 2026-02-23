<?php

/**
 * Dashboard link edit submit action.
 *
 * Handles the POST request to update an existing shortened URL
 * after verifying ownership.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlUpdater;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkEditSubmitAction
{
    /**
     * @param HtmlResponder $responder     The HTML responder for rendering and redirecting.
     * @param SessionInterface $session    The session manager.
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param UrlUpdater    $urlUpdater    The URL update service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly UrlUpdater $urlUpdater,
    ) {}

    /**
     * Handle link edit form submission.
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

        $data = (array) $request->getParsedBody();

        $this->urlUpdater->update($url->id, $data, $userId);

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard/links',
            'success',
            'Link updated successfully.',
        );
    }
}
