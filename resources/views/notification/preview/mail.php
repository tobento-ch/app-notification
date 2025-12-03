<div class="outlook">
    <div class="outlook-head">
        <h3 class="title text-m"><?= $view->esc($subject) ?></h3>
        <ul class="unstyled text-xs">
            <li><?= $view->etrans('From') ?>: <?= $view->esc($from) ?></li>
            <li><?= $view->etrans('To') ?>: <?= $view->esc($to) ?></li>
        </ul>
    </div>
    <div class="outlook-body">
        <div class="outlook-attachments">
        <?php foreach($attachments as $file) { ?>
            <?php
            $storage = $file['storage'] ?? 'uploads';
            $src = $file['src'][$locale] ?? '';
            ?>
            <?php if (!empty($src)) { ?>
            <div class="outlook-attachment">
                <?= $view->esc($view->fileStorage(storage: $storage)->file(path: $src)->name()); ?>
            </div>
            <?php } ?>
        <?php } ?>
        </div>
        <iframe
            id="preview-<?= $view->esc($channelName) ?>"
            title="Mail"
            width="580"
            height="300"
            src="<?= $view->routeUrl('notifications.preview.channel', [
                'id' => $notification->id(),
                'channel' => $channelName,
                'language' => $locale,
            ]) ?>"
        >
        </iframe>
    </div>
</div>