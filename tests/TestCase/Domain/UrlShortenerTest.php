<?php

declare(strict_types=1);

namespace Tests\TestCase\Domain;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlShortener;
use App\Factory\LoggerFactory;
use PHPUnit\Framework\TestCase;

final class UrlShortenerTest extends TestCase
{
    public function testGenerateShortCodeReturnsCorrectLength(): void
    {
        $urlRepository = $this->createMock(UrlRepository::class);
        $urlRepository->method('shortCodeExists')->willReturn(false);

        $loggerFactory = $this->createMock(LoggerFactory::class);
        $loggerFactory->method('createLogger')
            ->willReturn(new \Monolog\Logger('test'));

        $settings = [
            'app' => ['short_code_length' => 6],
            'reserved_codes' => ['api', 'admin'],
        ];

        $shortener = new UrlShortener($urlRepository, $loggerFactory, $settings);

        // Use reflection to test private method
        $method = new \ReflectionMethod($shortener, 'generateShortCode');
        $code = $method->invoke($shortener, 6);

        $this->assertSame(6, strlen($code));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $code);
    }

    public function testCreateShortUrlValidatesOriginalUrl(): void
    {
        $urlRepository = $this->createMock(UrlRepository::class);
        $loggerFactory = $this->createMock(LoggerFactory::class);
        $loggerFactory->method('createLogger')
            ->willReturn(new \Monolog\Logger('test'));

        $settings = [
            'app' => ['short_code_length' => 6],
            'reserved_codes' => [],
        ];

        $shortener = new UrlShortener($urlRepository, $loggerFactory, $settings);

        $this->expectException(\App\Support\ValidationException::class);
        $shortener->createShortUrl(['original_url' => 'not-a-url']);
    }

    public function testCreateShortUrlRejectsJavascriptUrls(): void
    {
        $urlRepository = $this->createMock(UrlRepository::class);
        $loggerFactory = $this->createMock(LoggerFactory::class);
        $loggerFactory->method('createLogger')
            ->willReturn(new \Monolog\Logger('test'));

        $settings = [
            'app' => ['short_code_length' => 6],
            'reserved_codes' => [],
        ];

        $shortener = new UrlShortener($urlRepository, $loggerFactory, $settings);

        $this->expectException(\App\Support\ValidationException::class);
        $shortener->createShortUrl(['original_url' => 'javascript:alert(1)']);
    }
}
