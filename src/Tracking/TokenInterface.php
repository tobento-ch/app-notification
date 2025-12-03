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
use Tobento\Service\Support\Arrayable;

interface TokenInterface extends Arrayable
{
    /**
     * Returns the id.
     *
     * @return string
     */
    public function id(): string;

    /**
     * Returns the payload.
     *
     * @return array
     */
    public function payload(): array;
    
    /**
     * Returns the point in time the token has been issued.
     *
     * @return DateTimeImmutable
     */
    public function issuedAt(): DateTimeImmutable;
    
    /**
     * Returns the point in time after which the token MUST be considered expired.
     *
     * @return DateTimeImmutable
     */
    public function expiresAt(): DateTimeImmutable;
}