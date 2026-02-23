<?php

/**
 * Admin settings update action.
 *
 * Processes the settings form submission, persists updated values
 * to the site_settings table, and logs the administrative action.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Factory\LoggerFactory;
use App\Responder\HtmlResponder;
use Monolog\Logger;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminSettingsUpdateAction
{
    /** @var list<string> Setting keys whose values must not appear in log output. */
    private const array SENSITIVE_KEYS = [
        'smtp_password',
        'api_secret',
        'recaptcha_secret',
        'postal_api_key',
        'sendgrid_api_key',
    ];

    private readonly Logger $logger;

    /**
     * @param HtmlResponder $responder     The HTML responder for redirects and flash messages.
     * @param PDO           $pdo           The database connection for direct queries.
     * @param LoggerFactory $loggerFactory The logger factory for creating named loggers.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly PDO $pdo,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('admin');
    }

    /**
     * Update site settings from the submitted form data.
     *
     * Uses an UPSERT (INSERT ... ON DUPLICATE KEY UPDATE) pattern so that
     * new keys are created automatically. Sensitive values are redacted
     * in log output to prevent credential leakage.
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response A redirect response to the admin settings page.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $body = (array) $request->getParsedBody();

        // Known setting keys (flat form fields, not nested under 'settings')
        $settingKeys = [
            'site_name',
            'site_tagline',
            'app_url',
            'app_url_mode',
            'app_short_prefix',
            'short_code_length',
            'max_custom_alias_length',
            'anonymous_shortening',
            'anonymous_link_expiry_days',
            'force_custom_alias_expiry',
            'custom_alias_expiry_days',
            'maintenance_mode',
            'mail_driver',
            'mail_from_address',
            'mail_from_name',
            'require_email_verify',
            'postal_api_url',
            'postal_api_key',
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'smtp_encryption',
            'smtp_verify_peer',
            'smtp_allow_self_signed',
            'sendgrid_api_key',
            'log_level',
            'log_channel',
            'log_daily_days',
            'graylog_host',
            'graylog_port',
            'graylog_transport',
            'graylog_facility',
            'ga_measurement_id',
            'matomo_url',
            'matomo_site_id',
            'api_daily_limit',
        ];

        // Checkboxes: if unchecked, they won't appear in $body, so default to '0'
        $checkboxKeys = ['anonymous_shortening', 'force_custom_alias_expiry', 'maintenance_mode', 'require_email_verify', 'smtp_verify_peer', 'smtp_allow_self_signed'];

        $stmt = $this->pdo->prepare(
            'INSERT INTO site_settings (`key`, `value`) VALUES (:k, :v) '
            . 'ON DUPLICATE KEY UPDATE `value` = :v2',
        );

        $updatedKeys = [];

        foreach ($settingKeys as $key) {
            if (in_array($key, $checkboxKeys, true)) {
                $value = isset($body[$key]) ? '1' : '0';
            } else {
                if (!array_key_exists($key, $body)) {
                    continue;
                }
                $value = (string) $body[$key];
            }

            $stmt->execute(['k' => $key, 'v' => $value, 'v2' => $value]);
            $updatedKeys[] = $key;
        }

        $this->logger->info('Admin updated site settings: {keys}', [
            'keys' => implode(', ', array_map(
                fn(string $k): string => in_array($k, self::SENSITIVE_KEYS, true)
                    ? "{$k}=[REDACTED]"
                    : $k,
                $updatedKeys,
            )),
            'admin_id' => (int) $request->getAttribute('uid'),
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/settings',
            'success',
            'Site settings have been updated.',
        );
    }
}
