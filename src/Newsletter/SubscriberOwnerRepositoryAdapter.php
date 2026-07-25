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
 
namespace Tobento\App\Notification\Newsletter;

use JsonSerializable;
use Tobento\App\Notification\Newsletter\SubscriberOwnerRepositoryInterface;
use Tobento\Service\Repository\ReadRepositoryInterface;
use Tobento\Service\Support\Arrayable;

class SubscriberOwnerRepositoryAdapter implements SubscriberOwnerRepositoryInterface
{
    public function __construct(
        protected ReadRepositoryInterface $repository,
        protected string $userIdAttribute = 'user_id',
        protected string $userNameAttribute = 'name',
        protected array $baseWhere = [],
    ) {}

    public function findOwnerName(int|string $userId): null|string
    {
        $where = $this->baseWhere;
        $where[$this->userIdAttribute] = $userId;
        
        $owner = $this->repository->findOne($where);

        if ($owner === null) {
            return null;
        }

        if ($owner instanceof Arrayable) {
            $data = $owner->toArray();
            return $data[$this->userNameAttribute] ?? null;
        }
        
        if ($owner instanceof JsonSerializable) {
            $data = $owner->jsonSerialize();
            if (is_array($data)) {
                return $data[$this->userNameAttribute] ?? null;
            }
        }

        return null;
    }
}