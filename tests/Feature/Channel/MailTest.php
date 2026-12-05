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
use Tobento\App\Block\Mail\MailEditorFactory;
use Tobento\App\Notification\Channel\ChannelInterface;
use Tobento\App\Notification\Channel\Mail;
use Tobento\App\Notification\Channel\MailMessageInterface;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\User\Address;
use Tobento\Service\View\ViewInterface;

use function Tobento\App\Translation\trans;

class MailTest extends \Tobento\App\Testing\TestCase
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
        $this->assertInstanceof(ChannelInterface::class, new Mail());
        $this->assertInstanceof(MailMessageInterface::class, new Mail());
    }
    
    public function testNameAndTitleMethods()
    {
        $app = $this->bootingApp();
        
        $channel = new Mail();
        $this->assertSame('mail', $channel->name());
        $this->assertSame('Mail', $channel->title());
        
        $channel = new Mail(name: 'mail-foo', title: 'Email');
        $this->assertSame('mail-foo', $channel->name());
        $this->assertSame('Email', $channel->title());
    }
    
    public function testThrowsInvalidArgumentExceptionIfInvalidName()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $channel = new Mail(name: 'mail foo');
    }

    public function testToMailMessageMethod()
    {
        $fileStorage = $this->fakeFileStorage();
        $http = $this->fakeHttp();
        $app = $this->bootingApp();
        $fileStorage->storage(name: 'uploads-private')->write(
            path: 'file.pdf',
            content: (string)$http->getFileFactory()->createFile('file.pdf')->getStream()
        );
        
        $message = new Mail()->toMailMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                email: 'john.doe@example.com',
                locale: 'en',
            )),
            channel: 'mail',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => ['en' => '{{greeting}} - Lorem <a href="http://localhost/link">link</a>'],
                            ],
                        ],
                        'attachments' => [
                            ['src' => ['en' => 'file.pdf'], 'storage' => 'uploads-private'],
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
        
        $this->assertSame('Dear Mr. John Doe - News', $message->getSubject());
        $this->assertSame('mail/templated', $message->getHtml()->name());
        $this->assertSame('en', $message->getHtml()->data()['locale']);
        
        $blockHtml = $message->getHtml()->data()['blocks'][0]->render(view: $app->get(ViewInterface::class));
        
        $this->assertStringContainsString('Dear Mr. John Doe - Lorem', $blockHtml);
        $this->assertStringContainsString('http://localhost/nft/', $blockHtml);
        
        $this->assertSame('file.pdf', $message->parameters()->first()->filename());
    }
    
    public function testToMailMessageMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        $fileStorage = $this->fakeFileStorage();
        $http = $this->fakeHttp();
        $app = $this->getApp();
        $app->on(MailEditorFactory::class, function(MailEditorFactory $factory, LanguagesInterface $languages) {
            return $factory->withLanguages($languages);
        });
        
        $app->booting();
        $fileStorage->storage(name: 'uploads-private')->write(
            path: 'datei.pdf',
            content: (string)$http->getFileFactory()->createFile('datei.pdf')->getStream()
        );
        
        $message = new Mail()->toMailMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                email: 'john.doe@example.com',
                locale: 'de',
            )),
            channel: 'mail',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News', 'de' => '{{greeting}} - Neuigkeiten'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => [
                                    'en' => '{{greeting}} - Lorem <a href="http://localhost/link">link</a>',
                                    'de' => '{{greeting}} - DE <a href="http://localhost/link">link</a>'
                                ],
                            ],
                        ],
                        'attachments' => [
                            ['src' => ['en' => 'file.pdf'], 'storage' => 'uploads-private'],
                            ['src' => ['de' => 'datei.pdf'], 'storage' => 'uploads-private'],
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
        
        $this->assertSame('Sehr geehrter Herr John Doe - Neuigkeiten', $message->getSubject());
        $this->assertSame('mail/templated', $message->getHtml()->name());
        $this->assertSame('de', $message->getHtml()->data()['locale']);
        
        $blockHtml = $message->getHtml()->data()['blocks'][0]->render(view: $app->get(ViewInterface::class));
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - DE', $blockHtml);
        $this->assertStringContainsString('http://localhost/nft/', $blockHtml);
        
        $this->assertSame('datei.pdf', $message->parameters()->first()->filename());
    }
    
    public function testToMailMessageMethodUsesDefaultLanguageIfRecipientLanguageNotExists()
    {
        $this->withLanguages('en', 'de');
        $fileStorage = $this->fakeFileStorage();
        $http = $this->fakeHttp();
        $app = $this->getApp();
        $app->on(MailEditorFactory::class, function(MailEditorFactory $factory, LanguagesInterface $languages) {
            return $factory->withLanguages($languages);
        });
        
        $app->booting();
        $fileStorage->storage(name: 'uploads-private')->write(
            path: 'file.pdf',
            content: (string)$http->getFileFactory()->createFile('file.pdf')->getStream()
        );
        
        $message = new Mail()->toMailMessage(
            recipient: new AddressRecipient(new Address(
                key: 'primary',
                salutation: 'mr',
                name: 'John Doe',
                email: 'john.doe@example.com',
                locale: 'fr',
            )),
            channel: 'mail',
            type: $app->get(NotificationTypesInterface::class)->get('newsletter'),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News', 'de' => '{{greeting}} - Neuigkeiten'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => [
                                    'en' => '{{greeting}} - Lorem <a href="http://localhost/link">link</a>',
                                    'de' => '{{greeting}} - DE <a href="http://localhost/link">link</a>'
                                ],
                            ],
                        ],
                        'attachments' => [
                            ['src' => ['en' => 'file.pdf'], 'storage' => 'uploads-private'],
                            ['src' => ['de' => 'datei.pdf'], 'storage' => 'uploads-private'],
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
        
        $this->assertStringContainsString(' - News', $message->getSubject());
        $this->assertSame('en', $message->getHtml()->data()['locale']);
        
        $blockHtml = $message->getHtml()->data()['blocks'][0]->render(view: $app->get(ViewInterface::class));
        
        $this->assertStringContainsString(' - Lorem', $blockHtml);
        $this->assertSame('file.pdf', $message->parameters()->first()->filename());
    }

    public function testRenderPreviewMethod()
    {
        $app = $this->bootingApp();

        $content = (string)new Mail()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                        'attachments' => [
                            ['src' => ['en' => 'file.pdf'], 'storage' => 'uploads'],
                        ],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $this->assertStringContainsString('Dear Mr. John Doe - News', $content);
        $this->assertStringContainsString('To: john.doe@example.com', $content);
        $this->assertStringContainsString('file.pdf', $content);
        $this->assertStringContainsString('notifications/1/preview/mail?language=en', $content);
    }
    
    public function testRenderPreviewMethodInAnotherLanguage()
    {
        $app = $this->bootingApp();
        
        $content = (string)new Mail()->renderPreview(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - NEWS', 'de' => '{{greeting}} - Neuigkeiten'],
                        'attachments' => [
                            ['src' => ['en' => 'file.pdf', 'de' => 'datei.pdf'], 'storage' => 'uploads'],
                        ],
                    ],
                ],
            ]),
            locale: 'de',
        );
        
        $this->assertStringContainsString('Sehr geehrter Herr John Doe - Neuigkeiten', $content);
        $this->assertStringContainsString('To: john.doe@example.com', $content);
        $this->assertStringContainsString('datei.pdf', $content);
        $this->assertStringContainsString('notifications/1/preview/mail?language=de', $content);
    }
    
    public function testToPreviewResponseMethod()
    {
        $app = $this->bootingApp();
        
        $response = new Mail()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => ['en' => 'Lorem'],
                            ],
                        ],
                    ],
                ],
            ]),
            locale: 'en',
        );
        
        $content = (string)$response->getBody();
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('<html lang="en">', $content);
        $this->assertStringContainsString('Lorem', $content);
    }
    
    public function testToPreviewResponseMethodInAnotherLanguage()
    {
        $this->withLanguages('en', 'de');
        
        $app = $this->getApp();
        
        $app->on(MailEditorFactory::class, function(MailEditorFactory $factory, LanguagesInterface $languages) {
            return $factory->withLanguages($languages);
        });
        
        $app->booting();
        
        $response = new Mail()->toPreviewResponse(
            container: $app->container(),
            entity: new NotificationEntity([
                'id' => 1,
                'type' => 'newsletter',
                'data' => [
                    'mail' => [
                        'subject' => ['en' => '{{greeting}} - News'],
                        'message' => [
                            [
                                'type' => 'text',
                                'editor' => 'mail',
                                'status' => 'active',
                                'id' => 1,
                                'translation' => ['en' => 'Lorem', 'de' => 'Text'],
                            ],
                        ],
                    ],
                ],
            ]),
            locale: 'de',
        );
        
        $content = (string)$response->getBody();
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('<html lang="de">', $content);
        $this->assertStringContainsString('Text', $content);
    }
}