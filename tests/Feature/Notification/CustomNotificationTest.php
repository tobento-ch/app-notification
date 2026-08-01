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

namespace Tobento\App\Notification\Test\Feature\Notification;

use Tobento\App\AppInterface;
use Tobento\App\Notification\Exception\ChannelNotFoundException;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\NotificationEntity;
use Tobento\Service\Mail;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\Exception\UndefinedMessageException;
use Tobento\Service\Notifier\Message;
use Tobento\Service\User\Address;

class CustomNotificationTest extends \Tobento\App\Testing\TestCase
{
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        return $app;
    }

    public function testThatImplementsInterfaces()
    {
        $notification = new CustomNotification(
            entity: new NotificationEntity(),
        );
        
        $this->assertInstanceof(Message\ToMail::class, $notification);
        $this->assertInstanceof(Message\ToSms::class, $notification);
        $this->assertInstanceof(Message\ToStorage::class, $notification);
        $this->assertInstanceof(Message\ToChat::class, $notification);
        $this->assertInstanceof(Message\ToPush::class, $notification);
        $this->assertInstanceof(Message\ToBrowser::class, $notification);
    }
    
    public function testToMailMethod()
    {
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $message = $notification->toMail(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', email: 'john.doe@example.com')),
            channel: 'mail',
            container: $app->container(),
        );
        
        $this->assertInstanceof(Mail\MessageInterface::class, $message);
    }
    
    public function testToMailMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toMail(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail-foo',
            container: $app->container(),
        );
    }
    
    public function testToMailMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toMail(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'sms',
            container: $app->container(),
        );
    }
    
    public function testToSmsMethod()
    {
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $message = $notification->toSms(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', smartphone: '999666333')),
            channel: 'sms',
            container: $app->container(),
        );
        
        $this->assertInstanceof(Message\SmsInterface::class, $message);
    }
    
    public function testToSmsMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toSms(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'sms-foo',
            container: $app->container(),
        );
    }
    
    public function testToSmsMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toSms(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail',
            container: $app->container(),
        );
    }
    
    public function testToStorageMethod()
    {
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $message = $notification->toStorage(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', smartphone: '999666333')),
            channel: 'storage',
            container: $app->container(),
        );
        
        $this->assertInstanceof(Message\StorageInterface::class, $message);
    }
    
    public function testToStorageMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toStorage(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'storage-foo',
            container: $app->container(),
        );
    }
    
    public function testToStorageMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toStorage(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail',
            container: $app->container(),
        );
    }
    
    public function testToChatMethod()
    {
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $message = $notification->toChat(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', smartphone: '999666333')),
            channel: 'chat',
            container: $app->container(),
        );
        
        $this->assertInstanceof(Message\ChatInterface::class, $message);
    }
    
    public function testToChatMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toChat(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'chat-foo',
            container: $app->container(),
        );
    }
    
    public function testToChatMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toChat(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail',
            container: $app->container(),
        );
    }
    
    public function testToPushMethod()
    {
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $message = $notification->toPush(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', smartphone: '999666333')),
            channel: 'push',
            container: $app->container(),
        );
        
        $this->assertInstanceof(Message\PushInterface::class, $message);
    }
    
    public function testToPushMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toPush(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'push-foo',
            container: $app->container(),
        );
    }
    
    public function testToPushMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);
        
        $app = $this->bootingApp();
        
        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );
        
        $notification->toChat(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail',
            container: $app->container(),
        );
    }
    
    public function testToBrowserMethod()
    {
        $app = $this->bootingApp();

        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'users']),
        );

        $message = $notification->toBrowser(
            recipient: new AddressRecipient(new Address(key: 'primary', name: 'John Doe', locale: 'en')),
            channel: 'browser',
            container: $app->container(),
        );

        $this->assertInstanceof(Message\BrowserInterface::class, $message);
    }

    public function testToBrowserMethodThrowsChannelNotFoundExceptionIfNotExists()
    {
        $this->expectException(ChannelNotFoundException::class);

        $app = $this->bootingApp();

        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );

        $notification->toBrowser(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'browser-foo',
            container: $app->container(),
        );
    }

    public function testToBrowserMethodThrowsUndefinedMessageExceptionIfUnsupportedMessage()
    {
        $this->expectException(UndefinedMessageException::class);

        $app = $this->bootingApp();

        $notification = new CustomNotification(
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );

        $notification->toBrowser(
            recipient: new AddressRecipient(new Address(key: 'primary')),
            channel: 'mail', // wrong channel type
            container: $app->container(),
        );
    }
}