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
 
namespace Tobento\App\Notification\Event;

use Tobento\App\Notification\Newsletter\SubscriberEntityInterface;

/**
 * Event after a user has subscribed to newsletter successfully.
 */
final class NewsletterSubscribed
{
    /**
     * Create a new instance.
     *
     * @param SubscriberEntityInterface $subscriber
     */
    public function __construct(
        private SubscriberEntityInterface $subscriber
    ) {}
    
    /**
     * Returns the subscriber.
     *
     * @return SubscriberEntityInterface
     */
    public function subscriber(): SubscriberEntityInterface
    {
        return $this->subscriber;
    }
}