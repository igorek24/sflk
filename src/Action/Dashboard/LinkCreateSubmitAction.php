<?php

/**
 * Dashboard link creation submit action.
 *
 * Handles the POST request to create a new shortened URL,
 * flashes a success message with the generated short URL,
 * and redirects back to the link list.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Service\UrlShortener;
use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkCreateSubmitAction
{
    /**
     * @param HtmlResponder    $responder      The HTML responder for rendering and redirecting.
     * @param SessionInterface $session        The session manager.
     * @param UrlShortener     $urlShortener   The URL shortening service.
     * @param UserRepository   $userRepository The user persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlShortener $urlShortener,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * Handle link creation form submission.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response A redirect response to the link list.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $userRole = (string) $request->getAttribute('role', 'user');
        $data = (array) $request->getParsedBody();

        $expiryExempt = false;
        $user = $this->userRepository->findById($userId);
        if ($user !== null) {
            $expiryExempt = $user->customAliasExpiryExempt;
        }

        $data['domain_id'] = $data['domain_id'] ?? null;

        $urlData = $this->urlShortener->createShortUrl($data, $userId, $userRole, $expiryExempt);

        $shortUrl = $urlData->customAlias ?? $urlData->shortCode;

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard/links',
            'success',
            sprintf('Link created successfully! Short URL: %s', $shortUrl),
        );
    }
}
