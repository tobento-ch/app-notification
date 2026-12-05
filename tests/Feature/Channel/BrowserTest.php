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
use Tobento\App\Notification\Channel\Browser;
use Tobento\App\Notification\Channel\BrowserMessageInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;

class BrowserTest extends \Tobento\App\Testing\TestCase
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
        $this->assertInstanceof(ChannelInterface::class, new Browser());
        $this->assertInstanceof(BrowserMessageInterface::class, new Browser());
    }

    public function testNameAndTitleMethods()
    {
        $app = $this->bootingApp();

        $channel = new Browser();
        $this->assertSame('browser', $channel->name());
        $this->assertSame('Browser', $channel->title());

        $channel = new Browser(name: 'foo', title: 'Foo');
        $this->assertSame('foo', $channel->name());
        $this->assertSame('Foo', $channel->title());
    }

    public function testThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $this->expectException(\InvalidArgumentException::class);

        $channel = new Browser(name: 'browser foo');
    }

    public function testToBrowserMessageMethod()
    {
        $app = $this->bootingApp();

        $message = new Browser()->toBrowserMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'en',
            )),
            channel: 'browser',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
                        'title' => ['en' => 'News'],
                        'message' => ['en' => '{{greeting}} - News - http://localhost/link'],
                        'action_text' => ['en' => 'Open'],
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

        $this->assertSame('News', $message->getData()['title']);
        $this->assertStringContainsString('Dear Mr. John Doe - News - http://localhost/nft', $message->getData()['message']);
        $this->assertSame('Open', $message->getData()['action_text']);
        $this->assertStringContainsString('http://localhost/nft', $message->getData()['action_url']);
    }

    public function testToBrowserMessageMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();

        $message = new Browser()->toBrowserMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'de',
            )),
            channel: 'browser',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
                        'title' => [
                            'en' => 'News',
                            'de' => 'Neuigkeiten',
                        ],
                        'message' => [
                            'en' => '{{greeting}} - News',
                            'de' => '{{greeting}} - Neuigkeiten',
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

        $this->assertSame('Neuigkeiten', $message->getData()['title']);
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten', $message->getData()['message']);
    }
    
    public function testToBrowserMessageMethodUsesDefaultLanguageIfRecipientLanguageNotExists()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();

        $message = new Browser()->toBrowserMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                userId: 1,
                salutation: 'mr',
                name: 'John Doe',
                smartphone: '999666333',
                locale: 'fr',
            )),
            channel: 'browser',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
                        'title' => [
                            'en' => 'News',
                            'de' => 'Neuigkeiten',
                        ],
                        'message' => [
                            'en' => '{{greeting}} - News',
                            'de' => '{{greeting}} - Neuigkeiten',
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
        
        $this->assertSame('News', $message->getData()['title']);
        $this->assertStringContainsString(' - News', $message->getData()['message']);
    }

    public function testRenderPreviewMethod()
    {
        $app = $this->bootingApp();

        $content = (string)new Browser()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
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

        $content = (string)new Browser()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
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

        $response = new Browser()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'browser' => [
                        'body' => ['en' => '{{greeting}} - News'],
                    ],
                ],
            ]),
            locale: 'en',
        );

        $this->assertSame(404, $response->getStatusCode());
    }
}