<?php

/**
 * Dashboard settings action.
 *
 * Displays the user settings form populated with the current
 * profile data of the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SettingsAction
{
    /**
     * @param HtmlResponder    $responder      The HTML responder for rendering templates.
     * @param SessionInterface $session        The session manager.
     * @param UserRepository   $userRepository The user persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * Show the user settings form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response The rendered settings form response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');

        $userData = $this->userRepository->findById($userId);

        if ($userData === null) {
            return $this->responder->redirectWithFlash($response, '/login', 'error', 'User not found.');
        }

        return $this->responder->render($response, 'dashboard/settings.twig', [
            'profile' => $userData->toArray(),
        ]);
    }
}
