<div class="auth-card">
    <div class="auth-card-heading">
        <p class="eyebrow">GET STARTED</p>
        <h1>Create account</h1>
        <p>Register to submit and track support requests.</p>
    </div>

    <?php if (isset($errors['_form'])): ?>
        <?php
        View::partial('components/alert', [
            'type' => 'danger',
            'message' => $errors['_form'],
        ]);
        ?>
    <?php endif; ?>

    <form method="post" action="/register">
        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
            <label for="register-name" class="form-label">Full name</label>

            <input
                type="text"
                class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                id="register-name"
                name="name"
                maxlength="120"
                value="<?= e($old['name'] ?? '') ?>"
                autocomplete="name"
                required
            >

            <?php
            View::partial('components/field-error', [
                'error' => $errors['name'] ?? null,
            ]);
            ?>
        </div>

        <div class="mb-3">
            <label for="register-email" class="form-label">Email address</label>

            <input
                type="email"
                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                id="register-email"
                name="email"
                maxlength="254"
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

        <div class="mb-3">
            <label for="register-password" class="form-label">Password</label>

            <input
                type="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                id="register-password"
                name="password"
                minlength="12"
                autocomplete="new-password"
                required
            >

            <p class="form-hint">Use at least 12 characters.</p>

            <?php
            View::partial('components/field-error', [
                'error' => $errors['password'] ?? null,
            ]);
            ?>
        </div>

        <div class="mb-4">
            <label for="register-confirm" class="form-label">Confirm password</label>

            <input
                type="password"
                class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>"
                id="register-confirm"
                name="password_confirmation"
                minlength="12"
                autocomplete="new-password"
                required
            >

            <?php
            View::partial('components/field-error', [
                'error' => $errors['password_confirmation'] ?? null,
            ]);
            ?>
        </div>

        <button type="submit" class="btn btn-brand w-100 auth-submit">
            Create account
        </button>
    </form>

    <p class="auth-switch">
        Already registered?
        <a href="/login">Sign in</a>
    </p>

    <p class="auth-security-note">
        Public registration creates requester accounts only.
    </p>
</div>