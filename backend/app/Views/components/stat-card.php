<article class="card stat-card h-100">
    <div class="card-body">
        <div class="stat-card-top">
            <span class="stat-label"><?= e($label) ?></span>

            <span class="stat-icon" aria-hidden="true">
                <i class="bi <?= e($icon) ?>"></i>
            </span>
        </div>

        <div class="stat-value"><?= e($value) ?></div>

        <p class="stat-description mb-0">
            <?= e($description) ?>
        </p>
    </div>
</article>