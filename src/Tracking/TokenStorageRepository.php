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

namespace Tobento\App\Notification\Tracking;

use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\StorageRepository;

class TokenStorageRepository extends StorageRepository implements TokenRepositoryInterface
{
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Text(name: 'id')->type(index: ['name' => 'id', 'column' => 'id', 'unique' => true]),
            new Column\Json(name: 'payload'),
            new Column\Datetime(name: 'issued_at', type: 'timestamp'),
            new Column\Datetime(name: 'expires_at', type: 'timestamp'),
        ];
    }
    
    /**
     * Save the given token.
     *
     * @param TokenInterface $token
     * @return TokenInterface
     */
    public function saveToken(TokenInterface $token): TokenInterface
    {
        $this->create([
            'id' => $token->id(),
            'payload' => $token->payload(),
            'issued_at' => $token->issuedAt()->getTimestamp(),
            'expires_at' => $token->expiresAt()->getTimestamp(),
        ]);
        
        return $token;
    }
}