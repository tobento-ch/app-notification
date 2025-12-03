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
 
namespace Tobento\App\Notification\Console;

use Psr\Clock\ClockInterface;
use Tobento\App\Notification\Tracking\TokenRepositoryInterface;
use Tobento\Service\Console\AbstractCommand;
use Tobento\Service\Console\InteractorInterface;

class PurgeTrackingTokensCommand extends AbstractCommand
{
    /**
     * The signature of the console command.
     */
    public const SIGNATURE = '
        notifications:purge-tracking-tokens | Deletes expired tracking tokens.
        {--days=30 : The number of days to retain tracking tokens after expiring.}
    ';

    /**
     * Handle the command.
     *
     * @param InteractorInterface $io
     * @param TokenRepositoryInterface $tokenRepository
     * @param ClockInterface $clock
     * @return int The exit status code: 
     *     0 SUCCESS
     *     1 FAILURE If some error happened during the execution
     *     2 INVALID To indicate incorrect command usage e.g. invalid options
     */
    public function handle(
        InteractorInterface $io,
        TokenRepositoryInterface $tokenRepository,
        ClockInterface $clock,
    ): int {
        $deleted = $tokenRepository->delete(where: [
            'expires_at' => ['<' => $clock->now()->modify(sprintf('-%s days', $io->option(name: 'days')))->getTimestamp()],
        ]);

        $io->success(sprintf(
            '%s tracking tokens that were expired longer than %s days ago have been deleted successfully.',
            is_array($deleted) ? count($deleted) : iterator_count($deleted),
            $io->option(name: 'days'),
        ));

        return static::SUCCESS;
    }
}