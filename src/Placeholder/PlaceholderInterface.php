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
 
namespace Tobento\App\Notification\Placeholder;

use Closure;

interface PlaceholderInterface
{
    /**
     * Returns the key.
     *
     * @return string
     */
    public function key(): string;
    
    /**
     * Returns the value.
     *
     * @return string|Closure
     */
    public function value(): string|Closure;
    
    /**
     * Returns whether the placeholder is active or not.
     *
     * @return bool|Closure
     */
    public function active(): bool|Closure;

    /**
     * Returns the fallback value.
     *
     * @return string
     */
    public function fallbackValue(): string;
    
    /**
     * Returns the description.
     *
     * @return string
     */
    public function description(): string;
}