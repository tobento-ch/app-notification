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

namespace Tobento\App\Notification\Exception;

use RuntimeException;
use Throwable;
use Tobento\App\Notification\Tracking\TokenInterface;

class TrackingTokenExpiredException extends TrackingTokenException
{
    /**
     * Create a new TrackingTokenExpiredException.
     *
     * @param TokenInterface $token
     * @param string $message The message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected TokenInterface $token,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
    
    /**
     * Returns the token.
     *
     * @return TokenInterface
     */
    public function token(): TokenInterface
    {
        return $this->token;
    }
}