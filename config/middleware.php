<?php

/**
 * Global middleware stack registration.
 *
 * Middleware executes in reverse order (last added = first executed).
 * The order here is critical for correct behavior.
 */

declare(strict_types=1);

use App\Middleware\CorsMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\TwigGlobalsMiddleware;
use App\Middleware\ValidationExceptionMiddleware;
use Odan\Session\Middleware\SessionStartMiddleware;
use Selective\BasePath\BasePathMiddleware;
use Slim\App;
use Slim\Csrf\Guard as CsrfMiddleware;
use Slim\Views\TwigMiddleware;

return function (App $app): void {
    $app->add(SecurityHeadersMiddleware::class);
    $app->add(CorsMiddleware::class);
    $app->add(ValidationExceptionMiddleware::class);
    // Inject CSRF tokens, current_path, user, and old input into Twig globals
    // Runs inside Session+CSRF so request attributes are already set
    $app->add(TwigGlobalsMiddleware::class);
    // Session + CSRF (session must start before CSRF; API routes skip CSRF)
    $container = $app->getContainer();
    $app->add(new class($container) implements \Psr\Http\Server\MiddlewareInterface {
        public function __construct(private readonly \Psr\Container\ContainerInterface $container) {}
        public function process(
            \Psr\Http\Message\ServerRequestInterface $request,
            \Psr\Http\Server\RequestHandlerInterface $handler
        ): \Psr\Http\Message\ResponseInterface {
            // Start session
            $session = $this->container->get(\Odan\Session\SessionInterface::class);
            $session->start();

            $path = $request->getUri()->getPath();
            if (str_starts_with($path, '/api/')) {
                return $handler->handle($request);
            }

            // Create CSRF guard on every request using the current $_SESSION.
            // This must not be cached across requests because session destroy
            // (e.g. logout) replaces the $_SESSION array, and a stale reference
            // would cause all subsequent CSRF validations to fail.
            $responseFactory = $this->container->get(\Psr\Http\Message\ResponseFactoryInterface::class);
            $csrf = new CsrfMiddleware($responseFactory, 'csrf', $_SESSION);
            $csrf->setFailureHandler(function ($request, $handler) {
                $accept = $request->getHeaderLine('Accept');
                $response = new \Slim\Psr7\Response();

                if (str_contains($accept, 'application/json')) {
                    $response->getBody()->write(json_encode([
                        'error' => true,
                        'title' => 'CSRF token validation failed',
                        'status' => 403,
                    ]));
                    return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
                }

                $html = <<<'HTML'
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Session Expired</title>
                    <link rel="stylesheet" href="/assets/css/app.css">
                </head>
                <body>
                    <div class="auth-page">
                        <div class="auth-card">
                            <div class="auth-card__body" style="text-align: center; padding: 3rem 2rem;">
                                <div style="font-size: 4rem; margin-bottom: 0.5rem; color: var(--accent); font-weight: 700;">403</div>
                                <h2 style="margin: 0 0 0.75rem; color: var(--text-primary);">Session Expired</h2>
                                <p style="color: var(--text-secondary); margin: 0 0 2rem;">Your session has expired or the form token is invalid. This usually happens when you refresh a form submission or your session timed out.</p>
                                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                                    <a href="javascript:history.back()" class="btn btn--primary" style="padding: 0.75rem 2rem; font-size: 1rem;">Go Back</a>
                                    <a href="/" class="btn btn--ghost" style="padding: 0.75rem 2rem; font-size: 1rem;">Go Home</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </body>
                </html>
                HTML;

                $response->getBody()->write($html);
                return $response->withStatus(403)->withHeader('Content-Type', 'text/html');
            });

            return $csrf->process($request, $handler);
        }
    });
    $app->add(TwigMiddleware::class);
    $app->add(BasePathMiddleware::class);
    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();

    // Error middleware must be added last (outermost)
    $errorMiddleware = $app->addErrorMiddleware(
        $app->getContainer()->get('settings')['error']['display_error_details'],
        $app->getContainer()->get('settings')['error']['log_errors'],
        $app->getContainer()->get('settings')['error']['log_error_details'],
    );
};
