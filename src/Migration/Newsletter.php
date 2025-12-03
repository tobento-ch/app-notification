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

use Tobento\Service\Dir\DirsInterface;
use Tobento\Service\Migration\Action\DirCopy;
use Tobento\Service\Migration\Action\DirDelete;
use Tobento\Service\Migration\Action\FilesCopy;
use Tobento\Service\Migration\Action\FilesDelete;
use Tobento\Service\Migration\Actions;
use Tobento\Service\Migration\ActionsInterface;
use Tobento\Service\Migration\MigrationInterface;

class Newsletter implements MigrationInterface
{
    protected array $transFiles;
    
    /**
     * Create a new instance.
     *
     * @param DirsInterface $dirs
     */
    public function __construct(
        protected DirsInterface $dirs,
    ) {
        $resources = realpath(__DIR__.'/../../').'/resources/';
        
        $this->transFiles = [
            $this->dirs->get('trans').'en/' => [
                $resources.'trans/en/en-notification-newsletter.json',
            ],
            $this->dirs->get('trans').'de/' => [
                $resources.'trans/de/de-notification-newsletter.json',
            ],
        ];
    }
    
    /**
     * Return a description of the migration.
     *
     * @return string
     */
    public function description(): string
    {
        return 'Newsletter view and translation files.';
    }
        
    /**
     * Return the actions to be processed on install.
     *
     * @return ActionsInterface
     */
    public function install(): ActionsInterface
    {
        $resources = realpath(__DIR__.'/../../').'/resources/';
        
        return new Actions(
            new FilesCopy(
                files: $this->transFiles,
                type: 'trans',
                description: 'Newsletter translation files.',
            ),
            new DirCopy(
                dir: $resources.'views/newsletter/',
                destDir: $this->dirs->get('views').'newsletter/',
                name: 'Newsletter views',
                type: 'views',
                description: 'Newsletter view files.',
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
            new FilesDelete(
                files: $this->transFiles,
                type: 'trans',
                description: 'Newsletter translation files.',
            ),
            new DirDelete(
                dir: $this->dirs->get('views').'newsletter/',
                name: 'View files',
                type: 'views',
                description: 'Newsletter view files.',
            ),
        );
    }
}