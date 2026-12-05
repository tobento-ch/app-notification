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
use Tobento\App\Notification\Channel\Storage;
use Tobento\App\Notification\Channel\StorageMessageInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;

class StorageTest extends \Tobento\App\Testing\TestCase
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
        $this->assertInstanceof(ChannelInterface::class, new Storage());
        $this->assertInstanceof(StorageMessageInterface::class, new Storage());
    }
    
    public function testNameAndTitleMethods()
    {
        $app = $this->bootingApp();
        
        $channel = new Storage();
        $this->assertSame('storage', $channel->name());
        $this->assertSame('Account', $channel->title());
        
        $channel = new Storage(name: 'storage-foo', title: 'Storage');
        $this->assertSame('storage-foo', $channel->name());
        $this->assertSame('Storage', $channel->title());
    }
    
    public function testThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $channel = new Storage(name: 'storage foo');
    }
    
    public function testToStorageMessageMethod()
    {
        $app = $this->bootingApp();
        
        $message = new Storage()->toStorageMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'en',
            )),
            channel: 'storage',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'storage' => [
                        'message' => ['en' => '{{greeting}} - News - http://localhost/link'],
                        'action_text' => ['en' => 'Action Name'],
                        'action_url' => ['en' => 'http://localhost/link'],
                    ],
                ],
                'options' => [
                    'tracking' => ['enabled' => true],
                ],
            ]),
            notification: null,
            container: $app->container(),
        );
        
        $this->assertStringContainsString('Dear Mr. John Doe - News - http://localhost/nft', $message->getData()['message']);
        $this->assertSame('Action Name', $message->getData()['action_text']);
        $this->assertStringContainsString('http://localhost/nft', $message->getData()['action_url']);
    }
    
    public function testToStorageMessageMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Storage()->toStorageMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'de',
            )),
            channel: 'storage',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'storage' => [
                        'message' => [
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
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten - http://localhost/nft', $message->getData()['message']);
    }
    
    public function testToStorageMessageMethodUsesDefaultLanguageIfRecipientLanguageNotExists()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();
        
        $message = new Storage()->toStorageMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'fr',
            )),
            channel: 'storage',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'storage' => [
                        'message' => [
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
        
        $this->assertStringContainsString(' - News - http://localhost/nft', $message->getData()['message']);
    }

    public function testRenderPreviewMethod()
    {
        $app = $this->bootingApp();

        $content = (string)new Storage()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'storage' => [
                        'message' => ['en' => '{{greeting}} - News'],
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
        
        $content = (string)new Storage()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'storage' => [
                        'message' => ['en' => '{{greeting}} - NEWS', 'de' => '{{greeting}} - Neuigkeiten'],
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
        
        $response = new Storage()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'message' => ['en' => '{{greeting}} - News'],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertSame(404, $response->getStatusCode());
    }
}