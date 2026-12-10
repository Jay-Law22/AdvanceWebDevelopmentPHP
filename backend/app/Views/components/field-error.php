<?php if (!empty($error)): ?>
    <div
        id="<?= e($id ?? 'field-error') ?>"
        class="invalid-feedback d-block"
    >
        <?= e($error) ?>
    </div>
<?php endif; ?>