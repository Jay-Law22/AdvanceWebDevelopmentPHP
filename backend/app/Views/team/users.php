<?php

declare(strict_types=1);

$users = is_array($users ?? null) ? $users : [];
$errors = is_array($errors ?? null) ? $errors : [];
$formData = is_array($formData ?? null) ? $formData : [];

$roleLabels = [
    'requester' => 'Requester',
    'agent' => 'Support Agent',
    'admin' => 'Administrator',
];

$roleClasses = [
    'requester' => 'text-bg-secondary',
    'agent' => 'text-bg-info',
    'admin' => 'text-bg-dark',
];
?>

<div class="page-content">

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration</div>
            <h1>Manage Users</h1>
            <p class="page-description">
                Review account roles and create support-agent accounts.
            </p>
        </div>
    </div>

    <?php if (is_string($flashSuccess ?? null) && $flashSuccess !== ''): ?>
        <div class="alert alert-success" role="status">
            <?= e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (is_string($flashError ?? null) && $flashError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= e($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">

        <!-- Administrator-only agent creation form. -->
        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Create Support Agent</h2>
                    <p>
                        New accounts receive the agent role automatically.
                    </p>
                </div>
            </div>

            <div class="p-3 border-top">

                <?php if (isset($errors['_form'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= e($errors['_form']) ?>
                    </div>
                <?php endif; ?>

                <form action="/admin/agents" method="post">

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <div class="mb-3">
                        <label for="name" class="form-label">
                            Full Name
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
                        >

                        <?php if (isset($errors['name'])): ?>
                            <div class="invalid-feedback">
                                <?= e($errors['name']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Email Address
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
                            Temporary Password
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
                            Use at least 12 characters. Share credentials
                            securely with the intended agent.
                        </p>

                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback">
                                <?= e($errors['password']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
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

                    <div class="p-3 border rounded mb-3">
                        <div class="small text-secondary mb-1">
                            Account role
                        </div>

                        <span class="badge text-bg-info">
                            Support Agent
                        </span>

                        <p class="form-hint mb-0">
                            The server sets the role to agent. This form
                            cannot create an administrator account.
                        </p>
                    </div>

                    <button type="submit" class="btn-brand">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <span>Create Agent Account</span>
                    </button>

                </form>

            </div>
        </section>

        <!-- Existing accounts and roles. -->
        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Registered Accounts</h2>
                    <p>
                        <?= count($users) ?>
                        <?= count($users) === 1 ? 'account' : 'accounts' ?>
                    </p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table app-table align-middle">

                    <thead>
                        <tr>
                            <th scope="col">Account</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($users === []): ?>
                            <tr>
                                <td colspan="3">
                                    <div class="table-empty-state">
                                        <i class="bi bi-people" aria-hidden="true"></i>
                                        <strong>No accounts found</strong>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($users as $account): ?>
                                <?php
                                $role = (string) ($account['role'] ?? '');
                                $roleLabel = $roleLabels[$role] ?? 'Unknown';
                                $roleClass = $roleClasses[$role] ?? 'text-bg-secondary';

                                $status = (string) ($account['status'] ?? 'unknown');
                                ?>

                                <tr>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <strong>
                                                <?= e($account['name']) ?>
                                            </strong>

                                            <span class="requester-name">
                                                <?= e($account['email']) ?>
                                            </span>

                                            <span class="ticket-number">
                                                Account #<?= (int) $account['id'] ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge <?= e($roleClass) ?>">
                                            <?= e($roleLabel) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= $status === 'active' ? 'status-resolved' : 'status-closed' ?>">
                                            <?= e(ucfirst($status)) ?>
                                        </span>
                                    </td>

                                    
                                    <td>
                                        <?php
                                        $accountId = (int) ($account['id'] ?? 0);
                                        $currentUserId = (int) ($currentUser['id'] ?? 0);
                                        $isCurrentUser = $accountId === $currentUserId;
                                        ?>

                                        <?php if ($status === 'active' && $isCurrentUser): ?>
                                            <span class="text-secondary small">Current account</span>

                                        <?php elseif ($status === 'active'): ?>
                                            <form
                                                action="/admin/users/status"
                                                method="post"
                                                onsubmit="return confirm('Deactivate this account? The user will no longer be able to sign in.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="_csrf_token"
                                                    value="<?= e(csrfToken()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $accountId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="inactive"
                                                >

                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    Deactivate
                                                </button>
                                            </form>

                                        <?php elseif ($status === 'inactive'): ?>
                                            <form
                                                action="/admin/users/status"
                                                method="post"
                                                onsubmit="return confirm('Reactivate this account?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="_csrf_token"
                                                    value="<?= e(csrfToken()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $accountId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="active"
                                                >

                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    Reactivate
                                                </button>
                                            </form>

                                        <?php else: ?>
                                            <span class="text-secondary small">No action available</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </section>

    </div>

</div>