<?php

/**
 * Application bootstrap.
 *
 * Builds the PHP-DI container, creates the Slim App,
 * registers routes and middleware, returns the app.
 */

declare(strict_types=1);

use DI\ContainerBuilder;
use Slim\App;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$containerBuilder = new ContainerBuilder();

// Enable compilation in production
if (($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') === 'production') {
    $containerBuilder->enableCompilation(dirname(__DIR__) . '/tmp');
}

$containerBuilder->addDefinitions(__DIR__ . '/container.php');

$container = $containerBuilder->build();

$app = $container->get(App::class);

// Register routes
(require __DIR__ . '/routes.php')($app);

// Register middleware
(require __DIR__ . '/middleware.php')($app);

return $app;
