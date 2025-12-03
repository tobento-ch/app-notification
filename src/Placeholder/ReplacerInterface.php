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

interface ReplacerInterface
{
    /**
     * Returns the replaced content.
     *
     * @param string $content
     * @return string
     */
    public function replace(string $content): string;
}