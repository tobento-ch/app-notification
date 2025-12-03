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

use DateTimeImmutable;

class Token implements TokenInterface
{
    /**
     * Create a new Token.
     *
     * @param string $id
     * @param array $payload
     * @param DateTimeImmutable $issuedAt
     * @param DateTimeImmutable $expiresAt
     */
    public function __construct(
        protected string $id,
        protected array $payload,
        protected DateTimeImmutable $issuedAt,
        protected DateTimeImmutable $expiresAt,
    ) {}
    
    /**
     * Returns the id.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns the payload.
     *
     * @return array
     */
    public function payload(): array
    {
        return $this->payload;
    }
    
    /**
     * Returns the point in time the token has been issued.
     *
     * @return DateTimeImmutable
     */
    public function issuedAt(): DateTimeImmutable
    {
        return $this->issuedAt;
    }
    
    /**
     * Returns the point in time after which the token MUST be considered expired.
     *
     * @return DateTimeImmutable
     */
    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }
    
    /**
     * Get the object as an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'payload' => $this->payload(),
            'issuedAt' => $this->issuedAt()->format('Y-m-d H:i:s'),
            'expiresAt' => $this->expiresAt()->format('Y-m-d H:i:s'),
        ];
    }
}