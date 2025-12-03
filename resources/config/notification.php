<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\Channel;
use Tobento\App\Notification\Feature;
use Tobento\App\Notification\Newsletter;
use Tobento\App\Notification\Tracking;
use Tobento\App\Notification\Type;
use Tobento\App\Notification\NotificationEntityFactory;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationStorageRepository;
use Tobento\App\Notification\NotificationTypes;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Database\DatabasesInterface;
use function Tobento\App\Translation\{trans};

return [

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Configure the features you wish to use or remove uneeded.
    |
    | See: https://github.com/tobento-ch/app-notification#features
    |
    */
    
    'features' => [
        new Feature\Notifications(),
        
        new Feature\NewsletterSubscribers(),
        
        new Feature\SubscribeNewsletter(
            supportedChannels: ['email', 'smartphone'],
            channelVerification: false,
        ),
        
        new Feature\UnsubscribeNewsletter(),
        
        Feature\ReplacesCustomNotifications::class,
        
        new Feature\Tracking(),
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Interfaces
    |--------------------------------------------------------------------------
    |
    | Do not change the interface's names as it may be used in other app bundles!
    |
    */
    
    'interfaces' => [
        NotificationRepositoryInterface::class =>
        static function(DatabasesInterface $databases, NotificationEntityFactory $entityFactory): NotificationRepositoryInterface {
            return new NotificationStorageRepository(
                storage: $databases->default('storage')->storage()->new(),
                table: 'notifications',
                entityFactory: $entityFactory,
            );
        },
        
        NotificationTypesInterface::class =>
        static function(
            Channel\ChannelsInterface $channels,
            Newsletter\TopicsInterface $topics,
        ): NotificationTypesInterface {
            return new NotificationTypes(
                new Type\NewsletterNotification(
                    channels: $channels, //->only('mail'),
                    topics: $topics,
                ),
                new Type\UsersNotification(
                    channels: $channels, //->only('mail'),
                ),
                new Type\ResetPasswordNotification(
                    channels: $channels, // ->only('mail')
                    supportedAppIds: ['root'],
                    allowedExecutions: ['send', 'queue', 'skip']
                ),
            );
        },
        
        Channel\ChannelsInterface::class =>
        static function(): Channel\ChannelsInterface {
            return new Channel\Channels(
                new Channel\Mail(
                    allowedAttachmentsExtensions: ['jpg', 'png', 'gif', 'pdf'],
                ),
                new Channel\Sms(),
                new Channel\Storage(),
                new Channel\Chat(),
                new Channel\Push(),
            );
        },
        
        Newsletter\SubscriberRepositoryInterface::class =>
        static function(
            DatabasesInterface $databases,
            Newsletter\SubscriberEntityFactory $entityFactory
        ): Newsletter\SubscriberRepositoryInterface {
            return new Newsletter\SubscriberStorageRepository(
                storage: $databases->default('storage')->storage()->new(),
                table: 'newsletter_subscribers',
                entityFactory: $entityFactory,
            );

        },
        
        Newsletter\TopicsInterface::class =>
        static function(): Newsletter\TopicsInterface {
            return new Newsletter\Topics([
                //'products.new' => trans('Inform me about new products.'),
            ]);
        },
        
        Tracking\TrackerInterface::class => Tracking\Tracker::class,
        
        Tracking\TokenRepositoryInterface::class =>
        static function(
            DatabasesInterface $databases,
            Tracking\TokenFactory $entityFactory
        ): Tracking\TokenRepositoryInterface {
            return new Tracking\TokenStorageRepository(
                storage: $databases->default('storage')->storage()->new(),
                table: 'notification_tracking_tokens',
                entityFactory: $entityFactory,
            );
        },
        
        Tracking\ClickRepositoryInterface::class =>
        static function(
            DatabasesInterface $databases,
        ): Tracking\ClickRepositoryInterface {
            return new Tracking\ClickStorageRepository(
                storage: $databases->default('storage')->storage()->new(),
                table: 'notification_tracking_clicks',
            );
        },
        
        Tracking\EventRepositoryInterface::class =>
        static function(
            DatabasesInterface $databases,
            Tracking\ClickRepositoryInterface $clickRepository,
        ): Tracking\EventRepositoryInterface {
            return new Tracking\EventStorageRepository(
                storage: $databases->default('storage')->storage()->new(),
                table: 'notification_tracking_events',
                clickRepository: $clickRepository,
            );
        },
    ],
    
    
    /*
    |--------------------------------------------------------------------------
    | Console Commands
    |--------------------------------------------------------------------------
    |
    | Configure the console commands you want to support.
    |
    */
    
    'commands' => [
        \Tobento\App\Notification\Console\NotificationsSendCommand::class,
        \Tobento\App\Notification\Console\PurgeTrackingTokensCommand::class,
    ],
    
];