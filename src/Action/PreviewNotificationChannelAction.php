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
 
namespace Tobento\App\Notification\Action;

use Psr\Http\Message\ResponseInterface;
use Tobento\App\AppInterface;
use Tobento\App\Http\Exception\NotFoundException;
use Tobento\App\Notification\Channel\ChannelsInterface;
use Tobento\App\Notification\NotificationRepositoryInterface;
use Tobento\App\Notification\NotificationTypesInterface;
use Tobento\Service\Language\LanguagesInterface;
use Tobento\Service\Requester\RequesterInterface;

class PreviewNotificationChannelAction
{
    /**
     * Create a new instance.
     *
     * @param LanguagesInterface $languages
     */
    public function __construct(
        protected LanguagesInterface $languages,
    ) {}
    
    /**
     * Displays the notification preview page for the specific channel.
     *
     * @param int|string $id
     * @param string $channel
     * @param AppInterface $app
     * @param NotificationRepositoryInterface $notificationRepository
     * @param NotificationTypesInterface $types
     * @param RequesterInterface $requester
     * @return ResponseInterface
     */
    public function __invoke(
        int|string $id,
        string $channel,
        AppInterface $app,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTypesInterface $types,
        RequesterInterface $requester,
    ): ResponseInterface {
        if (is_null($entity = $notificationRepository->findById($id))) {
            throw new NotFoundException();
        }
        
        if (! $types->has($entity->type())) {
            throw new NotFoundException();
        }
        
        $type = $types->get($entity->type());
        $channels = $type->channels();
        
        if (!$type->hasPreviewNotification()) {
            throw new NotFoundException();
        }
        
        if (! $channels->has($channel)) {
            throw new NotFoundException();
        }
        
        $language = $requester->input()->get('language', '');
        
        if ($this->languages->has($language)) {
            $locale = $this->languages->get($language)->key();
        } else {
            $locale = $this->languages->default()->key();
        }
        
        return $channels->get($channel)->toPreviewResponse(container: $app->container(), entity: $entity, locale: $locale);
    }
}