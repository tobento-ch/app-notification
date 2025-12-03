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
 
namespace Tobento\App\Notification\Block;

use Tobento\App\Block\BlockInterface;
use Tobento\App\Mail\Block\BlockInterface as MailBlockInterface;
use Tobento\App\Notification\Placeholder\ReplacerInterface;
use Tobento\App\Notification\Tracking\TrackerInterface;
use Tobento\Service\View\ViewInterface;

final class MailBlock implements MailBlockInterface
{
    /**
     * Create a new instance.
     *
     * @param BlockInterface $block
     * @param ReplacerInterface $replacer
     * @param null|TrackerInterface $tracker
     */
    public function __construct(
        private BlockInterface $block,
        private ReplacerInterface $replacer,
        private null|TrackerInterface $tracker = null,
    ) {}
    
    /**
     * Returns the html of the block. MUST be escaped.
     *
     * @param ViewInterface $view
     * @return string
     */
    public function render(ViewInterface $view): string
    {
        $html = $this->replacer->replace($this->block->render());
        
        if ($this->tracker) {
            $html = $this->tracker->injectTokens(html: $html);
        }
        
        return $html;
    }
}