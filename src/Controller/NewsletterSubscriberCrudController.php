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
use Tobento\App\ImportExport\Crud\ExportBulkAction;
use Tobento\App\ImportExport\Crud\ImportBulkAction;
use Tobento\App\Notification\Newsletter\SubscriberOwnerContextInterface;
use Tobento\App\Notification\Newsletter\SubscriberOwnerRepositoryInterface;
use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\Newsletter\TopicsInterface;
use Tobento\Service\Acl\AclInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Validation\Rule\Passes;
use function Tobento\App\Translation\trans;

class NewsletterSubscriberCrudController extends AbstractCrudController
{
    /**
     * Must be unique, lowercase and only of [a-z-] characters.
     */
    public const RESOURCE_NAME = 'newsletter-subscribers';
    
    /**
     * Create a new instance.
     *
     * @param SubscriberRepositoryInterface $repository
     * @property TopicsInterface $topics
     * @property AclInterface $acl
     * @property LanguagesInterface $languages The languages of the subscribers, set by the feature.
     * @property null|SubscriberOwnerRepositoryInterface $ownerRepository
     * @property null|SubscriberOwnerContextInterface $ownerContext
     */
    public function __construct(
        SubscriberRepositoryInterface $repository,
        protected TopicsInterface $topics,
        protected AclInterface $acl,
        protected LanguagesInterface $languages,
        protected null|SubscriberOwnerRepositoryInterface $ownerRepository,
        protected null|SubscriberOwnerContextInterface $ownerContext,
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
        yield new Field\PrimaryId(name: 'id');
        
        yield new Field\Select(name: 'status', label: trans('Status'))
            ->options([
                'active' => trans('active'),
                'inactive' => trans('inactive'),
                'unconfirmed' => trans('unconfirmed'),
            ])
            ->formatValue(new Field\Formatter\Badge(classes: [
                'active' => 'text-success',
                'inactive' => 'text-error',
                'unconfirmed' => 'text-info',
            ]))
            ->infoText(trans('Newsletters will only be sent to active subscribers!'));
        
        yield new Field\Text(name: 'email', label: trans('E-Mail'))
            ->group(trans('General'))
            ->type('email')
            ->validate([
                'required_without:smartphone',
                'email',
                'maxLen:150',
                new Passes(
                    passes: function(mixed $value, SubscriberRepositoryInterface $repo) use ($action): bool {
                        if ($action->entity()->get('email') === $value) {
                            return true;
                        }
                        return is_null($repo->findOne(where: ['email' => $value])) ? true : false;
                    },
                    errorMessage: 'Email exists already.',
                ),
            ])
            ->requiredText(trans('required without smartphone'));
        
        yield new Field\Text(name: 'smartphone', label: trans('Smartphone'))
            ->group(trans('General'))
            ->validate([
                'required_without:email',
                'digit',
                'minLen:8',
                'maxLen:20',
                new Passes(
                    passes: function(mixed $value, SubscriberRepositoryInterface $repo) use ($action): bool {
                        if ($action->entity()->get('smartphone') === $value) {
                            return true;
                        }
                        return is_null($repo->findOne(where: ['smartphone' => $value])) ? true : false;
                    },
                    errorMessage: 'Smartphone exists already.',
                ),
            ])
            ->requiredText(trans('required without email'))
            ->infoText(trans('Country code followed by the phone number, e.g. 41791234567'));
        
        yield new Field\Radios(name: 'salutation', label: trans('Salutation'))
            ->group(trans('General'))
            ->options(['ms' => trans('Mrs'), 'mr' => trans('Mr')])
            ->selected(value: '0', action: 'create')
            ->displayInline();
        
        yield new Field\Text(name: 'firstname', label: trans('Firstname'))
            ->group(trans('General'))
            ->validate('string|maxLen:150');
        
        yield new Field\Text(name: 'lastname', label: trans('Lastname'))
            ->group(trans('General'))
            ->validate('string|maxLen:150');
        
        yield new Field\Select(name: 'locale', label: trans('Preferred Language'))
            ->group(trans('General'))
            ->options($this->languages->column('name', 'locale'));
        
        if (
            $this->ownerRepository
            && $this->ownerContext
            && $this->acl->can($this->ownerContext->permission())
        ) {
            yield new Field\Text(
                name: 'user_id',
                label: $this->ownerContext->label(),
            )
                ->group(trans('General'))
                ->resolve(
                    resolve: function (ActionInterface $action, Field\Text $field): void {
                        $entity = $field->entity();
                        $ownerName = $this->ownerRepository->findOwnerName((string)$entity->get('user_id'));
                        $field->value($ownerName ?? '---');
                    },
                    action: 'edit|index|show'
                )
                ->disabled();
        }
        
        yield new Field\Text(name: 'date_created', label: trans('Subscribed On'))
            ->group(trans('General'))
            ->type('datetime-local')
            ->creatable(false)
            ->formatValue(new Field\Formatter\Date(format: 'EEEE, dd. MMMM yyyy, HH:mm'));
        
        if ($this->topics->count() > 0) {
            yield new Field\Checkboxes(name: 'topics', label: trans('Topics'))
                ->group(trans('Topics'))
                ->options($this->topics->all())
                ->selected(value: $this->topics->names(), action: 'create');
        }
        
        foreach(['email' => 'Email', 'smartphone' => 'Smartphone'] as $channel => $channelName) {
            yield new Field\Text(name: 'verified.'.$channel, label: trans($channelName).' '.trans('verified at'))
                ->group(trans('Verified Channels'))
                ->type('datetime-local')
                ->formatValue(new Field\Formatter\Date(format: 'EEEE, dd. MMMM yyyy, HH:mm'));
        }
    }
    
