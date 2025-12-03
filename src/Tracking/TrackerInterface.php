<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);
 
namespace Tobento\App\Notification\Tracking;

use DateInterval;
use Psr\Http\Message\UriInterface;
use Tobento\App\Notification\Exception\TrackingTokenException;

interface TrackerInterface
{
    /**
     * Returns the payload.
     *
     * @return array<string, mixed>
     */
    public function payload(): array;
    
    /**
     * Returns a new instance with the given payload.
     *
     * @param array<string, mixed> $payload
     * @return static
     */
    public function withPayload(array $payload): static;
    
    /**
     * Returns a new instance with the given expiresAfter.
     *
     * @param int|DateInterval $expiresAfter
     * @return static
     */
    public function withExpiresAfter(int|DateInterval $expiresAfter): static;
    
    /**
     * Returns the expires after.
     *
     * @return int|DateInterval
     */
    public function expiresAfter(): int|DateInterval;
    
    /**
     * Injects tokens.
     *
     * @param string $html
     * @return string
     */
    public function injectTokens(string $html): string;
    
    /**
     * Create a new token.
     *
     * @param array<string, mixed> $payload MUST merge with existing payload.
     * @param null|int|DateInterval $expiresAfter When null, default expires after MUST be used.
     * @return TokenInterface
     */
    public function createToken(array $payload = [], null|int|DateInterval $expiresAfter = null): TokenInterface;
    
    /**
     * Returns the token payload if verified.
     *
     * @param string $id
     * @return TokenInterface
     * @throws TrackingTokenException
     */
    public function verifyToken(string $id): TokenInterface;
    
    /**
     * Create a new uri with the given token.
     *
     * @param TokenInterface $token
     * @return UriInterface
     */
    public function createUri(TokenInterface $token): UriInterface;
}