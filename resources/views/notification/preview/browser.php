<?php
$actions = '';

if (!empty($actionText) && !empty($actionUrl)) {
    $actions = '<a class="button primary text-xs" href="'.$view->esc($actionUrl).'">'.$view->esc($actionText).'</a>';
}

// Map status to CSS classes
$statusClass = match ($status) {
    'success' => 'browser-notification-success',
    'warning' => 'browser-notification-warning',
    'error' => 'browser-notification-error',
    'info' => 'browser-notification-info',
    default => 'browser-notification-neutral', // for "none"
};

// Close button
$closeBtn = ($showClose === '1')
    ? '<span class="browser-notification-close">&times;</span>'
    : '';
?>
<div class="browser">
    <div class="browser-head">
        <div class="browser-controls">
            <span class="browser-dot browser-dot-red"></span>
            <span class="browser-dot browser-dot-yellow"></span>
            <span class="browser-dot browser-dot-green"></span>
        </div>
        <div class="browser-urlbar">
            <span class="browser-url">example.com/</span>
        </div>
    </div>
    <div class="browser-body">
        <div class="browser-notification <?= $statusClass ?>">
            <?= $closeBtn ?>
            
            <?php if (!empty($title)): ?>
                <h3 class="title mb-xxs"><?= $view->esc($title) ?></h3>
            <?php endif; ?>

            <p class="text-body mb-xs"><?= $view->esc($message) ?></p>

            <?php if (!empty($actions)): ?>
                <div class="browser-actions"><?= $actions ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>