<!DOCTYPE html>
<html lang="<?= $view->esc($view->get('htmlLang', 'en')) ?>">
	
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $view->etrans('Subscribe to Our Newsletter') ?></title>
        <meta name="description" content="<?= $view->etrans('Subscribe to Our Newsletter') ?>">
        
        <?= $view->render('inc/head') ?>
        <?= $view->assets()->render() ?>
    </head>
    
    <body<?= $view->tagAttributes('body')->add('class', 'page')->render() ?>>

        <?= $view->render('inc/header') ?>
        <?= $view->render('inc/nav') ?>

        <main class="page-main">

            <?= $view->render('inc.breadcrumb') ?>
            <?= $view->render('inc.messages') ?>

            <h1 class="title text-xl"><?= $view->etrans('Subscribe to Our Newsletter') ?></h1>
            
            <div class="form-fields p-m mt-s">
                <?php $form = $view->form(); ?>
                <?= $form->form(['action' => $view->routeUrl('newsletter.subscribe.store')]) ?>
                <?= $view->spamDetector('newsletter.subscribe')->render($view) ?>
                
                <?php if (in_array('email', $supportedChannels)) { ?>
                <div class="field">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('E-Mail'),
                            for: 'email',
                            requiredText: $view->trans(in_array('smartphone', $supportedChannels) ? 'required without smartphone' : 'required'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'email',
                            type: 'email',
                            attributes: ['autocomplete' => 'email'],
                        ) ?>
                    </div>
                </div>
                <?php } ?>
                
                <?php if (in_array('smartphone', $supportedChannels)) { ?>
                <div class="field">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Smartphone'),
                            for: 'smartphone',
                            requiredText: $view->trans(in_array('email', $supportedChannels) ? 'required without e-mail' : 'required'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'smartphone',
                            attributes: ['minlength' => '8', 'autocomplete' => 'tel'],
                        ) ?>
                    </div>
                </div>
                <?php } ?>
                
                <h2 class="title text-m mt-l mb-s"><?= $view->etrans('Personalize your newsletter experience') ?></h2>
                
                <div class="field">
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
                
                <div class="field">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Firstname'),
                            for: 'firstname',
                            optionalText: $view->trans('optional'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'firstname',
                            attributes: ['autocomplete' => 'given-name'],
                        ) ?>
                    </div>
                </div>
                
                <div class="field">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Lastname'),
                            for: 'lastname',
                            optionalText: $view->trans('optional'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->input(
                            name: 'lastname',
                            attributes: ['autocomplete' => 'family-name'],
                        ) ?>
                    </div>
                </div>
                
                <?php if ($topics->count() > 0) { ?>
                <div class="field">
                    <div class="field-label">
                        <?= $form->label(
                            text: $view->trans('Topics'),
                            for: 'topics',
                            optionalText: $view->trans('optional'),
                        ) ?>
                    </div>
                    <div class="field-body">
                        <?= $form->checkboxes(
                            name: 'topics',
                            items: $topics->all(),
                            selected: $topics->names(),
                            attributes: [],
                            labelAttributes: [],
                            withInput: true,
                            wrapClass: 'wrap-v'
                        ) ?>
                    </div>
                </div>
                <?php } ?>

                <div class="buttons spaced">
                    <?= $form->button(text: $view->trans('Subscribe'), attributes: ['class' => 'button primary text-xs']) ?>
                </div>

                <?= $form->close() ?>
            </div>
        </main>

        <?= $view->render('inc/footer') ?>
    </body>
</html>