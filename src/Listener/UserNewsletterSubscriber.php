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
 
namespace Tobento\App\Notification\Listener;

use Psr\Clock\ClockInterface;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\User\UserInterface;
use Tobento\App\User\Web\Event;

class UserNewsletterSubscriber
{
    /**
     * @var string
     */
    protected string $status = 'active';
    
    /**
     * Create a new instance.
     *
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param ClockInterface $clock
     */
    public function __construct(
        protected SubscriberRepositoryInterface $subscriberRepository,
        protected ClockInterface $clock,
    ) {}
    
    public function subscribe(Event\Registered $event): void
    {
        if ($event->user()->newsletter()) {
            $this->subscriberRepository->subscribeUser(user: $event->user(), attributes: ['status' => $this->status]);
        }
    }

    public function resubscribe(Event\UpdatedProfile $event): void
    {
        if (
            $event->user()->email() !== $event->oldUser()->email()
            || $event->user()->smartphone() !== $event->oldUser()->smartphone()
        ) {
            $this->subscriberRepository->unsubscribeUser(user: $event->oldUser());
        }

        if ($event->user()->newsletter()) {
            $this->subscriberRepository->subscribeUser(user: $event->user(), attributes: ['status' => $this->status]);
        } else {
            $this->subscriberRepository->unsubscribeUser(user: $event->user());
        }
    }
    
    public function unsubscribe(Event\DeletedAccount $event): void
    {
        $this->subscriberRepository->unsubscribeUser(user: $event->user());
    }
    
    public function verifyChannel(Event\VerifiedChannel $event): void
    {
        if (!$event->user()->newsletter()) {
            return;
        }
        
        $subscriber = $this->subscriberRepository->findByIdentity(
            email: $event->user()->email(),
            smartphone: $event->user()->smartphone(),
        );
                
        if ($subscriber) {
            $verified = $subscriber->get('verified', []);
            $verified[$event->channel()] = $this->clock->now()->format('Y-m-d H:i:s');
            
            $this->subscriberRepository->updateById(id: $subscriber->id(), attributes: [
                'verified' => $verified,
            ]);
        }
    }
}