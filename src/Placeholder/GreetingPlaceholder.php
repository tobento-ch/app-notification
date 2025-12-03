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
use Tobento\Service\User\AddressInterface;
use function Tobento\App\Translation\trans;

class GreetingPlaceholder implements PlaceholderInterface
{
    /**
     * Create a new GreetingPlaceholder instance.
     *
     * @param string $key
     * @param bool|Closure $active
     * @param string $fallbackValue
     * @param string $description
     */
    public function __construct(
        protected string $key = 'greeting',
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
        return fn (AddressInterface $address) => trans(
            message: $address->greetingSalutation(),
            parameters: [':name' => $address->greeting()],
            locale: $address->locale(),
        );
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
        if ($this->description) {
            return $this->description;
        }
        
        return trans(message: 'greet_mr',  parameters: [':name' => 'John Doe']);
    }
}