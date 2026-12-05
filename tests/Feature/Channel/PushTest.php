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

namespace Tobento\App\Notification\Test\Feature\Channel;

use Tobento\App\AppInterface;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\Channel\ChannelInterface;
use Tobento\App\Notification\Channel\Push;
use Tobento\App\Notification\Channel\PushMessageInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;

class PushTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        return $app;
    }

    public function testThatImplementsInterfaces()
    {
        $app = $this->bootingApp();
        $this->assertInstanceof(ChannelInterface::class, new Push());
        $this->assertInstanceof(PushMessageInterface::class, new Push());
    }
    
    public function testNameAndTitleMethods()
    {
        $app = $this->bootingApp();
        
        $channel = new Push();
        $this->assertSame('push', $channel->name());
        $this->assertSame('Push', $channel->title());
        
        $channel = new Push(name: 'push-foo', title: 'Push Foo');
        $this->assertSame('push-foo', $channel->name());
        $this->assertSame('Push Foo', $channel->title());
    }
    
    public function testThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $channel = new Push(name: 'push foo');
    }
    
    public function testToPushMessageMethod()
    {
        $app = $this->bootingApp();
        
        $message = new Push()->toPushMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'en',
            )),
            channel: 'push',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'push' => [
                        'subject' => ['en' => '{{greeting}} - News - http://localhost/link'],
                        'message' => ['en' => '{{greeting}} - Message - http://localhost/link'],
                    ],
                ],
                'options' => [
                    'tracking' => ['enabled' => true],
                ],
            ]),
            notification: null,
            container: $app->container(),
        );
        
        $this->assertStringContainsString('Dear Mr. John Doe - News - http://localhost/nft', $message->getSubject());
        $this->assertStringContainsString('Dear Mr. John Doe - Message - http://localhost/nft', $message->getContent());
    }
    
    public function testToPushMessageMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Push()->toPushMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'de',
            )),
            channel: 'push',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'push' => [
                        'subject' => [
                            'en' => '{{greeting}} - News - http://localhost/link',
                            'de' => '{{greeting}} - Neuigkeiten - http://localhost/link'
                        ],
                        'message' => [
                            'en' => '{{greeting}} - Message - http://localhost/link',
                            'de' => '{{greeting}} - Nachricht - http://localhost/link'
                        ],      
                    ],
                ],
                'options' => [
                    'tracking' => ['enabled' => true],
                ],
            ]),
            notification: null,
            container: $app->container(),
        );
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten - http://localhost/nft', $message->getSubject());
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Nachricht - http://localhost/nft', $message->getContent());
    }
    
    public function testToPushMessageMethodUsesDefaultLanguageIfRecipientLanguageNotExists()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Push()->toPushMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'fr',
            )),
            channel: 'push',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'push' => [
                        'subject' => [
                            'en' => '{{greeting}} - News - http://localhost/link',
                            'de' => '{{greeting}} - Neuigkeiten - http://localhost/link'
                        ],
                        'message' => [
                            'en' => '{{greeting}} - Message - http://localhost/link',
                            'de' => '{{greeting}} - Nachricht - http://localhost/link'
                        ],      
                    ],
                ],
                'options' => [
                    'tracking' => ['enabled' => true],
                ],
            ]),
            notification: null,
            container: $app->container(),
        );
        
        $this->assertStringContainsString(' - News - http://localhost/nft', $message->getSubject());
        $this->assertStringContainsString(' - Message - http://localhost/nft', $message->getContent());
    }

    public function testRenderPreviewMethod()
    {
        $app = $this->bootingApp();

        $content = (string)new Push()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'push' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                        'message' => ['en' => '{{greeting}} - Message'],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertStringContainsString('Dear Mr. John Doe - News', $content);
        $this->assertStringContainsString('Dear Mr. John Doe - Message', $content);
    }
    
    public function testRenderPreviewMethodInAnotherLanguage()
    {
        $app = $this->bootingApp();
        
        $content = (string)new Push()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'push' => [
                        'subject' => ['en' => '{{greeting}} - NEWS', 'de' => '{{greeting}} - Neuigkeiten'],
                        'message' => ['en' => '{{greeting}} - Message', 'de' => '{{greeting}} - Nachricht'],
                    ],
                ],
            ]),
            locale: 'de',
        );
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten', $content);
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Nachricht', $content);
    }
    
    public function testToPreviewResponseMethod()
    {
        $this->expectException(NotFoundException::class);
        
        $app = $this->bootingApp();
        
        $response = new Push()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'push' => ['en' => '{{greeting}} - News'],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertSame(404, $response->getStatusCode());
    }
}