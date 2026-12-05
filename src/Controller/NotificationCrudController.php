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
 
namespace Tobento\App\Notification\Controller;

use Tobento\App\Crud\AbstractCrudController;
use Tobento\App\Crud\Action;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Button;
use Tobento\App\Crud\Entity\Entity;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Crud\Filter;
use Tobento\App\Crud\Filter\FiltersInterface;
use Tobento\App\Crud\Filter\FilterInterface;
use Tobento\App\Crud\Html\Message;
use Tobento\App\Crud\Input\InputInterface;
use Tobento\App\Http\Exception\HttpException;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\App\Notification\ReportAwareInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\Tracking\EventRepositoryInterface;
use Tobento\Service\Language\LanguageInterface;
use function Tobento\App\Translation\trans;

class NotificationCrudController extends AbstractCrudController
{
    /**
     * Must be unique, lowercase and only of [a-z-] characters.
     */
    public const RESOURCE_NAME = 'notifications';
    
    /**
     * Create a new NotificationCrudController instance.
     *
     * @param NotificationRepositoryInterface $repository
     * @param NotificationTypesInterface $types
     * @param ClickRepositoryInterface $clickRepository
     * @param EventRepositoryInterface $eventRepository
     */
    public function __construct(
        NotificationRepositoryInterface $repository,
        protected NotificationTypesInterface $types,
        protected ClickRepositoryInterface $clickRepository,
        protected EventRepositoryInterface $eventRepository,
    ) {
        $this->repository = $repository;
    }
    
    /**
     * Returns the configured fields.
     *
     * @param ActionInterface $action
     * @return iterable<FieldInterface>|FieldsInterface
     */
    protected function configureFields(ActionInterface $action): iterable|FieldsInterface
    {
        // return the fields for the create and store action:
        if (in_array($action->name(), ['create', 'store'])) {
            yield new Field\PrimaryId(name: 'id');
            
            yield new Field\Value(name: 'status')
                ->group(trans('Notification'))
                ->value('inactive');
            
            yield new Field\Text(name: 'name', label: trans('Name'))
                ->group(trans('Notification'))
                ->validate('required|string|htmlclean|maxLen:200');
            
            yield new Field\Select(name: 'type', label: trans('Notification Type'))
                ->group(trans('Notification'))
                ->options($this->types->titles())
                ->validate('required')
                ->infoText(
                    new Message(
                        summary: trans('Type Descriptions'),
                        keyedList: $this->types->descriptions(),
                        open: true,
                    )
                );
            
            yield new Field\Value(name: 'replaces_notification')
                ->group(trans('Notification'))
                ->process(
                    action: 'store',
                    processor: function(FieldInterface $field, InputInterface $input): void {
                        $type = $input->get('type', '');
                        
                        if ($this->types->has($type)) {
                            $type = $this->types->get($type);
                            
                            if ($type->replacesNotification()) {
                                $input->set($field->name(), $type->replacesNotification());
                            }
                        }
                    }
                );
            
            return;
        }
        
        // return the fields for the index action:
        if (in_array($action->name(), ['index', 'bulk-delete'])) {
            yield new Field\PrimaryId(name: 'id');
            
            yield new Field\Select(name: 'status', label: trans('Status'))
                ->options([
                    'active' => trans('active'),
                    'inactive' => trans('inactive'),
                    'sent' => trans('sent'),
                ])
                ->formatValue(new Field\Formatter\Badge(classes: [
                    'active' => 'text-success',
                    'inactive' => 'text-error',
                    'sent' => 'text-highlight',
                ]));
            
            yield new Field\Text(name: 'name', label: trans('Name'));
            
            yield new Field\Select(name: 'type', label: trans('Type'))->options($this->types->titles());
            
            yield new Field\Select(name: 'app_id', label: trans('App ID'))->options($this->types->supportedAppIds());
            
            yield new Field\Text(name: 'replaces_notification', label: trans('Replaces Notification'));
            
            yield new Field\Text(name: 'meta.total', label: trans('Total To Send'));
            yield new Field\Text(name: 'meta.sent', label: trans('Current Sent'));
            
            return;
        }
        
        // return the specific fields from the type:
        $typeName = $action->getInput()->get('type', 'default');
        
        if (in_array($action->name(), ['edit', 'update', 'delete'])) {
            $typeName = $action->entity()->get('type', 'default');
        }
        
        if (!$this->types->has($typeName)) {
            throw new NotFoundException();
        }
        
        $type = $this->types->get($typeName);
        
        // The messages are written in the languages of the type:
        if (in_array($action->name(), ['edit', 'update'])) {
            $this->applyTypeLocales(action: $action, type: $type);
        }
        
        foreach($type->configureFields($action) as $field) {
            yield $field;
        }
    }
    
