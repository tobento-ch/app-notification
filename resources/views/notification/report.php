<!DOCTYPE html>
<html lang="<?= $view->esc($view->get('htmlLang', 'en')) ?>" class="scroll-behavior-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $view->etrans('Report') ?></title>
        <meta name="description" content="<?= $view->etrans('Report') ?>">
        <?= $view->render('inc/head') ?>
        <?= $view->assets()->render() ?>
        <?php
        $view->asset('assets/crud/crud.css');
        $view->asset('assets/notification/preview.css');
        ?>
    </head>
    
    <body<?= $view->tagAttributes('body')->add('class', 'page crud')->render() ?>>

        <?= $view->render('inc/header') ?>
        <?= $view->render('inc/nav') ?>
        
        <main class="page-main">
            <?= $view->render('inc.messages') ?>

            <h1 class="text-xl"><?= $view->etrans('Report') ?> / <?= $view->esc($notification->get('name')) ?></h1>
            
            <div class="sticky-controls buttons spaced pt-xs mb-s">
                <a href="<?= $view->routeUrl('notifications.index') ?>" class="button text-xs"><?= $view->etrans('Back') ?></a>
            </div>

            <div class="cards cards-large">
                <?php
                foreach($cards as $card) {
                    echo $card->render();
                }
                ?>
            </div>
        </main>

        <?= $view->render('inc/footer') ?>
    </body>
</html>