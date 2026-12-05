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

namespace Tobento\App\Notification\Test\Feature;

use Tobento\App\AppInterface;
use Tobento\App\Language\ContentLanguagesInterface;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Console\NotificationsSendCommand;
use Tobento\App\Notification\Feature\Notifications;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Notification\CustomNotification;
use Tobento\App\Notification\NotificationEntity;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\Type\ResetPasswordNotification;
use Tobento\Service\Console\Test\TestCommand;
use Tobento\Service\Language\LanguageFactory;
use Tobento\Service\Language\Languages;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\ChannelMessagesInterface;
use Tobento\Service\Seeder\SeedInterface;

class NotificationLanguagesTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    use \Tobento\App\Testing\Database\RefreshDatabases;

    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);

        // Other languages than the content languages, used as the languages of a type:
        $app->set(Languages::class, static function (): LanguagesInterface {
            $languageFactory = new LanguageFactory();

            return new Languages(
                $languageFactory->createLanguage(locale: 'en', default: true),
                $languageFactory->createLanguage(locale: 'fr'),
            );
        });

        return $app;
    }

    protected function getCrudController(): string
    {
        return \Tobento\App\Notification\Controller\NotificationCrudController::class;
    }

    protected function getSeedDefinition(): null|\Closure
    {
        return function (SeedInterface $seed): array {
            return [
                'status' => 'inactive',
                'name' => 'Name',
                'notify_via' => ['sms'],
                'type' => 'reset.password',
                'app_id' => 'frontend',
                'data' => [
                    'sms' => [
                        'subject' => ['en' => 'SMS Subject', 'de' => 'SMS Thema', 'fr' => 'SMS Sujet'],
                    ],
                ],
            ];
        };
    }

    /**
     * Adds the reset password notification type with the given languages.
     *
     * @param string|array $languages
     * @return void
     */
    protected function addResetPasswordType(string|array $languages): void
    {
        $this->getApp()->on(
            NotificationTypesInterface::class,
            function(NotificationTypesInterface $types, ChannelsInterface $channels) use ($languages): void {
                $types->add(new ResetPasswordNotification(
                    channels: $channels->only('mail', 'sms'),
                    supportedAppIds: ['frontend', 'backend'],
                    languages: $languages,
                ));
            }
        );
    }

    public function testLanguagesMethodOfNewsletterTypeReturnsContentLanguages()
    {
        $this->withLanguages('en', 'de');
        $app = $this->bootingApp();

        $languages = $app->get(NotificationTypesInterface::class)->get('newsletter')->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'newsletter']),
        );

        $this->assertInstanceof(ContentLanguagesInterface::class, $languages);
        $this->assertSame(['en', 'de'], $languages->column('key'));
    }

    public function testLanguagesMethodOfCustomTypeReturnsContentLanguagesByDefault()
    {
        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: ContentLanguagesInterface::class);
        $app = $this->bootingApp();

        $languages = $app->get(NotificationTypesInterface::class)->get('reset.password')->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password', 'app_id' => 'frontend']),
        );

        $this->assertSame(['en', 'de'], $languages->column('key'));
    }

    public function testLanguagesMethodOfCustomTypeReturnsLanguagesOfClass()
    {
        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);
        $app = $this->bootingApp();

        $languages = $app->get(NotificationTypesInterface::class)->get('reset.password')->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password', 'app_id' => 'frontend']),
        );

        $this->assertSame(['en', 'fr'], $languages->column('key'));
    }

    public function testLanguagesMethodOfCustomTypeReturnsLanguagesOfAppId()
    {
        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: [
            'frontend' => ContentLanguagesInterface::class,
            'backend' => Languages::class,
        ]);
        $app = $this->bootingApp();
        $type = $app->get(NotificationTypesInterface::class)->get('reset.password');

        $languages = $type->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password', 'app_id' => 'frontend']),
        );

        $this->assertSame(['en', 'de'], $languages->column('key'));

        $languages = $type->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password', 'app_id' => 'backend']),
        );

        $this->assertSame(['en', 'fr'], $languages->column('key'));
    }

    public function testLanguagesMethodOfCustomTypeUsesFirstSupportedAppIdIfAppIdIsEmpty()
    {
        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: ['frontend' => Languages::class]);
        $app = $this->bootingApp();

        $languages = $app->get(NotificationTypesInterface::class)->get('reset.password')->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password']),
        );

        $this->assertSame(['en', 'fr'], $languages->column('key'));
    }

    public function testLanguagesMethodOfCustomTypeReturnsContentLanguagesIfAppIdIsNotInLanguages()
    {
        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: ['frontend' => Languages::class]);
        $app = $this->bootingApp();

        $languages = $app->get(NotificationTypesInterface::class)->get('reset.password')->languages(
            container: $app->container(),
            entity: new NotificationEntity(['id' => 1, 'type' => 'reset.password', 'app_id' => 'backend']),
        );

        $this->assertSame(['en', 'de'], $languages->column('key'));
    }

    public function testEditActionShowsMessagesInTheLanguagesOfTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));

        $this->getSeedFactory()->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('SMS Subject')
            ->assertBodyContains('SMS Sujet')
            ->assertBodyNotContains('SMS Thema');
    }

    public function testEditActionShowsMessagesInTheLanguagesOfTheAppId()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: [
            'frontend' => ContentLanguagesInterface::class,
            'backend' => Languages::class,
        ]);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));

        $this->getSeedFactory(['app_id' => 'backend'])->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('SMS Subject')
            ->assertBodyContains('SMS Sujet')
            ->assertBodyNotContains('SMS Thema');
    }

    public function testSendViewActionShowsTheLanguagesOfTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/send');

        $this->getSeedFactory()->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('value="fr"')
            ->assertBodyNotContains('value="de"');
    }

    public function testSendActionFailsIfLocaleIsNotInTheLanguagesOfTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->previousUri('notifications/1/send');
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['de'],
            'name' => 'John Doe',
            'smartphone' => '999666333',
        ]);

        $this->getSeedFactory()->times(1)->create();

        $http->response()->assertStatus(302);

        $notifier->assertNotSent(CustomNotification::class);
    }

    public function testSendActionSendsInTheLanguageOfTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $notifier = $this->fakeNotifier();
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'notifications/1/send')->body([
            'locales' => ['fr'],
            'name' => 'John Doe',
            'smartphone' => '999666333',
        ]);

        $this->getSeedFactory()->times(1)->create();

        $http->response()->assertStatus(302);

        $notifier->assertSent(CustomNotification::class, function(ChannelMessagesInterface $messages): bool {
            $this->assertSame('SMS Sujet', $messages->get('sms')->message()->getSubject());
            return true;
        });
    }

    public function testPreviewActionShowsTheMessagesInTheLanguageOfTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview', query: ['language' => 'fr']);

        $this->getSeedFactory()->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('SMS Sujet');
    }

    public function testPreviewActionShowsTheMessagesInTheDefaultLanguageIfLanguageIsNotInTheType()
    {
        $this->fakeConfig()->with('notification.features', [
            new Notifications(withAcl: false),
        ]);

        $this->withLanguages('en', 'de');
        $this->addResetPasswordType(languages: Languages::class);

        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: 'notifications/1/preview', query: ['language' => 'de']);

        $this->getSeedFactory()->times(1)->create();

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('SMS Subject')
            ->assertBodyNotContains('SMS Thema');
    }

    public function testSendCommandSendsInTheDefaultLanguageIfRecipientLanguageIsNotInTheType()
    {
        $this->withLanguages('en', 'de');
        $notifier = $this->fakeNotifier();
        $app = $this->bootingApp();

        $app->get(NotificationRepositoryInterface::class)->create([
            'name' => 'Newsletter',
            'status' => 'active',
            'type' => 'newsletter',
            'notify_via' => ['sms'],
            'data' => [
                'sms' => [
                    'subject' => ['en' => 'News', 'de' => 'Neuigkeiten'],
                ],
            ],
        ]);

        $app->get(SubscriberRepositoryInterface::class)->create([
            'status' => 'active',
            'smartphone' => '999666333',
            'locale' => 'fr',
        ]);

        new TestCommand(
            command: NotificationsSendCommand::class,
        )
        ->expectsExitCode(0)
        ->execute($app->container());

        $notifier->assertSent(CustomNotification::class, function(ChannelMessagesInterface $messages): bool {
            $this->assertSame('fr', $messages->recipient()->getLocale());
            $this->assertSame('News', $messages->get('sms')->message()->getSubject());
            return true;
        });
    }
}