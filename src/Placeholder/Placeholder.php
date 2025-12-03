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

class Placeholder implements PlaceholderInterface
{
    /**
     * Create a new Placeholder instance.
     *
     * @param string $key
     * @param string|Closure $value
     * @param bool|Closure $active
     * @param string $fallbackValue
     * @param string $description
     */
    public function __construct(
        protected string $key,
        protected string|Closure $value,
        protected bool|Closure $active = true,
        protected string $fallbackValue = '',
        protected string $description = '',
    ) {}

    /**
     * Returns the key.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }
    
    /**
     * Returns the value.
     *
     * @return string|Closure
     */
    public function value(): string|Closure
    {
        return $this->value;
    }
    
    /**
     * Returns whether the placeholder is active or not.
     *
     * @return bool|Closure
     */
    public function active(): bool|Closure
    {
        return $this->active;
    }

    /**
     * Returns the fallback value.
     *
     * @return string
     */
    public function fallbackValue(): string
    {
        return $this->fallbackValue;
    }
    
    /**
     * Returns the description.
     *
     * @return string
     */
    public function description(): string
    {
        return $this->description;
    }
}