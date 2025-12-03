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
 
namespace Tobento\App\Notification\Placeholder;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Tobento\App\Logging\LoggerTrait;
use Tobento\App\Notification\NotificationEntityInterface;
use Tobento\Service\Autowire\Autowire;
use Tobento\Service\Autowire\AutowireException;
use Tobento\Service\Notifier\NotificationInterface;
use Tobento\Service\Notifier\AddressRecipient;
use Tobento\Service\Notifier\RecipientInterface;
use Tobento\Service\Notifier\UserRecipient;
use Tobento\Service\User\Address;
use Tobento\Service\User\AddressAwareInterface;
use Tobento\Service\User\UserAwareInterface;

class Replacer implements ReplacerInterface
{
    use LoggerTrait;
    
    /**
     * @var Autowire
     */
    protected Autowire $autowire;
    
    /**
     * @var array<string, string>
     */
    protected array $values = [];
    
    /**
     * Create a new Replacer instance.
     *
     * @param PlaceholdersInterface $placeholders
     * @param ContainerInterface $container
     * @param NotificationEntityInterface $entity
     * @param RecipientInterface $recipient
     * @param null|NotificationInterface $notification
     * @param null|LoggerInterface $logger
     */
    public function __construct(
        protected PlaceholdersInterface $placeholders,
        ContainerInterface $container,
        protected NotificationEntityInterface $entity,
        protected RecipientInterface $recipient,
        protected null|NotificationInterface $notification = null,
        null|LoggerInterface $logger = null,
    ) {
        $this->autowire = new Autowire($container);
        $this->logger = $logger;
        $this->values = $this->resolveValues();
    }
    
    /**
     * Returns the replaced content.
     *
     * @param string $content
     * @return string
     */
    public function replace(string $content): string
    {
        return strtr($content, $this->values);
    }
    
    /**
     * Returns the value.
     *
     * @return array
     */
    protected function resolveValues(): array
    {
        $address = match (true) {
            $this->recipient instanceof UserRecipient => $this->recipient->user()->toAddress(),
            $this->recipient instanceof AddressRecipient => $this->recipient->address(),
            $this->recipient instanceof AddressAwareInterface => $this->recipient->toAddress(),
            $this->recipient instanceof UserAwareInterface => $this->recipient->toUser()->toAddress(),
            default => new Address(key: 'primary'),
        };
        
        $values = [];
        
        foreach($this->placeholders->active(container: $this->autowire->container()) as $placeholder) {
            
            if (is_string($placeholder->value())) {
                $value = $placeholder->value();
            } else {
                try {
                    $value = $this->autowire->call($placeholder->value(), [
                        'entity' => $this->entity,
                        'recipient' => $this->recipient,
                        'address' => $address,
                        'notification' => $this->notification,
                    ]);
                } catch (AutowireException $e) {
                    $value = '';
                    
                    $this->getLogger()->warning(
                        message: 'Replacing placeholder failed',
                        context: ['placeholder' => $placeholder->key(), 'exception' => $e],
                    );
                }
            }
            
            if ($value === '') {
                $value = $placeholder->fallbackValue();
                
                $this->getLogger()->info(
                    message: 'Placeholder fallback value used for replacement',
                    context: ['placeholder' => $placeholder->key()],
                );
            }
            
            $values['{{ '.$placeholder->key().' }}'] = $value;
            $values['{{'.$placeholder->key().'}}'] = $value;
        }
        
        return $values;
    }
}