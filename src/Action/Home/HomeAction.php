<?php

/**
 * Home page action.
 *
 * Renders the homepage with the URL shortening form.
 */

declare(strict_types=1);

namespace App\Action\Home;

use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class HomeAction
{
    /**
     * @param HtmlResponder    $responder The HTML responder for rendering templates.
     * @param SessionInterface $session   The session manager.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Render the homepage with URL shortening form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response The rendered homepage response.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        return $this->responder->render($response, 'home/index.twig', [
            'csrf_name' => $request->getAttribute('csrf_name'),
            'csrf_value' => $request->getAttribute('csrf_value'),
        ]);
    }
}
