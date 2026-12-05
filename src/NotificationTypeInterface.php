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
 
namespace Tobento\App\Notification;

use Psr\Container\ContainerInterface;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\NotifierInterface;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Repository\ReadRepositoryInterface;

interface NotificationTypeInterface
{
    /**
     * Returns the type name.
     *
     * @return string
     */
    public function name(): string;
    
    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string;
    
    /**
     * Returns the description.
     *
     * @return string
     */
    public function description(): string;
    
    /**
     * Returns the channels.
     *
     * @return ChannelsInterface
     */
    public function channels(): ChannelsInterface;
    
    /**
     * Returns the block editor name.
     *
     * @return string
     */
    public function blockEditorName(): string;
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return iterable<FieldInterface>|FieldsInterface
     */
    public function configureFields(ActionInterface $action): iterable|FieldsInterface;
    
    /**
     * Configure actions.
     *
     * @param ActionsInterface $actions
     * @return void
     */
    public function configureActions(ActionsInterface $actions): void;
    
    /**
     * Returns the notification name which to replace or null if not supported.
     *
     * @return null|string
     */
    public function replacesNotification(): null|string;
    
    /**
     * Returns true if a preview notification exists, otherwise false.
     *
     * @return bool
     */
    public function hasPreviewNotification(): bool;
    
    /**
     * Returns true if a preview notification can be sent, otherwise false.
     *
     * @return bool
     */
    public function canSendPreviewNotification(): bool;
    
    /**
     * Create a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|NotificationInterface
     */
    public function createPreviewNotification(
        ContainerInterface $container,
        NotificationEntityInterface $entity
    ): null|NotificationInterface;
    
    /**
     * Returns the recipient repository to send the notification to
     * or null if not supported.
     * MUST return entities implementing \Tobento\Service\Notifier\RecipientInterface
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|ReadRepositoryInterface
     */
    public function recipientRepository(
        ContainerInterface $container,
        NotificationEntityInterface $entity
    ): null|ReadRepositoryInterface;
    
    /**
     * Returns the languages the notification is written and sent in,
     * usually the languages of the recipients.
     *
     * The message of each channel is written per language, and sent to a
     * recipient in the language of the recipient's locale.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return LanguagesInterface
     */
    public function languages(ContainerInterface $container, NotificationEntityInterface $entity): LanguagesInterface;
    
    /**
     * Modify recipients queried from the recipient repository.
     *
     * @param iterable<object> $recipients
     * @param NotificationEntityInterface $entity
     * @return iterable<int|string, RecipientInterface>
     */
    public function modifyRepositoryRecipients(iterable $recipients, NotificationEntityInterface $entity): iterable;
    
    /**
     * Returns the where parameters used to query the recipients.
     *
     * @param NotificationEntityInterface $entity
     * @return array
     */
    public function getWhereParameters(NotificationEntityInterface $entity): array;
    
    /**
     * Resolves the notifier to be used for sending the notification.
     *
     * @param NotifierInterface $notifier The current app's notifier.
     * @param ContainerInterface $container The current app container.
     * @param NotificationEntityInterface $entity The notification entity.
     * @return NotifierInterface The resolved notifier to use for sending.
     */
    public function resolveNotifier(
        NotifierInterface $notifier,
        ContainerInterface $container,
        NotificationEntityInterface $entity,
    ): NotifierInterface;

    /**
     * Returns the configured placeholders.
     *
     * @return PlaceholdersInterface
     */
    public function configurePlaceholders(): PlaceholdersInterface;
    
    /**
     * Create notification for the given entity and notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param null|NotificationInterface $notification
     * @return NotificationInterface
     */
    public function createNotification(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        null|NotificationInterface $notification = null,
    ): NotificationInterface;
}