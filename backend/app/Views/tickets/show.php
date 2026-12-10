<?php

declare(strict_types=1);

$ticket = is_array($ticket ?? null) ? $ticket : null;
$comments = is_array($comments ?? null) ? $comments : [];
$attachments = is_array($attachments ?? null) ? $attachments : [];
$assignableUsers = is_array($assignableUsers ?? null)
    ? $assignableUsers
    : [];
$errors = is_array($errors ?? null) ? $errors : [];
$formData = is_array($formData ?? null) ? $formData : [];

$statuses = ['Open', 'In Progress', 'Resolved', 'Closed'];
$priorities = ['Low', 'Medium', 'High', 'Urgent'];

$statusClasses = [
    'Open' => 'status-open',
    'In Progress' => 'status-progress',
    'Resolved' => 'status-resolved',
    'Closed' => 'status-closed',
];

$priorityClasses = [
    'Low' => 'priority-low',
    'Medium' => 'priority-medium',
    'High' => 'priority-high',
    'Urgent' => 'priority-urgent',
];
?>

<div class="page-content">

    <?php if ($ticket === null): ?>

        <div class="page-heading">
            <div>
                <div class="eyebrow">Support Workspace</div>
                <h1>Ticket Not Found</h1>
                <p class="page-description">
                    This ticket does not exist or is not available to your account.
                </p>
            </div>
        </div>

        <section class="panel p-4">
            <p><?= e($flashError ?? 'The ticket could not be displayed.') ?></p>

            <a href="/tickets" class="btn-brand">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Return to Tickets</span>
            </a>
        </section>

    <?php else: ?>

        <?php
        $ticketNumber = (string) $ticket['ticket_number'];
        $status = (string) $ticket['status'];
        $priority = (string) $ticket['priority'];

        $statusClass = $statusClasses[$status] ?? 'status-default';
        $priorityClass = $priorityClasses[$priority] ?? 'priority-medium';

        $selectedStatus = $formData['status'] ?? $status;
        $selectedPriority = $formData['priority'] ?? $priority;
        ?>

        <div class="page-heading">
            <div>
                <div class="eyebrow">Support Workspace / Ticket Details</div>
                <h1><?= e($ticket['subject']) ?></h1>

                <p class="page-description">
                    <?= e($ticketNumber) ?>
                    &middot;
                    Submitted by <?= e($ticket['requester']) ?>
                </p>
            </div>

            <a href="/tickets" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                All Tickets
            </a>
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

            <div class="d-flex flex-column gap-3">

                <!-- Ticket description -->
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Issue Description</h2>
                            <p>Details supplied by the requester.</p>
                        </div>

                        <span class="status-badge <?= e($statusClass) ?>">
                            <?= e($status) ?>
                        </span>
                    </div>

                    <div class="p-3 border-top">
                        <div class="ticket-form-fields">
                            <div class="form-field">
                                <span class="form-label d-block">Category</span>
                                <p class="mb-0"><?= e($ticket['category']) ?></p>
                            </div>

                            <div class="form-field">
                                <span class="form-label d-block">Priority</span>
                                <p class="mb-0">
                                    <span class="priority-badge <?= e($priorityClass) ?>">
                                        <?= e($priority) ?>
                                    </span>
                                </p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h3 class="form-section-title">Description</h3>

                        <p class="mb-0" style="white-space: pre-wrap; overflow-wrap: anywhere;"><?= e($ticket['description']) ?></p>
                    </div>
                </section>

                
