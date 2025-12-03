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

namespace Tobento\App\Notification\Notification;

use Tobento\App\Mail\TemplatedMessage;
use Tobento\Service\Dater\Dater;
use Tobento\App\Notification\Newsletter\SubscriberEntityInterface;
use Tobento\Service\Notifier\AbstractNotification;
use Tobento\Service\Notifier\Message;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Translation\TranslatorInterface;

class NewsletterChannelVerificationNotification extends AbstractNotification implements Message\ToMail, Message\ToSms
{
    /**
     * Create a new instance.
     *
     * @param SubscriberEntityInterface $subscriber
     * @param int $urlExpiresInMinutes
     */
    public function __construct(
        protected SubscriberEntityInterface $subscriber,
        protected int $urlExpiresInMinutes = 10,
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
    
    /**
     * Returns the minutes the url link expires.
     *
     * @return int
     */
    public function urlExpiresInMinutes(): int
    {
        return $this->urlExpiresInMinutes;
    }
    
    /**
     * Returns the mail message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param RouterInterface $router
     * @param TranslatorInterface $translator
     * @return TemplatedMessage
     */
    public function toMail(
        RecipientInterface $recipient,
        string $channel,
        RouterInterface $router,
        TranslatorInterface $translator,
    ): TemplatedMessage {
        
        $url = (string)$router->url('newsletter.confirm', ['id' => $this->subscriber()->id(), 'channel' => 'email'])
            ->sign(new Dater()->addDays($this->urlExpiresInMinutes()));
        
        return (new TemplatedMessage())
            ->subject($translator->trans('Confirm newsletter subscription'))
            ->txt($translator->trans('You\'re receiving this email because you subscribed to our newsletter.'))
            ->button(
                url: $url,
                label: $translator->trans('Confirm Subscription'),
            )
            ->txt($translator->trans(
                'This link will expire in :minutes minutes.',
                [':minutes' => $this->urlExpiresInMinutes()]
            ));
    }
    
    /**
     * Returns the sms message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param RouterInterface $router
     * @param TranslatorInterface $translator
     * @return Message\SmsInterface
     */
    public function toSms(
        RecipientInterface $recipient,
        string $channel,
        RouterInterface $router,
        TranslatorInterface $translator,
    ): Message\SmsInterface {
        
        $url = (string)$router->url('newsletter.confirm', ['id' => $this->subscriber()->id(), 'channel' => 'smartphone'])
            ->sign(new Dater()->addDays($this->urlExpiresInMinutes()));
        
        return new Message\Sms(
            subject: $translator->trans('Confirm newsletter subscription:').' '.$url,
        );
    }
}