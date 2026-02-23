<?php

declare(strict_types=1);

namespace App\Support\Mail;

use PDO;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;
use Twig\Environment as TwigEnvironment;

/**
 * Central mail service for rendering Twig templates and dispatching emails.
 *
 * Reads mail configuration from the site_settings DB table on each send(),
 * falling back to env-based settings. This allows admin dashboard changes
 * to take effect immediately without container rebuilds.
 */
final class MailService
{
    /** @var list<string> Mail-related site_settings keys. */
    private const array MAIL_SETTING_KEYS = [
        'mail_driver',
        'mail_from_address',
        'mail_from_name',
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
    ];

    /**
     * @param PDO              $pdo      Database connection for reading site_settings.
     * @param TwigEnvironment  $twig     Twig environment for rendering email templates.
     * @param LoggerInterface  $logger   Logger for mail events.
     * @param array<string, mixed> $settings Env-based settings (fallback).
     */
    public function __construct(
        private readonly PDO $pdo,
        private readonly TwigEnvironment $twig,
        private readonly LoggerInterface $logger,
        private readonly array $settings,
    ) {}

    /**
     * Send an email using a Twig template.
     *
     * @param string               $to       Recipient email address.
     * @param string               $subject  Email subject line.
     * @param string               $template Twig template path (e.g. "emails/verify.twig").
     * @param array<string, mixed> $context  Template context variables.
     */
    public function send(string $to, string $subject, string $template, array $context = []): void
    {
        $config = $this->getMailConfig();
        $html = $this->twig->render($template, $context);

        if ($config['driver'] === 'log') {
            $this->logger->info('Email (log driver)', [
                'to' => $to,
                'subject' => $subject,
                'template' => $template,
            ]);

            return;
        }

        $email = (new Email())
            ->from(sprintf('%s <%s>', $config['from_name'], $config['from_address']))
            ->to($to)
            ->subject($subject)
            ->html($html);

        $mailer = $this->createMailer($config);
        $mailer->send($email);

        $this->logger->info('Email sent', [
            'to' => $to,
            'subject' => $subject,
            'driver' => $config['driver'],
        ]);
    }

    /**
     * Read mail config from site_settings, falling back to env settings.
     *
     * @return array<string, mixed>
     */
    private function getMailConfig(): array
    {
        $placeholders = implode(',', array_fill(0, count(self::MAIL_SETTING_KEYS), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT `key`, `value` FROM site_settings WHERE `key` IN ({$placeholders})",
        );
        $stmt->execute(self::MAIL_SETTING_KEYS);

        $dbValues = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['value'] !== null && $row['value'] !== '') {
                $dbValues[$row['key']] = $row['value'];
            }
        }

        $env = $this->settings['mail'] ?? [];

        return [
            'driver' => $dbValues['mail_driver'] ?? $env['driver'] ?? 'log',
            'from_address' => $dbValues['mail_from_address'] ?? $env['from_address'] ?? 'noreply@localhost',
            'from_name' => $dbValues['mail_from_name'] ?? $env['from_name'] ?? 'MyShortener',
            'postal_api_url' => $dbValues['postal_api_url'] ?? $env['postal']['api_url'] ?? '',
            'postal_api_key' => $dbValues['postal_api_key'] ?? $env['postal']['api_key'] ?? '',
            'smtp_host' => $dbValues['smtp_host'] ?? $env['smtp']['host'] ?? '',
            'smtp_port' => (int) ($dbValues['smtp_port'] ?? $env['smtp']['port'] ?? 587),
            'smtp_username' => $dbValues['smtp_username'] ?? $env['smtp']['username'] ?? '',
            'smtp_password' => $dbValues['smtp_password'] ?? $env['smtp']['password'] ?? '',
            'smtp_encryption' => $dbValues['smtp_encryption'] ?? $env['smtp']['encryption'] ?? 'tls',
            'smtp_verify_peer' => (bool) ($dbValues['smtp_verify_peer'] ?? $env['smtp']['verify_peer'] ?? '1'),
            'smtp_allow_self_signed' => (bool) ($dbValues['smtp_allow_self_signed'] ?? $env['smtp']['allow_self_signed'] ?? '0'),
            'sendgrid_api_key' => $dbValues['sendgrid_api_key'] ?? $env['sendgrid']['api_key'] ?? '',
        ];
    }

    /**
     * Build a Symfony Mailer transport on-the-fly from the resolved config.
     *
     * @param array<string, mixed> $config Resolved mail configuration.
     */
    private function createMailer(array $config): MailerInterface
    {
        $driver = $config['driver'];

        if ($driver === 'postal') {
            $transport = new PostalApiTransport(
                $config['postal_api_url'],
                $config['postal_api_key'],
            );

            return new Mailer($transport);
        }

        $dsn = match ($driver) {
            'postal-smtp' => sprintf(
                'smtp://%s:%s@%s:25',
                'postal',
                urlencode($config['postal_api_key']),
                parse_url($config['postal_api_url'], PHP_URL_HOST),
            ),
            'smtp' => sprintf(
                'smtp://%s:%s@%s:%d?encryption=%s&verify_peer=%d',
                urlencode($config['smtp_username']),
                urlencode($config['smtp_password']),
                $config['smtp_host'],
                $config['smtp_port'],
                $config['smtp_encryption'],
                $config['smtp_verify_peer'] && !$config['smtp_allow_self_signed'] ? 1 : 0,
            ),
            'sendgrid' => sprintf(
                'sendgrid+api://%s',
                $config['sendgrid_api_key'],
            ),
            'null' => 'null://null',
            default => 'null://null',
        };

        $transport = Transport::fromDsn($dsn);

        return new Mailer($transport);
    }
}
