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
 
namespace Tobento\App\Notification\Newsletter;

use function Tobento\App\Translation\trans;

class SubscriberOwnerContext implements SubscriberOwnerContextInterface
{
    public function __construct(
        protected string $label,
        protected string $permission,
        protected null|string $route,
    ) {}

    /**
     * Returns the translated label for the owner entity.
     *
     * @return string
     */
    public function label(): string
    {
        return trans($this->label);
    }

    /**
     * Returns the permission required to view the owner entity.
     *
     * @return string
     */
    public function permission(): string
    {
        return $this->permission;
    }
    
    /**
     * Returns the route name used to link to the owner entity if any.
     *
     * @return null|string
     */
    public function route(): null|string
    {
        return $this->route;
    }
}