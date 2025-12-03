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
 
namespace Tobento\App\Notification\Channel;

use Generator;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Stringable;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Action\ActionsInterface;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;
use Tobento\App\Http\Exception\HttpException;
use Tobento\App\Notification\NotificationEntityInterface;

interface ChannelInterface
{
    /**
     * Returns the name.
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
     * Returns the created preview content.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param string $locale
     * @return string|Stringable
     */
    public function renderPreview(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        string $locale = 'en'
    ): string|Stringable;
    
    /**
     * Create a HTTP response that represents a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param string $locale
     * @return ResponseInterface
     * @throws HttpException
     */
    public function toPreviewResponse(
        ContainerInterface $container,
        NotificationEntityInterface $entity,
        string $locale = 'en'
    ): ResponseInterface;
    
    /**
     * Configure fields.
     *
     * @param ActionInterface $action
     * @return Generator<FieldInterface>
     */
    public function configureFields(ActionInterface $action): Generator;
    
    /**
     * Configure actions.
     *
     * @param ActionsInterface $actions
     * @return void
     */
    public function configureActions(ActionsInterface $actions): void;
}