<!DOCTYPE html>
<html lang="<?= $view->esc($view->get('htmlLang', 'en')) ?>" class="scroll-behavior-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $view->etrans('Preview') ?></title>
        <meta name="description" content="<?= $view->etrans('Preview') ?>">
        <?= $view->render('inc/head') ?>
        <?= $view->assets()->render() ?>
        <?php
        $view->asset('assets/crud/crud.css');
        $view->asset('assets/notification/preview.css');
        ?>
    </head>
    
    <body<?= $view->tagAttributes('body')->add('class', 'page-asided crud')->render() ?>>

        <?= $view->render('inc/header') ?>
        <?= $view->render('inc/nav') ?>
        
        <aside class="page-aside">
            <ul class="menu-v spaced menu-main">
            <?php foreach($channels as $channel) { ?>
                <li><a href="#<?= $view->esc($channel->name()) ?>"><?= $view->esc($channel->title()) ?></a></li>
            <?php } ?>
            </ul>
        </aside>
        
        <main class="page-main">
            <?= $view->render('inc.messages') ?>

            <h1 class="text-xl"><?= $view->etrans('Preview') ?></h1>
            
            <div class="sticky-controls buttons spaced pt-xs mb-s">
                <a href="<?= $view->routeUrl('notifications.index') ?>" class="button text-xs"><?= $view->etrans('Back') ?></a>
                <a href="<?= $view->routeUrl('notifications.edit', ['id' => $notification->id()]) ?>" class="button primary text-xs"><?= $view->etrans('Edit') ?></a>
                <?php foreach($languages as $language) { ?>
                    <a href="<?= $view->routeUrl('notifications.preview', ['id' => $notification->id(), 'language' => $language->key()]) ?>" class="button text-xs<?= $locale === $language->key() ? ' active' : '' ?>"><?= $view->esc($language->name()) ?></a>
                <?php } ?>
            </div>

            <?php foreach($channels as $channel) { ?>
                <section class="mb-l">
                    <a class="fragment" id="<?= $view->esc($channel->name()) ?>"></a>
                    <h2 class="group-title mb-s"><?= $view->esc($channel->title()) ?></h2>
                    <?= $view->esc($channel->renderPreview(container: $view->app()->container(), entity: $notification, locale: $locale));
                    ?>
                </section>
            <?php } ?>
        </main>

        <?= $view->render('inc/footer') ?>
    </body>
</html>