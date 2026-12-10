<div class="auth-card">
    <div class="auth-card-heading">
        <p class="eyebrow">WELCOME BACK</p>
        <h1>Sign in</h1>
        <p>Sign in to manage your support requests.</p>
    </div>

    <?php if (isset($errors['_form'])): ?>
        <?php
        View::partial('components/alert', [
            'type' => 'danger',
            'message' => $errors['_form'],
        ]);
        ?>
    <?php endif; ?>

    <form method="post" action="/login">
        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
            <label for="login-email" class="form-label">Email address</label>

            <input
                type="email"
                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                id="login-email"
                name="email"
                value="<?= e($old['email'] ?? '') ?>"
                autocomplete="email"
                required
            >

            <?php
            View::partial('components/field-error', [
                'error' => $errors['email'] ?? null,
            ]);
            ?>
        </div>

        <div class="mb-4">
            <label for="login-password" class="form-label">Password</label>

            <input
                type="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                id="login-password"
                name="password"
                autocomplete="current-password"
                required
            >

            <?php
            View::partial('components/field-error', [
                'error' => $errors['password'] ?? null,
            ]);
            ?>
        </div>

        <button type="submit" class="btn btn-brand w-100 auth-submit">
            Sign in
        </button>
    </form>

    <p class="auth-switch">
        Don't have an account?
        <a href="/register">Create an account</a>
    </p>
</div>