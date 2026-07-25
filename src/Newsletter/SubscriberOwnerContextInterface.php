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

/**
 * Provides context information for linking and displaying
 * subscriber owners, such as the route, label, and permission
 * required to view the owning entity.
 */
interface SubscriberOwnerContextInterface
{
    /**
     * Returns the translated label for the owner entity.
     *
     * @return string
     */
    public function label(): string;

    /**
     * Returns the permission required to view the owner entity.
     *
     * @return string
     */
    public function permission(): string;
    
    /**
     * Returns the route name used to link to the owner entity if any.
     *
     * @return null|string
     */
    public function route(): null|string;
}