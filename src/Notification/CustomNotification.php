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

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\Channel;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Mail;
use Tobento\Service\Notifier\AbstractNotification;
use Tobento\Service\Notifier\Exception\UndefinedMessageException;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Notifier\Message;

class CustomNotification extends AbstractNotification implements
    Message\ToMail,
    Message\ToSms,
    Message\ToStorage,
    Message\ToChat,
    Message\ToPush,
    Message\ToBrowser
{
    /**
     * Create a new CustomNotification instance.
     *
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     */
    public function __construct(
        protected NotificationEntityInterface $entity,
        protected null|NotificationInterface $notification = null,
    ) {
        $this->channels = $entity->notifyVia();
    }
        
    /**
     * Returns the mail message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Mail\MessageInterface
     */
    public function toMail(RecipientInterface $recipient, string $channel, ContainerInterface $container): Mail\MessageInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\MailMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }
        
        return $channelObj->toMailMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }
    
    /**
     * Returns the sms message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Message\SmsInterface
     */
    public function toSms(RecipientInterface $recipient, string $channel, ContainerInterface $container): Message\SmsInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\SmsMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }
        
        return $channelObj->toSmsMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }
    
    /**
     * Returns the storage message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Message\StorageInterface
     */
    public function toStorage(RecipientInterface $recipient, string $channel, ContainerInterface $container): Message\StorageInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\StorageMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }
        
        return $channelObj->toStorageMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }
    
    /**
     * Returns the chat message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Message\ChatInterface
     */
    public function toChat(RecipientInterface $recipient, string $channel, ContainerInterface $container): Message\ChatInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\ChatMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }
        
        return $channelObj->toChatMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }
    
    /**
     * Returns the push message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Message\PushInterface
     */
    public function toPush(RecipientInterface $recipient, string $channel, ContainerInterface $container): Message\PushInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\PushMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }
        
        return $channelObj->toPushMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }

    /**
     * Returns the browser message.
     *
     * @param RecipientInterface $recipient
     * @param string $channel The channel name.
     * @param ContainerInterface $container
     * @return Message\BrowserInterface
     */
    public function toBrowser(RecipientInterface $recipient, string $channel, ContainerInterface $container): Message\BrowserInterface
    {
        $types = $container->get(NotificationTypesInterface::class);
        $type = $types->get($this->entity->type());
        $channelObj = $type->channels()->get($channel);
        
        if (! $channelObj instanceof Channel\BrowserMessageInterface) {
            throw new UndefinedMessageException($channel, $this, $recipient);
        }

        return $channelObj->toBrowserMessage(
            recipient: $recipient,
            channel: $channel,
            type: $type,
            entity: $this->entity,
            notification: $this->notification,
            container: $container,
        );
    }
}