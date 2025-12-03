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
use Tobento\App\Notification\Task\SendNotificationRegistry;
use Tobento\App\Seeding\User\UserFactory;
use Tobento\App\Task\Feature\TaskResults;
use Tobento\App\Task\Feature\Tasks;
use Tobento\App\Task\RegistriesInterface;
use Tobento\App\Task\TaskRepositoryInterface;
use Tobento\App\Task\TaskResultRepositoryInterface;

class TaskSendNotificationRegistryTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Notification\Boot\Notification::class);
        $app->boot(\Tobento\App\Task\Boot\Task::class);
        $app->boot(\Tobento\App\Seeding\Boot\Seeding::class);
        
        $app->on(
            RegistriesInterface::class,
            static function(RegistriesInterface $registries): void {
                $registries->add(id: 'newsletter.send', registry: new SendNotificationRegistry(
                    name: 'Send Newsletters',

                    // You may customize the statuses the user can select to send only:
                    allowedStatuses: ['active'], // default

                    // You may customize the notification types the user can select to send:
                    allowedTypes: ['newsletter'], // default

                    // You may customize the max. interval the user can to send:
                    maxAllowedIntervalToSend: 20, // default

                    // You may customize the max. interval the user can to queue:
                    maxAllowedIntervalToQueue: 20000, // default

                    // You may customize the queues the user can select:
                    allowedQueueNames: ['file'], // default

                    // You may add task parameters to be always processed:
                    parameters: [
                        new \Tobento\Service\Schedule\Parameter\WithoutOverlapping(),
                    ],

                    // Define the supported apps where the task can be run:
                    supportedAppIds: ['root', 'backend'],
                ));
            }
        );
        
        return $app;
    }
    
    protected function getCrudController(): string
    {
        return \Tobento\App\Task\Controller\TaskCrudController::class;
    }
    
    public function testStoreAction()
    {
        $this->fakeConfig()->with('task.features', [
            new Tasks(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCreateUri());
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'name' => 'Foo',
            'registry_id' => 'newsletter.send',
        ]);

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);

        $this->assertSame(1, $this->getCrudRepository()->count());
        
        $this->assertSame('Foo', $this->getCrudRepository()->findById(1)->name());
    }
    
    public function testEditAction()
    {
        $this->fakeConfig()->with('task.features', [
            new Tasks(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $this->getSeedFactory(['registry_id' => 'newsletter.send'])->times(1)->create();
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Edit Task')
            ->assertCrudFormFieldExists(field: 'name')
            ->assertCrudFormFieldExists(field: 'registry_id')
            ->assertCrudFormFieldExists(field: 'status')
            ->assertCrudFormFieldExists(field: 'data.timezone')
            ->assertCrudFormFieldExists(field: 'data.cron')
            ->assertCrudFormFieldExists(field: 'data.frequency.time')
            ->assertCrudFormFieldExists(field: 'data.task_before')
            ->assertCrudFormFieldExists(field: 'data.task_after')
            ->assertCrudFormFieldExists(field: 'data.task_failed')
            ->assertCrudFormFieldExists(field: 'data.notification.types')
            ->assertCrudFormFieldExists(field: 'data.notification.status')
            ->assertCrudFormFieldExists(field: 'data.notification.queue')
            ->assertCrudFormFieldExists(field: 'data.notification.interval')
            ->assertCrudFormFieldExists(field: 'data.notification.tries')
            ->assertCrudFormFieldExists(field: 'data.notification.priority')
            ->assertCrudFormFieldExists(field: 'data.notification.encrypt');
    }
    
    public function testUpdateAction()
    {
        $this->fakeConfig()->with('task.features', [
            new Tasks(withAcl: false),
        ]);
        
        $http = $this->fakeHttp();
        $http->previousUri($this->generateIndexUri());
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'name' => 'Foo',
            'status' => 'active',
            'app_ids' => ['root'],
            'data' => [
                'timezone' => 'Europe/Berlin',
                'monitor' => '1',
                'notification' => [
                    'types' => ['newsletter'],
                    'status' => 'active',
                    'queue' => 'file',
                    'interval' => 30,
                    'tries' => 2,
                    'priority' => 50,
                    'encrypt' => '1',
                ],
            ]
        ]);
        
        $this->getSeedFactory(['registry_id' => 'newsletter.send'])->times(1)->create();

        $http->followRedirects()
            ->assertStatus(200)
            ->assertCrudIndexEntityCount(1);
        
        $task = $this->getCrudRepository()->findById(1);
        $this->assertSame('Foo', $task->name());
        $this->assertSame(['newsletter'], $task->data('notification.types'));
        $this->assertSame('active', $task->data('notification.status'));
        $this->assertSame('file', $task->data('notification.queue'));
        $this->assertSame(30, $task->data('notification.interval'));
        $this->assertSame(2, $task->data('notification.tries'));
        $this->assertSame(50, $task->data('notification.priority'));
        $this->assertSame('1', $task->data('notification.encrypt'));
    }
    
    public function testRunTask()
    {
        $this->fakeConfig()->with('task.features', [
            new Tasks(withAcl: false),
            new TaskResults(),
        ]);
        
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: 'tasks/1/run');

        $app = $this->bootingApp();
        $app->get(TaskRepositoryInterface::class)->create([
            'registry_id' => 'newsletter.send',
            'app_ids' => ['root'],
            'data' => ['task_after' => ['save.result']],
        ]);
        
        $http->response()->assertStatus(302)->assertLocation('tasks');
        $http->followRedirects()->assertStatus(200);
        
        $result = $app->get(TaskResultRepositoryInterface::class)->findById(1);
        $this->assertSame('root:1:newsletter.send', $result?->get('task_id'));
        $this->assertSame('successful', $result?->get('status'));
        $this->assertStringContainsString('No notification to send.', $result?->get('result'));
    }
}