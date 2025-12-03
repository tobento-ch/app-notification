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
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;
use Tobento\App\Notification\Exception\TrackingTokenException;
use Tobento\App\Notification\Exception\TrackingTokenExpiredException;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Support\Str;

class Tracker implements TrackerInterface
{
    /**
     * Create a new Tracker instance.
     *
     * @param TokenRepositoryInterface $tokenRepository
     * @param ClockInterface $clock
     * @param UriFactoryInterface $uriFactory
     * @param RouterInterface $router
     * @param array<string, mixed> $payload
     * @param int|DateInterval $expiresAfter
     */
    public function __construct(
        protected TokenRepositoryInterface $tokenRepository,
        protected ClockInterface $clock,
        protected UriFactoryInterface $uriFactory,
        protected RouterInterface $router,
        protected array $payload = [],
        protected int|DateInterval $expiresAfter = 3000,
    ) {}

    /**
     * Returns the payload.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->payload;
    }
    
    /**
     * Returns a new instance with the given payload.
     *
     * @param array<string, mixed> $payload
     * @return static
     */
    public function withPayload(array $payload): static
    {
        $new = clone $this;
        $new->payload = $payload;
        return $new;
    }
    
    /**
     * Returns a new instance with the given expiresAfter.
     *
     * @param int|DateInterval $expiresAfter
     * @return static
     */
    public function withExpiresAfter(int|DateInterval $expiresAfter): static
    {
        $new = clone $this;
        $new->expiresAfter = $expiresAfter;
        return $new;
    }
    
    /**
     * Returns the expires after.
     *
     * @return int|DateInterval
     */
    public function expiresAfter(): int|DateInterval
    {
        return $this->expiresAfter;
    }
    
    /**
     * Injects tokens.
     *
     * @param string $html
     * @return string
     */
    public function injectTokens(string $html): string
    {
        // determine base uri:
        $baseUri = (string)$this->uriFactory
            ->createUri((string)$this->router->url('notification.tracking', ['token' => '']))
            ->withPath('')
            ->withQuery('')
            ->withFragment('');

        // replace uris with tracking token:
        $tokenizedHtml = preg_replace_callback(
            //'/href="([^"]+)"/i',
            '/href="([^"]+)"|(https?:\/\/[^\s"<>]+)/i',
            function($matches) use ($baseUri): string {

                $uri = $matches[1] ?: $matches[2];
                
                // only replace internal uris:
                if (! $this->isUriTrackable(uri: $uri, baseUri: $baseUri)) {
                    return $matches[0]; // return original match unchanged
                }
                
                $token = $this->createToken(payload: ['target_uri' => $uri]);
                $uri = (string)$this->createUri(token: $token);
                
                // If it was inside href, keep the attribute format
                if (!empty($matches[1])) {
                    return 'href="'.Str::esc($uri).'"';
                }

                // Otherwise replace the raw http/https string
                return Str::esc($uri);
            },
            $html
        );
        
        return is_string($tokenizedHtml) ? $tokenizedHtml : $html;
    }
    
    /**
     * Create a new token.
     *
     * @param array<string, mixed> $payload MUST merge with existing payload.
     * @param null|int|DateInterval $expiresAfter When null, default expires after MUST be used.
     * @return TokenInterface
     */
    public function createToken(array $payload = [], null|int|DateInterval $expiresAfter = null): TokenInterface
    {
        $payload = array_merge($this->payload, $payload);
        $expiresAfter = $expiresAfter ?: $this->expiresAfter;
        
        return $this->tokenRepository->saveToken(new Token(
            id: $this->createUniqueId(length: 32),
            payload: $payload,
            issuedAt: $this->clock->now(),
            expiresAt: $this->getExpiresAt($this->clock->now(), $expiresAfter),
        ));
    }
    
    /**
     * Returns the token payload if verified.
     *
     * @param string $id
     * @return TokenInterface
     * @throws TrackingTokenException
     */
    public function verifyToken(string $id): TokenInterface
    {
        $token = $this->tokenRepository->findById(id: $id);
        
        if (is_null($token)) {
            throw new TrackingTokenException('Token not found');
        }

        if ($token->expiresAt() < $this->clock->now()) {
            throw new TrackingTokenExpiredException(token: $token);
        }
        
        return $token;
    }
    
    /**
     * Create a new uri with the given token.
     *
     * @param TokenInterface $token
     * @return UriInterface
     */
    public function createUri(TokenInterface $token): UriInterface
    {
        return $this->uriFactory->createUri((string)$this->router->url('notification.tracking', ['token' => $token->id()]));
    }
    
    /**
     * Returns true if uri is trackable otherwise false.
     *
     * @param string $uri
     * @param string $baseUri
     * @return bool
     */
    protected function isUriTrackable(string $uri, string $baseUri): bool
    {
        if (str_starts_with($uri, 'tel') || str_starts_with($uri, 'mailto')) {
            return false;
        }
        
        if (!str_starts_with($uri, 'http')) {
            return true;
        }

        if (str_starts_with($uri, $baseUri)) {
            return true;
        }

        return false;
    }
    
    /**
     * Returns the point in time after which the code MUST be considered expired.
     *
     * @param DateTimeImmutable $now
     * @param int|DateInterval $expiresAfter
     * @return DateTimeImmutable
     */
    protected function getExpiresAt(DateTimeImmutable $now, int|DateInterval $expiresAfter): DateTimeImmutable
    {
        if (is_int($expiresAfter)) {
            $modified = $now->modify('+'.$expiresAfter.' seconds');
            return $modified === false ? $now : $modified;
        }
        
        return $now->add($expiresAfter);
    }
    
    /**
     * Create a unique id.
     *
     * @param positive-int $length
     * @return string
     */
    protected function createUniqueId(int $length): string
    {
        $id = substr(bin2hex(random_bytes($length)), 0, $length);
        
        $token = $this->tokenRepository->findById($id);
        
        if (is_null($token)) {
            return $id;
        }
        
        return $this->createUniqueId($length);
    }
}