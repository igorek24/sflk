#!/usr/bin/env php
<?php

/**
 * Cleanup alias script.
 *
 * Shorthand for: php bin/console.php app:cleanup
 * Designed for cron: 0 * * * * php /path/to/bin/cleanup.php
 */

declare(strict_types=1);

$_SERVER['argv'] = ['console.php', 'app:cleanup'];
require __DIR__ . '/console.php';
