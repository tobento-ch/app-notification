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
 
namespace Tobento\App\Notification\Type;

use Psr\Container\ContainerInterface;
use Tobento\App\Notification\Placeholder\Placeholder;
use Tobento\App\Notification\Placeholder\Placeholders;
use Tobento\App\Notification\Placeholder\PlaceholdersInterface;
use Tobento\App\Notification\Type\AbstractCustomNotification;
use Tobento\App\User\Web\Notification\ResetPassword;
use Tobento\App\User\Web\Token;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Notifier\NotificationInterface;
use function Tobento\App\Translation\trans;

class ResetPasswordNotification extends AbstractCustomNotification
{
    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'reset.password';
    }
    
    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string
    {
        return trans('Reset Password');
    }
    
    /**
     * Returns the description.
     *
     * @return string
     */
    public function description(): string
    {
        return trans('Send customizable password reset instructions.');
    }
    
    /**
     * Returns the notification name which to replace or null if not supported.
     *
     * @return null|string
     */
    public function replacesNotification(): null|string
    {
        return ResetPassword::class;
    }
    
    /**
     * Returns true if a preview notification exists, otherwise false.
     *
     * @return bool
     */
    public function hasPreviewNotification(): bool
    {
        return true;
    }
    
    /**
     * Returns true if a preview notification can be sent, otherwise false.
     *
     * @return bool
     */
    public function canSendPreviewNotification(): bool
    {
        return false;
    }
    
    /**
     * Create a preview notification.
     *
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @return null|NotificationInterface
     */
    public function createPreviewNotification(ContainerInterface $container, NotificationEntityInterface $entity): null|NotificationInterface
    {
        return new ResetPassword(
            token: new Token(
                id: 'ID',
                type: 'password:reset',
                userId: 0,
                payload: [],
                issuedAt: new \DateTimeImmutable(),
                expiresAt: new \DateTimeImmutable()->modify('+300 seconds'),
            ),
            url: 'https://example.com/password-reset/token',
        );
    }

    /**
     * Returns the configured placeholders.
     *
     * @return PlaceholdersInterface
     */
    public function configurePlaceholders(): PlaceholdersInterface
    {
        return new Placeholders(
            new Placeholder(
                key: 'url',
                value: fn (ResetPassword $notification): string => $notification->url(),
            ),
            new Placeholder(
                key: 'expires.in.seconds',
                value: fn (ResetPassword $notification): int => $notification->token()->expiresAt()->getTimestamp() - time(),
            ),
        );
    }
}