<!DOCTYPE html>
<html lang="<?= $view->esc($view->get('htmlLang', 'en')) ?>" class="scroll-behavior-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $view->etrans('Send For Review') ?></title>
        <meta name="description" content="<?= $view->etrans('Send For Review') ?>">
        <?= $view->render('inc/head') ?>
        <?= $view->assets()->render() ?>
        <?php
        $view->asset('assets/crud/crud.css');
        $view->asset('assets/crud/button.js')->attr('type', 'module');
        ?>
    </head>
    
    <body<?= $view->tagAttributes('body')->add('class', 'page-asided crud')->render() ?>>

        <?= $view->render('inc/header') ?>
        <?= $view->render('inc/nav') ?>
        
        <aside class="page-aside"></aside>
        
        <main class="page-main">
            <?= $view->render('inc.messages') ?>

            <h1 class="text-xl"><?= $view->etrans('Send For Review') ?> / <?= $view->esc($entity->name()) ?></h1>
            
            <?php $form = $view->form(); ?>
            <?= $form->form(['action' => $view->routeUrl('notifications.sending', ['id' => $entity->id()])]) ?>
            
            <div class="sticky-controls buttons spaced pt-xs mb-xs">
                <?= $form->button(
                    text: $view->trans('Send'),
                    attributes: ['class' => 'button primary text-xs', 'data-button' => 'send', 'data-button-ajax' => '']
                ) ?>
                <a href="<?= $view->routeUrl('notifications.index') ?>" class="button text-xs"><?= $view->etrans('cancel') ?></a>
            </div>
            
            <section class="fields" data-ajax="refresh">
                <a class="fragment" id="address"></a>
                <h2 class="group-title"><?= $view->etrans('Address') ?></h2>

                <div class="field field-h">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Languages'),
                            for: 'locales',
                            requiredText: $view->trans('required'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->checkboxes(
                            name: 'locales',
                            items: $locales,
                            selected: [],
                            attributes: [],
                            labelAttributes: [],
                            wrapClass: 'wrap-v'
                        ) ?>
                    </div>
                </div>
                
                <?php if ($availableChannels->has('mail')) { ?>
                <div class="field field-h">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Email'),
                            for: 'email',
                            requiredText: $view->trans('required without smartphone'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'email',
                            type: 'email',
                        ) ?>
                    </div>
                </div>
                <?php } ?>
                
                <?php if ($availableChannels->has('sms')) { ?>
                <div class="field field-h">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Smartphone'),
                            for: 'smartphone',
                            requiredText: $view->trans('required without email'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'smartphone',
                            attributes: ['minlength' => '8'],
                        ) ?>
                        <p class="text-xxs mt-xs"><?= $view->etrans('Country code followed by the phone number, e.g. 41791234567') ?></p>
                    </div>
                </div>
                <?php } ?>
                
                <div class="field field-h">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Salutation'),
                            for: 'salutation',
                            optionalText: $view->trans('optional'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->radios(
                            name: 'salutation',
                            items: ['ms' => $view->trans('Mrs'), 'mr' => $view->trans('Mr')],
                            selected: '',
                            attributes: [],
                            labelAttributes: [],
                            withInput: true,
                            wrapClass: 'wrap-h'
                        ) ?>
                    </div>
                </div>
                
                <div class="field field-h">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Name'),
                            for: 'name',
                            optionalText: $view->trans('optional'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'name',
                            attributes: [],
                        ) ?>
                    </div>
                </div>
            
            </section>

            <?= $form->close() ?>
        </main>

        <?= $view->render('inc/footer') ?>
    </body>
</html>