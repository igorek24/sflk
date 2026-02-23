<?php

/**
 * JWT authentication handler.
 *
 * Creates and validates JWT tokens using lcobucci/jwt with HMAC-SHA256 signing.
 * Manages access tokens and refresh tokens.
 */

declare(strict_types=1);

namespace App\Routing;

use App\Factory\LoggerFactory;
use DateTimeImmutable;
use DateTimeZone;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;
use Lcobucci\Clock\SystemClock;
use Monolog\Logger;

final class JwtAuth
{
    private Configuration $config;
    private Logger $logger;
    private string $issuer;
    private int $expiry;
    private int $refreshExpiry;

    /**
     * @param array $settings Application settings
     * @param LoggerFactory $loggerFactory Logger factory
     */
    public function __construct(array $settings, LoggerFactory $loggerFactory)
    {
        $jwt = $settings['jwt'];
        $this->issuer = $jwt['issuer'];
        $this->expiry = $jwt['expiry'];
        $this->refreshExpiry = $jwt['refresh_expiry'];

        $this->config = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::plainText($jwt['secret']),
        );

        $this->logger = $loggerFactory->createLogger('jwt');
    }

    /**
     * Create an access token for a user.
     *
     * @param int $userId User ID
     * @param string $role User role
     * @return string The JWT token string
     */
    public function createAccessToken(int $userId, string $role): string
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $jti = generate_uuid();

        $token = $this->config->builder()
            ->issuedBy($this->issuer)
            ->identifiedBy($jti)
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($now->modify("+{$this->expiry} seconds"))
            ->withClaim('uid', $userId)
            ->withClaim('role', $role)
            ->withClaim('type', 'access')
            ->getToken($this->config->signer(), $this->config->signingKey());

        $this->logger->info('JWT access token issued', [
            'user_id' => $userId,
            'jti' => $jti,
            'expiry' => $now->modify("+{$this->expiry} seconds")->format('c'),
        ]);

        return $token->toString();
    }

    /**
     * Create a refresh token for a user.
     *
     * @param int $userId User ID
     * @return string The refresh token string
     */
    public function createRefreshToken(int $userId): string
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $jti = generate_uuid();

        $token = $this->config->builder()
            ->issuedBy($this->issuer)
            ->identifiedBy($jti)
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($now->modify("+{$this->refreshExpiry} seconds"))
            ->withClaim('uid', $userId)
            ->withClaim('type', 'refresh')
            ->getToken($this->config->signer(), $this->config->signingKey());

        return $token->toString();
    }

    /**
     * Validate and parse a JWT token.
     *
     * @param string $tokenString The raw JWT string
     * @return Plain|null Parsed token or null if invalid
     */
    public function validateToken(string $tokenString): ?Plain
    {
        try {
            $token = $this->config->parser()->parse($tokenString);

            if (!$token instanceof Plain) {
                return null;
            }

            $clock = new SystemClock(new DateTimeZone('UTC'));

            $constraints = [
                new IssuedBy($this->issuer),
                new SignedWith($this->config->signer(), $this->config->verificationKey()),
                new StrictValidAt($clock),
            ];

            if (!$this->config->validator()->validate($token, ...$constraints)) {
                $this->logger->warning('JWT validation failed', [
                    'reason' => 'constraint_violation',
                ]);
                return null;
            }

            return $token;
        } catch (\Exception $e) {
            $this->logger->warning('JWT validation failed', [
                'reason' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Extract the user ID from a validated token.
     *
     * @param Plain $token Validated JWT token
     * @return int User ID
     */
    public function getUserId(Plain $token): int
    {
        return (int) $token->claims()->get('uid');
    }

    /**
     * Extract the user role from a validated token.
     *
     * @param Plain $token Validated JWT token
     * @return string User role
     */
    public function getRole(Plain $token): string
    {
        return (string) $token->claims()->get('role', 'user');
    }

    /**
     * Extract the token type (access or refresh).
     *
     * @param Plain $token Validated JWT token
     * @return string Token type
     */
    public function getTokenType(Plain $token): string
    {
        return (string) $token->claims()->get('type', 'access');
    }
}
