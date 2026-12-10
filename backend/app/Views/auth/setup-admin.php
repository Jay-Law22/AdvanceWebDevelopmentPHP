<?php

declare(strict_types=1);

$formData = is_array($formData ?? null) ? $formData : [];
$errors = is_array($errors ?? null) ? $errors : [];
?>

<div class="auth-container">

    <section class="auth-card">

        <div class="auth-card-heading">
            <span class="auth-brand">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
            </span>

            <p class="eyebrow mt-3">Initial Configuration</p>

            <h1>Create Your Administrator</h1>

            <p class="page-description">
                Set up the first administrator account to securely
                configure HelpDesk Lite.
            </p>
        </div>

        <div class="alert alert-info" role="note">
            <strong>One-time setup.</strong>
            The application requires an administrator before anyone can
            access registration, login, or the ticketing workspace.
            This page becomes unavailable after the first administrator
            is created.
        </div>

        <?php if (isset($errors['_form'])): ?>
            <div class="alert alert-danger" role="alert">
                <?= e($errors['_form']) ?>
            </div>
        <?php endif; ?>

        <form action="/setup/admin" method="post">

            <input
                type="hidden"
                name="_csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <div class="mb-3">
                <label for="name" class="form-label">
                    Administrator Name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['name'] ?? '') ?>"
                    maxlength="120"
                    autocomplete="name"
                    required
                    autofocus
                >

                <?php if (isset($errors['name'])): ?>
                    <div class="invalid-feedback">
                        <?= e($errors['name']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">
                    Administrator Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['email'] ?? '') ?>"
                    maxlength="254"
                    autocomplete="email"
                    required
                >

                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback">
                        <?= e($errors['email']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                    minlength="12"
                    autocomplete="new-password"
                    required
                >

                <p class="form-hint">
                    Use a strong password containing at least 12 characters.
                </p>

                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback">
                        <?= e($errors['password']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>"
                    minlength="12"
                    autocomplete="new-password"
                    required
                >

                <?php if (isset($errors['password_confirmation'])): ?>
                    <div class="invalid-feedback">
                        <?= e($errors['password_confirmation']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-brand auth-submit w-100">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <span>Create Administrator</span>
            </button>

        </form>

    </section>

</div>