<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Attachments</h2>
            <p>Files submitted with this support ticket.</p>
        </div>

        <span class="badge text-bg-secondary">
            <?= count($attachments) ?>
        </span>
    </div>

    <div class="p-3 border-top">
        <?php if ($attachments === []): ?>
            <div class="table-empty-state">
                <i class="bi bi-paperclip" aria-hidden="true"></i>
                <strong>No attachments</strong>
                <span>No files were attached to this ticket.</span>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($attachments as $attachment): ?>
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between gap-3"
                    >
                        <div class="d-flex align-items-center gap-3">
                            <i
                                class="bi bi-file-earmark fs-4"
                                aria-hidden="true"
                            ></i>

                            <div>
                                <a
                                    href="/tickets/attachments/<?= (int) $attachment['id'] ?>/download"
                                    class="fw-semibold"
                                >
                                    <?= e($attachment['original_name']) ?>
                                </a>

                                <p class="text-secondary small mb-0">
                                    <?= e(strtoupper($attachment['mime_type'])) ?>
                                    &middot;
                                    <?= e(number_format(
                                        (int) $attachment['file_size'] / 1024,
                                        1
                                    )) ?>
                                    KB
                                    &middot;
                                    <?= e(formatDateTime(
                                        $attachment['created_at'] ?? null
                                    )) ?>
                                </p>
                            </div>
                        </div>

                        <a
                            href="/tickets/attachments/<?= (int) $attachment['id'] ?>/download"
                            class="btn btn-sm btn-outline-secondary"
                        >
                            <i class="bi bi-download" aria-hidden="true"></i>
                            Download
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>


                <!-- Support-only ticket updates -->
                <?php if ($canManageTickets): ?>

                    <section class="panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Manage Ticket</h2>
                                <p>Update the status and priority.</p>
                            </div>
                        </div>

                        <div class="p-3 border-top">

                            <?php if (isset($errors['_form'])): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= e($errors['_form']) ?>
                                </div>
                            <?php endif; ?>

                            <form
                                action="/tickets/<?= e($ticketNumber) ?>/update"
                                method="post"
                            >
                                <input
                                    type="hidden"
                                    name="_csrf_token"
                                    value="<?= e(csrfToken()) ?>"
                                >

                                <div class="ticket-form-fields">

                                    <div class="form-field">
                                        <label for="status" class="form-label">
                                            Status
                                        </label>

                                        <select
                                            id="status"
                                            name="status"
                                            class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>"
                                            required
                                        >
                                            <?php foreach ($statuses as $option): ?>
                                                <option
                                                    value="<?= e($option) ?>"
                                                    <?= $selectedStatus === $option ? 'selected' : '' ?>
                                                >
                                                    <?= e($option) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <?php if (isset($errors['status'])): ?>
                                            <div class="invalid-feedback">
                                                <?= e($errors['status']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-field">
                                        <label for="priority" class="form-label">
                                            Priority
                                        </label>

                                        <select
                                            id="priority"
                                            name="priority"
                                            class="form-select <?= isset($errors['priority']) ? 'is-invalid' : '' ?>"
                                            required
                                        >
                                            <?php foreach ($priorities as $option): ?>
                                                <option
                                                    value="<?= e($option) ?>"
                                                    <?= $selectedPriority === $option ? 'selected' : '' ?>
                                                >
                                                    <?= e($option) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <?php if (isset($errors['priority'])): ?>
                                            <div class="invalid-feedback">
                                                <?= e($errors['priority']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="submit" class="btn-brand">
                                        <i class="bi bi-check2" aria-hidden="true"></i>
                                        <span>Save Changes</span>
                                    </button>
                                </div>
                            </form>

                        </div>
                    </section>

                    <!-- Support-only assignment -->
                    <section class="panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Assignment</h2>
                                <p>Choose an active support user.</p>
                            </div>
                        </div>

                        <div class="p-3 border-top">
                            <form
                                action="/tickets/<?= e($ticketNumber) ?>/assign"
                                method="post"
                            >
                                <input
                                    type="hidden"
                                    name="_csrf_token"
                                    value="<?= e(csrfToken()) ?>"
                                >

                                <label for="assigned_to" class="form-label">
                                    Assign To
                                </label>

                                <select
                                    id="assigned_to"
                                    name="assigned_to"
                                    class="form-select"
                                >
                                    <option value="">Unassigned</option>

                                    <?php foreach ($assignableUsers as $assignableUser): ?>
                                        <option
                                            value="<?= (int) $assignableUser['id'] ?>"
                                            <?= (int) ($ticket['assigned_to'] ?? 0) === (int) $assignableUser['id'] ? 'selected' : '' ?>
                                        >
                                            <?= e($assignableUser['name']) ?>
                                            (<?= e($assignableUser['role']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <?php if ($assignableUsers === []): ?>
                                    <p class="form-hint">
                                        No active agents or administrators are available.
                                        Create or activate a support account to enable assignment.
                                    </p>
                                <?php endif; ?>

                                <div class="d-flex justify-content-end mt-3">
                                    <button type="submit" class="btn-brand">
                                        <i class="bi bi-person-check" aria-hidden="true"></i>
                                        <span>Save Assignment</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                <?php endif; ?>

                <!-- Ticket conversation and internal notes -->
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Comments &amp; Updates</h2>
                            <p>Conversation associated with this ticket.</p>
                        </div>
                    </div>

                    <div class="p-3 border-top">

                        <?php if ($comments === []): ?>
                            <div class="table-empty-state">
                                <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                                <strong>No comments yet</strong>
                                <span>Start the conversation by adding a comment below.</span>
                            </div>
                        <?php else: ?>

                            <div class="d-flex flex-column gap-3">

                                <?php foreach ($comments as $comment): ?>
                                    <?php $isInternal = !empty($comment['is_internal']); ?>

                                    <article
                                        class="p-3 rounded border"
                                        style="background: var(--surface); border-color: var(--border) !important;"
                                    >
                                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">

                                            <div>
                                                <strong><?= e($comment['author']) ?></strong>

                                                <span class="text-secondary small ms-2">
                                                    <?= e($comment['author_role']) ?>
                                                </span>
                                            </div>

                                            <span class="text-secondary small">
                                                <?= e($comment['created_at']) ?>
                                            </span>
                                        </div>

                                        <?php if ($isInternal): ?>
                                            <div class="mb-2">
                                                <span class="badge text-bg-warning">
                                                    Internal note
                                                </span>
                                            </div>
                                        <?php endif; ?>

                                        <p class="mb-0" style="white-space: pre-wrap; overflow-wrap: anywhere;"><?= e($comment['body']) ?></p>
                                    </article>
                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="p-3 border-top">

                        <h3 class="form-section-title">Add Comment</h3>

                        <?php if (isset($errors['comment'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= e($errors['comment']) ?>
                            </div>
                        <?php endif; ?>

                        <form
                            action="/tickets/<?= e($ticketNumber) ?>/comments"
                            method="post"
                        >
                            <input
                                type="hidden"
                                name="_csrf_token"
                                value="<?= e(csrfToken()) ?>"
                            >

                            <label for="body" class="form-label">
                                Your message
                            </label>

                            <textarea
                                id="body"
                                name="body"
                                class="form-control"
                                rows="4"
                                maxlength="5000"
                                required
                                placeholder="Write an update or response..."
                            ></textarea>

                            <?php if ($canManageTickets): ?>
                                <div class="form-check mt-3">
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        id="is_internal"
                                        name="is_internal"
                                        value="1"
                                    >

                                    <label class="form-check-label" for="is_internal">
                                        Internal note — visible only to support staff
                                    </label>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-end mt-3">
                                <button type="submit" class="btn-brand">
                                    <i class="bi bi-send" aria-hidden="true"></i>
                                    <span>Submit Comment</span>
                                </button>
                            </div>
                        </form>

                    </div>
                </section>

            </div>

            <!-- Ticket metadata -->
            <aside class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>Ticket Information</h2>
                        <p>Reference and requester details.</p>
                    </div>
                </div>

                <div class="p-3">

                    <div class="mb-4">
                        <span class="form-label d-block">Ticket Number</span>
                        <strong><?= e($ticketNumber) ?></strong>
                    </div>

                    <div class="mb-4">
                        <span class="form-label d-block">Requester</span>
                        <div><?= e($ticket['requester']) ?></div>
                        <div class="text-secondary small">
                            <?= e($ticket['email']) ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <span class="form-label d-block">Assigned To</span>
                        <div><?= e($ticket['assignee']) ?></div>
                    </div>

                    <div class="mb-4">
                        <span class="form-label d-block">Created</span>
                        <div class="text-secondary small">
                            <?= e($ticket['created_at']) ?>
                        </div>
                    </div>

                    <div>
                        <span class="form-label d-block">Last Updated</span>
                        <div class="text-secondary small">
                            <?= e(formatDateTime($ticket['updated_at'] ?? null)) ?>
                        </div>
                    </div>

                </div>
            </aside>

        </div>

    <?php endif; ?>

</div>