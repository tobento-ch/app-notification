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
use Tobento\App\Language\ContentLanguagesInterface;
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
use Tobento\Service\Language\LanguagesInterface;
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
        new Feature\Notifications(
            // A menu name to show the notifications link or null if none.
            menu: 'main',
            menuLabel: 'Notifications',
            // A menu parent name (e.g. 'system') or null if none.
            menuParent: null,
            
            // If false, users have access to the notifications without any permissions.
            withAcl: true,
        ),
        
        new Feature\NewsletterSubscribers(
            // A menu name to show the newsletter subscribers link or null if none.
            menu: 'main',
            menuLabel: 'Newsletter Subscribers',
            // A menu parent name (e.g. 'system') or null if none.
            menuParent: null,
            
            // If false, users have access to the subscribers without any permissions.
            withAcl: true,
            
            // The languages of the subscribers, e.g. the "Preferred Language" options.
            // By default the content languages, which are the languages of the frontend app
            // if the content area is defined, see: https://github.com/tobento-ch/app-language#content-languages
            languages: ContentLanguagesInterface::class,
        ),
        
        new Feature\SubscribeNewsletter(
            // The view to render:
            view: 'newsletter/subscribe',
            
            // A menu name to show the subscribe link or null if none.
            menu: 'footer',
            menuLabel: 'Newsletter',
            // A menu parent name or null if none.
            menuParent: null,
            
            // The messages and redirect route after subscribing:
            successMessage: 'Thank you for subscribing to our newsletter - we are excited to have you with us!',
            alreadySubscribedMessage: 'You have already subscribed to our newsletter.',
            successRedirectRoute: 'home',
            
            // The status of new subscribers:
            subscriberStatus: 'unconfirmed',
            
            // If true, routes are being localized.
            localizeRoute: false,
            
            // The channels a visitor may subscribe with, 'email' and/or 'smartphone':
            supportedChannels: ['email', 'smartphone'],
            
            // If true, the subscribed channels must be verified by a confirmation link:
            channelVerification: false,
            channelVerificationUrlExpiresInDays: 5,
            // The status of subscribers after verifying their channels:
            subscriberStatusForVerifiedChannels: 'active',
            confirmSuccessMessage: 'Your newsletter subscription has been successfully confirmed.',
            confirmFailedMessage: 'Newsletter subscription confirmation failed.',
            
            // If true, only the store route is registered, e.g. for a subscribe form in a block:
            onlySubscribeStoreRoute: false,
            
            // If false, users have access to subscribe without any permissions.
            withAcl: true,
        ),
        
        new Feature\UnsubscribeNewsletter(
            // The messages and redirect route after unsubscribing:
            successMessage: 'Your newsletter subscription has been successfully cancelled.',
            failedMessage: 'Your newsletter subscription has already been cancelled.',
            redirectRoute: 'home',
            
            // If true, routes are being localized.
            localizeRoute: false,
        ),
        
        // Replaces the notifications sent by the app (e.g. the reset password notification of app-user)
        // with the custom notifications managed by the notification types:
        Feature\ReplacesCustomNotifications::class,
        
        new Feature\Tracking(
            // The message and redirect route if a tracking link is expired or invalid:
            failedMessage: 'The link you used is either expired or invalid, so you\'ve been redirected to this page.',
            failedRedirectRoute: 'home',
            
            // If true, expired tracking tokens and other tracking token exceptions are logged:
            logTrackingTokenExpiredException: true,
            logTrackingTokenExceptions: true,
            
            // The uri prefix of the tracking routes:
            routePrefix: 'nft',
        ),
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
                    channels: $channels->except('browser'), //->only('mail'),
                    topics: $topics,
                    // The languages the messages are written in, usually the languages of the subscribers:
                    languages: ContentLanguagesInterface::class,
                ),
                new Type\UsersNotification(
                    channels: $channels, //->only('mail'),
                    // The languages the messages are written in, matching the locales of the users:
                    // LanguagesInterface if the users have the languages of this app (default),
                    // ContentLanguagesInterface if the users have the content languages, e.g. customers.
                    languages: LanguagesInterface::class,
                ),
                new Type\ResetPasswordNotification(
                    channels: $channels->except('browser'), // ->only('mail')
                    supportedAppIds: ['root'],
                    allowedExecutions: ['send', 'queue', 'skip'],
                    // The languages the messages are written in, as a class or keyed by app id,
                    // e.g. ['frontend' => ContentLanguagesInterface::class, 'backend' => LanguagesInterface::class]:
                    languages: ContentLanguagesInterface::class,
                ),
                
                /* 
                 * BrowserGuestNotification is optional. 
                 * Use it only if your app needs to send browser notifications to guest visitors.
                 * Documentation: https://github.com/tobento-ch/app-notification#browser-guest-notification-feature
                 */
                /*new Type\BrowserGuestNotification(
                    channels: $channels->only('browser'),
                    supportedApps: ['frontend' => 'Frontend'],
                    languages: ContentLanguagesInterface::class,
                ),*/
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
                new Channel\Browser(),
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
        
        // Newsletter Subscriber Owner (optional):
        // Links a subscriber to an owner (e.g. a customer) on the
        // Newsletter Subscribers Feature index/edit pages.
        // See: https://github.com/tobento-ch/app-notification#subscriber-owner
        // Both interfaces below must be configured together.
        
        /*Newsletter\SubscriberOwnerRepositoryInterface::class =>
        static function(
            \Tobento\App\User\AddressRepositoryInterface $repo
        ): Newsletter\SubscriberOwnerRepositoryInterface {
            return new Newsletter\SubscriberOwnerRepositoryAdapter(
                repository: $repo,
                userIdAttribute: 'user_id',
                userNameAttribute: 'name',
            );
        },*/

        // Owner context:
        /*Newsletter\SubscriberOwnerContextInterface::class =>
        static function(): Newsletter\SubscriberOwnerContextInterface {
            // Implmentation demo
            return new Newsletter\SubscriberOwnerContext(
                label: 'Customer',
                permission: 'customer.edit',
                route: 'customers.edit', // optional, if null no link is displayed
            );
        },*/
        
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