    /**
     * Applies the languages of the type as the locales of the action,
     * so the translatable fields, e.g. the messages, use them.
     *
     * @param ActionInterface $action
     * @param NotificationTypeInterface $type
     * @return void
     */
    protected function applyTypeLocales(ActionInterface $action, NotificationTypeInterface $type): void
    {
        $entity = $this->repository()->findById($action->entity()->id());
        
        if (! $entity instanceof NotificationEntityInterface) {
            return;
        }
        
        // The default language first, as the first one is used as the locale:
        $languages = $type->languages(container: $action->container(), entity: $entity)->sort(
            fn(LanguageInterface $a, LanguageInterface $b): int => $b->default() <=> $a->default()
        );
        
        $action->locales($languages->column('name', 'key'));
    }
    
    /**
     * Returns the configured actions.
     *
     * @return iterable<ActionInterface>|ActionsInterface
     */
    protected function configureActions(): iterable|ActionsInterface
    {
        $actions = new Action\Actions(
            new Action\Index(title: trans('Notifications'))
                ->removeButton('copy')
                ->reorderButtons('preview', 'send', 'report')
                ->addButton(new Button\Link(label: trans('Preview'), group: 'entity')
                    ->name('preview')
                    ->raw()
                    ->linkToRoute('notifications.preview', function(EntityInterface $entity): array {
                        return ['id' => $entity->id()];
                    })
                )
                ->displayButtonIf('preview', function(EntityInterface $entity): bool {
                    if (! $this->types->has($entity->get('type', ''))) {
                        return false;
                    }
                    
                    $type = $this->types->get($entity->get('type'));

                    return $type->hasPreviewNotification();
                })
                ->addButton(new Button\Link(label: trans('Send For Review'), group: 'entity')
                    ->name('send')
                    ->raw()
                    ->linkToRoute('notifications.send', function(EntityInterface $entity): array {
                        return ['id' => $entity->id()];
                    })
                )
                ->displayButtonIf('send', function(EntityInterface $entity): bool {
                    if (! $this->types->has($entity->get('type', ''))) {
                        return false;
                    }
                    
                    $type = $this->types->get($entity->get('type'));

                    return $type->canSendPreviewNotification();
                })
                ->addButton(new Button\Link(label: trans('Report'), group: 'entity')
                    ->name('report')
                    ->raw()
                    ->linkToRoute('notifications.report', function(EntityInterface $entity): array {
                        return ['id' => $entity->id()];
                    })
                )
                ->displayButtonIf('report', function(EntityInterface $entity): bool {
                    if (! $this->types->has($entity->get('type', ''))) {
                        return false;
                    }
                    
                    $type = $this->types->get($entity->get('type'));

                    return $type instanceof ReportAwareInterface;
                })
                ->groupButtons(
                    except: ['edit'],
                    button: new Button\Dropdown(label: '', icon: 'dots', group: 'entity')
                        ->name('more')
                        ->raw(),
                ),
            
            new Action\Create(title: trans('New Notification'))
                ->removeButton('copy', 'new'),
            
            new Action\Store(),
            
            new Action\Edit(title: trans('Edit Notification'))
                ->removeButton('copy', 'new')
                ->addButton(new Button\Button(label: trans('Save & Preview'), group: 'entity')
                    ->name('preview')
                    ->linkToRoute('notifications.preview', function(EntityInterface $entity): array {
                        return ['id' => $entity->id()];
                    })
                    ->attr(name: 'name', value: 'next_action')
                    ->attr(name: 'value', value: 'edit|preview')
                    ->attr(name: 'data-loading', value: 'true')
                    ->ajaxAction()
                    ->primary(),
                )
                ->displayButtonIf('preview', function(EntityInterface $entity): bool {
                    if (! $this->types->has($entity->get('type', ''))) {
                        return false;
                    }
                    
                    $type = $this->types->get($entity->get('type'));

                    return $type->hasPreviewNotification();
                }),
            
            new Action\Update(),
            
            new Action\Delete(),
            
            new Action\BulkDelete(),
        );
        
        // configure actions for each type:
        foreach($this->types as $type) {
            $type->configureActions($actions);
        }
        
        return $actions;
    }
    
    /**
     * Returns the configured filters.
     *
     * @param ActionInterface $action
     * @return iterable<FilterInterface>|FiltersInterface
     */
    protected function configureFilters(ActionInterface $action): iterable|FiltersInterface
    {
        return [
            ...new Filter\Fields()->fields($action->fields())->toFilters(),
            
            new Filter\FieldsSortOrder(),
            
            new Filter\ModalButton()->group('header'),
            
            new Filter\Group(name: 'group-columns')->group('modal')->label(trans('Columns'))->open(false),
            
            new Filter\Columns()
                ->group('group-columns')
                ->default('name', 'type', 'status', 'actions'),
            
            new Filter\Group(name: 'group-pagination')->group('modal')->label(trans('Pagination'))->open(false),
            
            new Filter\PaginationItemsPerPage()
                ->group('group-pagination')
                ->open(false),
            
            new Filter\Pagination()->group('footer'),
        ];
    }
    
    /**
     * Delete entity.
     *
     * @param int|string $id
     * @param EntityInterface $entity
     * @return void
     */
    public function deleteEntity(int|string $id, EntityInterface $entity): void
    {
        $this->clickRepository->delete(where: ['notification_id' => $id]);
        $this->eventRepository->delete(where: ['notification_id' => $id]);
        
        $this->repository()->deleteById(id: $id);
    }
}