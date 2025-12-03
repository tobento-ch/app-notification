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

class ChannelNotFoundException extends RuntimeException
{
    /**
     * Create a new instance.
     *
     * @param string $channel
     * @param string $message The message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected string $channel,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
    
    /**
     * Returns the channel.
     *
     * @return string
     */
    public function channel(): string
    {
        return $this->channel;
    }
}