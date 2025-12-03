<?php
use Tobento\Service\Tag\Attributes;

$view->asset('assets/notification/placeholders.js')->attr('type', 'module');

$placeholders = $placeholders->sort();
?>
<div class="field field-crud" data-field="<?= $view->esc($field->name()) ?>">
    <div class="field-label">
        <?php if ($field->label()) { ?>
            <h3 class="text-left text-body mb-xs"><?= $view->esc($field->label()) ?></h3>
        <?php } ?>
        <p class="text-left text-xs"><?= $view->etrans('While typing the characters "{{" by the input fields supporting placeholders, a modal will be opened with the following list of placeholders to choose from.') ?></p>
    </div>
    <div class="field-body text-body">
        <?php foreach ($placeholders as $placeholder) { ?>
            <div class="mb-s">
                <div class="text-700">{{ <?= $placeholder->key() ?> }}</div>
                <?php if ($placeholder->description()) { ?>
                    <div class="text-xxs mt-xxs"><?= $placeholder->description() ?></div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>
<div class="modal modal-block top right" data-modal='{"id": "placeholders"}'>
    <div class="modal-content modal-m">
        <div class="modal-head">
            <input name="placeholders_search" type="search" class="small fit" placeholder="<?= $view->etrans('Search for placeholders') ?>">
        </div>
        <div class="modal-body">
            <?php foreach ($placeholders as $placeholder) { ?>
                <?php
                $placeholderAttributes = new Attributes([
                    'class' => 'mb-s',
                    'data-placeholder-action' => 'add',
                    'data-placeholder-key' => '{{ '.$placeholder->key().' }}',
                ]);
                ?>
                <div<?= $placeholderAttributes ?>>
                    <div class="link text-s">{{ <span data-placeholder-search=""><?= $view->esc($placeholder->key()) ?></span> }}</div>
                    <?php if ($placeholder->description()) { ?>
                        <div class="text-xxs"><?= $view->esc($placeholder->description()) ?></div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <div class="modal-foot">
            <div class="buttons spaced">
                <span class="link modal-close"><?= $view->etrans('cancel') ?></span>
            </div>
        </div>
    </div>
</div>