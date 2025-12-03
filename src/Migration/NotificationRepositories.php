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

namespace Tobento\App\Notification\Migration;

use Tobento\App\Notification\Newsletter\SubscriberRepositoryInterface;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\Tracking\TokenRepositoryInterface;
use Tobento\App\Notification\Tracking\ClickRepositoryInterface;
use Tobento\App\Notification\Tracking\EventRepositoryInterface;
use Tobento\Service\Migration\Actions;
use Tobento\Service\Migration\ActionsInterface;
use Tobento\Service\Migration\MigrationInterface;
use Tobento\Service\Repository\Storage\Migration\RepositoryAction;
use Tobento\Service\Repository\Storage\Migration\RepositoryDeleteAction;

class NotificationRepositories implements MigrationInterface
{
    /**
     * Create a new NotificationRepositories instance.
     *
     * @param NotificationRepositoryInterface $notificationRepository
     * @param SubscriberRepositoryInterface $subscriberRepository
     * @param TokenRepositoryInterface $tokenRepository
     * @param ClickRepositoryInterface $clickRepository
     * @param EventRepositoryInterface $eventRepository
     */
    public function __construct(
        protected NotificationRepositoryInterface $notificationRepository,
        protected SubscriberRepositoryInterface $subscriberRepository,
        protected TokenRepositoryInterface $tokenRepository,
        protected ClickRepositoryInterface $clickRepository,
        protected EventRepositoryInterface $eventRepository,
    ) {}
    
    /**
     * Return a description of the migration.
     *
     * @return string
     */
    public function description(): string
    {
        return 'Notification repositories.';
    }
        
    /**
     * Return the actions to be processed on install.
     *
     * @return ActionsInterface
     */
    public function install(): ActionsInterface
    {
        return new Actions(
            RepositoryAction::newOrNull(
                repository: $this->notificationRepository,
                description: 'Notification resource.',
            ),
            RepositoryAction::newOrNull(
                repository: $this->subscriberRepository,
                description: 'Notification newsletter subscriber resource.',
            ),
            RepositoryAction::newOrNull(
                repository: $this->tokenRepository,
                description: 'Notification tracking token resource.',
            ),
            RepositoryAction::newOrNull(
                repository: $this->clickRepository,
                description: 'Notification tracking click resource.',
            ),
            RepositoryAction::newOrNull(
                repository: $this->eventRepository,
                description: 'Notification tracking event resource.',
            ),
        );
    }

    /**
     * Return the actions to be processed on uninstall.
     *
     * @return ActionsInterface
     */
    public function uninstall(): ActionsInterface
    {
        return new Actions(
            RepositoryDeleteAction::newOrNull(
                repository: $this->notificationRepository,
                description: 'Notification resource.',
            ),
            RepositoryDeleteAction::newOrNull(
                repository: $this->subscriberRepository,
                description: 'Notification newsletter subscriber resource.',
            ),
            RepositoryDeleteAction::newOrNull(
                repository: $this->tokenRepository,
                description: 'Notification tracking token resource.',
            ),
            RepositoryDeleteAction::newOrNull(
                repository: $this->clickRepository,
                description: 'Notification tracking click resource.',
            ),
            RepositoryDeleteAction::newOrNull(
                repository: $this->eventRepository,
                description: 'Notification tracking event resource.',
            ),
        );
    }
}