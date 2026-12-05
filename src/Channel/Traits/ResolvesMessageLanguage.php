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

namespace Tobento\App\Notification\Channel\Traits;

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\App\Notification\NotificationTypeInterface;
use Tobento\Service\Language\LanguageInterface;
use Tobento\Service\Notifier\RecipientInterface;

/**
 * Resolves the language the message is sent in to a recipient.
 */
trait ResolvesMessageLanguage
{
    /**
     * Returns the language the message is sent in to the recipient:
     * the recipient's language, its fallback or the default language
     * of the languages the notification is written in.
     *
     * @param RecipientInterface $recipient
     * @param NotificationTypeInterface $type
     * @param NotificationEntityInterface $entity
     * @param ContainerInterface $container
     * @return LanguageInterface
     */
    protected function messageLanguage(
        RecipientInterface $recipient,
        NotificationTypeInterface $type,
        NotificationEntityInterface $entity,
        ContainerInterface $container,
    ): LanguageInterface {
        $languages = $type->languages(container: $container, entity: $entity);
        
        return $languages->get($recipient->getLocale()) ?? $languages->default();
    }
}