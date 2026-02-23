#!/usr/bin/env php
<?php

/**
 * Symfony Console entry point.
 *
 * Usage: php bin/console.php <command>
 */

declare(strict_types=1);

use Symfony\Component\Console\Application;

$app = require __DIR__ . '/../config/bootstrap.php';
$container = $app->getContainer();

/** @var Application $console */
$console = $container->get(Application::class);
$console->run();
