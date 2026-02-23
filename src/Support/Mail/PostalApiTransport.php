<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Mime\Email;

/**
 * Custom Symfony Mailer transport that sends emails via Postal HTTP API.
 *
 * Posts JSON to {apiUrl}/api/v1/send/message with X-Server-API-Key header.
 */
final class PostalApiTransport implements TransportInterface
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $apiKey,
    ) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if (!$message instanceof Email) {
            throw new \RuntimeException('PostalApiTransport only supports Email messages.');
        }

        $envelope ??= Envelope::create($message);

        $toAddresses = [];
        foreach ($envelope->getRecipients() as $recipient) {
            $toAddresses[] = $recipient->getAddress();
        }

        $payload = [
            'to' => $toAddresses,
            'from' => $envelope->getSender()->getAddress(),
            'subject' => $message->getSubject(),
        ];

        $htmlBody = $message->getHtmlBody();
        $textBody = $message->getTextBody();

        if ($htmlBody !== null) {
            $payload['html_body'] = (string) $htmlBody;
        }
        if ($textBody !== null) {
            $payload['plain_body'] = (string) $textBody;
        }

        $url = rtrim($this->apiUrl, '/') . '/api/v1/send/message';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Server-API-Key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('Postal API request failed: ' . $error);
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException(sprintf(
                'Postal API returned HTTP %d: %s',
                $httpCode,
                $response,
            ));
        }

        return new SentMessage($message, $envelope);
    }

    public function __toString(): string
    {
        return 'postal+api://' . parse_url($this->apiUrl, PHP_URL_HOST);
    }
}