    /**
     * Returns the configured actions.
     *
     * @return iterable<ActionInterface>|ActionsInterface
     */
    protected function configureActions(): iterable|ActionsInterface
    {
        $indexAction = new Action\Index(title: trans('Newsletter Subscribers'));
        
        if (
            $this->ownerContext
            && $this->ownerContext->route()
            && $this->acl->can($this->ownerContext->permission())
        ) {
            $indexAction->addButton(
                new Button\Link(label: $this->ownerContext->label(), group: 'entity')
                    ->name('viewOwner')
                    ->linkToRoute(
                        $this->ownerContext->route(),
                        fn(EntityInterface $entity): array => ['id' => $entity->get('user_id')]
                    )
                    ->raw()
            );
        }
        
        yield $indexAction
            ->removeButton('copy')
            ->groupButtons(
                except: ['edit'],
                button: new Button\Dropdown(label: '', icon: 'dots', group: 'entity')
                    ->name('more')
                    ->raw(),
            );;
        
        yield new Action\Create(title: trans('New Subscriber'))
            ->removeButton('copy');

        yield new Action\Store();

        yield new Action\Edit(title: trans('Edit Subscriber'))
            ->removeButton('copy');

        yield new Action\Update();

        yield new Action\Delete();

        yield new Action\BulkDelete();

        yield new Action\BulkEdit(name: 'edit-status', title: trans('Edit Status'))
            ->field('status');

        yield new Action\Show(title: trans('Show Subscriber'));

        yield new Action\ShowJson();
        
        if ($this->acl->can('newsletter-subscribers.export')) {
            yield new ExportBulkAction(
                name: 'export',
                title: trans('Export'),
            );
        }
        
        if ($this->acl->can('newsletter-subscribers.import')) {
            yield new ImportBulkAction(
                name: 'import',
                title: trans('Import'),
                withFields: [
                    'id', 'user_id', 'status',
                    'salutation', 'firstname', 'lastname', 'email', 'smartphone',
                    'locale', 'topics', 'verified', 'date_created'
                ],
                withFileFields: [],
            );
        }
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
            ...new Filter\Fields()
                ->fields($action->fields())
                ->except('verified.email', 'verified.smartphone', 'user_id')
                ->toFilters(),
            
            new Filter\FieldsSortOrder()->except('verified.email', 'verified.smartphone'),
            
            new Filter\ModalButton()->group('header'),
            
            new Filter\Group(name: 'group-columns')->group('modal')->label(trans('Columns'))->open(false),
            
            new Filter\Columns()
                ->group('group-columns')
                ->default('email', 'smartphone', 'salutation', 'firstname', 'lastname', 'status', 'actions'),
            
            new Filter\Group(name: 'group-pagination')->group('modal')->label(trans('Pagination'))->open(false),
            
            new Filter\PaginationItemsPerPage()
                ->group('group-pagination')
                ->open(false),
            
            new Filter\Pagination()->group('footer'),
        ];
    }
}