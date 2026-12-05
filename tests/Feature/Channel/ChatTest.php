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
use Tobento\App\Notification\Channel\Chat;
use Tobento\App\Notification\Channel\ChatMessageInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;

class ChatTest extends \Tobento\App\Testing\TestCase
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
        $this->assertInstanceof(ChannelInterface::class, new Chat());
        $this->assertInstanceof(ChatMessageInterface::class, new Chat());
    }
    
    public function testNameAndTitleMethods()
    {
        $app = $this->bootingApp();
        
        $channel = new Chat();
        $this->assertSame('chat', $channel->name());
        $this->assertSame('Chat', $channel->title());
        
        $channel = new Chat(name: 'chat-foo', title: 'Chat Foo');
        $this->assertSame('chat-foo', $channel->name());
        $this->assertSame('Chat Foo', $channel->title());
    }
    
    public function testThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $channel = new Chat(name: 'chat foo');
    }
    
    public function testToChatMessageMethod()
    {
        $app = $this->bootingApp();
        
        $message = new Chat()->toChatMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'en',
            )),
            channel: 'chat',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'chat' => [
                        'subject' => ['en' => '{{greeting}} - News - http://localhost/link'],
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
    }
    
    public function testToChatMessageMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Chat()->toChatMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'de',
            )),
            channel: 'chat',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'chat' => [
                        'subject' => [
                            'en' => '{{greeting}} - News - http://localhost/link',
                            'de' => '{{greeting}} - Neuigkeiten - http://localhost/link'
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
    }
    
    public function testToChatMessageMethodUsesDefaultLanguageIfRecipientLanguageNotExists()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Chat()->toChatMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'fr',
            )),
            channel: 'chat',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'chat' => [
                        'subject' => [
                            'en' => '{{greeting}} - News - http://localhost/link',
                            'de' => '{{greeting}} - Neuigkeiten - http://localhost/link'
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
    }

    public function testRenderPreviewMethod()
    {
        $app = $this->bootingApp();

        $content = (string)new Chat()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'chat' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertStringContainsString('Dear Mr. John Doe - News', $content);
    }
    
    public function testRenderPreviewMethodInAnotherLanguage()
    {
        $app = $this->bootingApp();
        
        $content = (string)new Chat()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'chat' => [
                        'subject' => ['en' => '{{greeting}} - NEWS', 'de' => '{{greeting}} - Neuigkeiten'],
                    ],
                ],
            ]),
            locale: 'de',
        );
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten', $content);
    }
    
    public function testToPreviewResponseMethod()
    {
        $this->expectException(NotFoundException::class);
        
        $app = $this->bootingApp();
        
        $response = new Chat()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'chat' => ['en' => '{{greeting}} - News'],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertSame(404, $response->getStatusCode());
    }
}