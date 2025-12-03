<?php
$view->asset('assets/css/table.css');

$table = $view->table(name: 'notifications');

$table->row([
    'date' => $view->trans('Date'),
    'message' => $view->trans('Message'),
    'actions' => $view->trans('Actions'),
])->heading();

$actions = '';

if (!empty($actionText) && !empty($actionUrl)) {
    $actions = '<a class="button primary text-xs" href="'.$view->esc($actionUrl).'">'.$view->esc($actionText).'</a>';
}

$table->row([
    'date' => $view->dateTime('now'),
    'message' => $message,
    'actions' => $actions,
])->html('actions')->attributes(['class' => 'top']);
?>
<div class="storage"><?= $table ?></div>