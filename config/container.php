<?php

/**
 * PHP-DI container definitions for the Slim 4 URL shortener application.
 *
 * All service definitions use factory functions with autowiring support.
 * Settings are loaded from config/settings.php via environment variables.
 */

use App\Factory\LoggerFactory;
use App\Routing\JwtAuth;
use App\Service\SiteSettingsReader;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Log\LoggerInterface;
use Selective\BasePath\BasePathMiddleware;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Middleware\ErrorMiddleware;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;
use Odan\Session\PhpSession;
use Odan\Session\SessionInterface;
use Odan\Session\Middleware\SessionStartMiddleware;
use Slim\Csrf\Guard as CsrfMiddleware;
use Symfony\Component\Console\Application;
use App\Support\Mail\MailService;
use Twig\TwigFunction;

return [
    // -------------------------------------------------------------------------
    // Settings
    // -------------------------------------------------------------------------
    'settings' => function () {
        return require __DIR__ . '/settings.php';
    },

    // -------------------------------------------------------------------------
    // Site Settings Reader (DB-first, env fallback)
    // -------------------------------------------------------------------------
    SiteSettingsReader::class => function (ContainerInterface $container) {
        return new SiteSettingsReader(
            $container->get(PDO::class),
            $container->get('settings'),
            $container->get(\App\Domain\Domain\Repository\DomainRepository::class),
        );
    },

    \App\Domain\Domain\Repository\DomainRepository::class => \DI\autowire(),

    // -------------------------------------------------------------------------
    // Rate Limit Middleware
    // -------------------------------------------------------------------------
    \App\Middleware\RateLimitMiddleware::class => function (ContainerInterface $container) {
        return new \App\Middleware\RateLimitMiddleware(
            $container->get(PDO::class),
            $container->get('settings'),
            $container->get(LoggerFactory::class),
            $container->get(SiteSettingsReader::class),
        );
    },

    // Autowire domain services and actions that need 'array $settings'
    \App\Domain\Url\Service\UrlShortener::class => \DI\autowire()
        ->constructorParameter('settings', \DI\get('settings')),
    \App\Domain\User\Service\UserAuthenticator::class => \DI\autowire()
        ->constructorParameter('settings', \DI\get('settings')),
    \App\Domain\User\Service\UserRegistrar::class => \DI\autowire(),
    \App\Action\Home\HomeShortenAction::class => \DI\autowire(),
    \App\Action\Dashboard\LinkQrAction::class => \DI\autowire(),
    \App\Action\Api\Link\ApiLinkCreateAction::class => \DI\autowire(),
    \App\Action\Api\Link\ApiLinkQrAction::class => \DI\autowire(),
    \App\Action\Api\Auth\ApiLoginAction::class => \DI\autowire()
        ->constructorParameter('settings', \DI\get('settings')),
    \App\Action\Api\Auth\ApiRefreshAction::class => \DI\autowire()
        ->constructorParameter('settings', \DI\get('settings')),
    \App\Action\Admin\AdminLogViewerAction::class => \DI\autowire()
        ->constructorParameter('logsPath', \DI\factory(function (\Psr\Container\ContainerInterface $c) {
            return $c->get('settings')['logger']['path'];
        })),
    \App\Action\Auth\PasswordResetAction::class => \DI\autowire(),
    \App\Action\Auth\RegisterSubmitAction::class => \DI\autowire(),
    \App\Action\Api\Auth\ApiRegisterAction::class => \DI\autowire(),
    \App\Domain\User\Service\EmailVerificationService::class => \DI\autowire(),

    // -------------------------------------------------------------------------
    // Slim Application
    // -------------------------------------------------------------------------
    App::class => function (ContainerInterface $container) {
        return AppFactory::createFromContainer($container);
    },

    // -------------------------------------------------------------------------
    // Response Factory
    // -------------------------------------------------------------------------
    ResponseFactoryInterface::class => function () {
        return new \Slim\Psr7\Factory\ResponseFactory();
    },

    // -------------------------------------------------------------------------
    // PDO Database Connection
    // -------------------------------------------------------------------------
    PDO::class => function (ContainerInterface $container) {
        $settings = $container->get('settings')['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $settings['host'],
            $settings['port'],
            $settings['database'],
            $settings['charset'],
        );

        return new PDO($dsn, $settings['username'], $settings['password'], $settings['flags']);
    },

    // -------------------------------------------------------------------------
    // Twig View
    // -------------------------------------------------------------------------
    Twig::class => function (ContainerInterface $container) {
        $settings = $container->get('settings');
        $twigSettings = $settings['twig'];

        $twig = Twig::create($twigSettings['path'], [
            'cache' => $twigSettings['cache'],
            'debug' => $twigSettings['debug'],
            'auto_reload' => $twigSettings['auto_reload'],
        ]);

        $environment = $twig->getEnvironment();

        // Add debug extension when in development mode
        if ($twigSettings['debug']) {
            $environment->addExtension(new \Twig\Extension\DebugExtension());
        }

        // Flash message support via session
        $session = $container->get(SessionInterface::class);
        $flash = $session->getFlash();

        $environment->addFunction(new TwigFunction('flash', function (string $key) use ($flash): array {
            return $flash->get($key) ?? [];
        }));

        // Global application variables available in all templates
        $siteSettings = $container->get(SiteSettingsReader::class);
        $environment->addGlobal('app_name', $siteSettings->getAppName());
        $environment->addGlobal('app_url', $siteSettings->getAppUrl());
        $environment->addGlobal('app_env', $settings['app']['env']);

        return $twig;
    },

    // -------------------------------------------------------------------------
    // Twig Middleware
    // -------------------------------------------------------------------------
    TwigMiddleware::class => function (ContainerInterface $container) {
        return TwigMiddleware::createFromContainer(
            $container->get(App::class),
            Twig::class,
        );
    },

    // -------------------------------------------------------------------------
    // Session
    // -------------------------------------------------------------------------
    SessionInterface::class => function (ContainerInterface $container) {
        $settings = $container->get('settings')['session'];

        return new PhpSession($settings);
    },

    // -------------------------------------------------------------------------
    // Session Start Middleware
    // -------------------------------------------------------------------------
    SessionStartMiddleware::class => function (ContainerInterface $container) {
        return new SessionStartMiddleware($container->get(SessionInterface::class));
    },

    // -------------------------------------------------------------------------
    // Logger Factory
    // -------------------------------------------------------------------------
    LoggerFactory::class => function (ContainerInterface $container) {
        $settings = $container->get('settings');
        $reader = $container->get(SiteSettingsReader::class);

        // Override logger settings with DB values (fall back to env/config defaults)
        $settings['logger']['level'] = $reader->get('log_level') ?? $settings['logger']['level'];
        $settings['logger']['channel'] = $reader->get('log_channel') ?? $settings['logger']['channel'];
        $settings['logger']['daily_days'] = (int) ($reader->get('log_daily_days') ?? $settings['logger']['daily_days']);
        $settings['logger']['graylog']['host'] = $reader->get('graylog_host') ?? $settings['logger']['graylog']['host'];
        $settings['logger']['graylog']['port'] = (int) ($reader->get('graylog_port') ?? $settings['logger']['graylog']['port']);
        $settings['logger']['graylog']['transport'] = $reader->get('graylog_transport') ?? $settings['logger']['graylog']['transport'];
        $settings['logger']['graylog']['facility'] = $reader->get('graylog_facility') ?? $settings['logger']['graylog']['facility'];

        return new LoggerFactory($settings);
    },

    // -------------------------------------------------------------------------
    // Error Middleware
    // -------------------------------------------------------------------------
    ErrorMiddleware::class => function (ContainerInterface $container) {
        $settings = $container->get('settings')['error'];
        $app = $container->get(App::class);
        $logger = $container->get(LoggerFactory::class)->createLogger('error');

        return new ErrorMiddleware(
            $app->getCallableResolver(),
            $app->getResponseFactory(),
            (bool) $settings['display_error_details'],
            (bool) $settings['log_errors'],
            (bool) $settings['log_error_details'],
            $logger,
        );
    },

    // -------------------------------------------------------------------------
    // Base Path Middleware
    // -------------------------------------------------------------------------
    BasePathMiddleware::class => function (ContainerInterface $container) {
        return new BasePathMiddleware($container->get(App::class));
    },

    // -------------------------------------------------------------------------
    // JWT Authentication
    // -------------------------------------------------------------------------
    JwtAuth::class => function (ContainerInterface $container) {
        return new JwtAuth(
            $container->get('settings'),
            $container->get(LoggerFactory::class),
        );
    },

    // -------------------------------------------------------------------------
    // Mail Service
    // -------------------------------------------------------------------------
    MailService::class => function (ContainerInterface $container) {
        $settings = $container->get('settings');
        $logger = $container->get(LoggerFactory::class)->createLogger('mail');
        $twig = $container->get(Twig::class)->getEnvironment();

        return new MailService(
            $container->get(PDO::class),
            $twig,
            $logger,
            $settings,
        );
    },

    // -------------------------------------------------------------------------
    // CSRF Protection
    // -------------------------------------------------------------------------
    CsrfMiddleware::class => function (ContainerInterface $container) {
        $responseFactory = $container->get(ResponseFactoryInterface::class);
        // $_SESSION will be available because SessionStartMiddleware runs before CSRF
        $guard = new CsrfMiddleware($responseFactory, 'csrf', $_SESSION);
        $guard->setFailureHandler(function ($request, $handler) {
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
        return $guard;
    },

    // -------------------------------------------------------------------------
    // Symfony Console Application
    // -------------------------------------------------------------------------
    Application::class => function (ContainerInterface $container) {
        $settings = $container->get('settings');

        $application = new Application(
            $settings['app']['name'],
            '1.0.0',
        );

        foreach ($settings['commands'] as $commandClass) {
            $application->add($container->get($commandClass));
        }

        return $application;
    },
];
