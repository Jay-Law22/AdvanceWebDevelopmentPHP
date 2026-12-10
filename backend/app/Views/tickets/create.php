<?php

declare(strict_types=1);

// Define allowed values used to populate the form controls.
$categories = [
    'Account Access',
    'Hardware',
    'Software',
    'Network',
    'Email',
    'Other',
];

$priorities = [
    'Low',
    'Medium',
    'High',
    'Urgent',
];
?>

<div class="page-content">

    <div class="page-heading">
        <div>
            <div class="eyebrow">Support</div>
            <h1>Create Ticket</h1>
            <p class="page-description">
                Submit an issue for the support team to review.
            </p>
        </div>

        <a href="/tickets" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
            All Tickets
        </a>
    </div>

    <div class="ticket-form-layout">

        <section class="panel ticket-form-panel">

            <div class="panel-heading">
                <div>
                    <h2>Ticket Information</h2>
                    <p>Fields marked with an asterisk are required.</p>
                </div>
            </div>

            <div class="ticket-form-body">

                <?php if (isset($errors['_form'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= e($errors['_form']) ?>
                    </div>
                <?php endif; ?>

                <form action="/tickets/new" method="post" enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <div class="form-section">
                        <h3 class="form-section-title">
                            Requester Details
                        </h3>

                        <div class="ticket-form-fields">

                            <div class="form-field">
                                <label class="form-label" for="requester_name">
                                    Requester
                                </label>

                                <input
                                    type="text"
                                    id="requester_name"
                                    class="form-control"
                                    value="<?= e($currentUser['name'] ?? '') ?>"
                                    readonly
                                >

                                <p class="form-hint">
                                    Linked to your signed-in account.
                                </p>
                            </div>

                            <div class="form-field">
                                <label class="form-label" for="requester_email">
                                    Email Address
                                </label>

                                <input
                                    type="email"
                                    id="requester_email"
                                    class="form-control"
                                    value="<?= e($currentUser['email'] ?? '') ?>"
                                    readonly
                                >
                            </div>

                        </div>
                    </div>

                    <div class="form-section">

                        <h3 class="form-section-title">
                            Issue Details
                        </h3>

                        <div class="ticket-form-fields">

                            <div class="form-field form-field-full">
                                <label for="subject" class="form-label">
                                    Subject
                                    <span class="required-mark">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="subject"
                                    name="subject"
                                    class="form-control <?= isset($errors['subject']) ? 'is-invalid' : '' ?>"
                                    value="<?= e($formData['subject'] ?? '') ?>"
                                    maxlength="180"
                                    required
                                >

                                <?php if (isset($errors['subject'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['subject']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-field">
                                <label for="category" class="form-label">
                                    Category
                                    <span class="required-mark">*</span>
                                </label>

                                <select
                                    id="category"
                                    name="category"
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                    <option value="">Select a category</option>

                                    <?php foreach ($categories as $category): ?>
                                        <option
                                            value="<?= e($category) ?>"
                                            <?= ($formData['category'] ?? '') === $category ? 'selected' : '' ?>
                                        >
                                            <?= e($category) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['category']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-field">
                                <label for="priority" class="form-label">
                                    Priority
                                    <span class="required-mark">*</span>
                                </label>

                                <select
                                    id="priority"
                                    name="priority"
                                    class="form-select <?= isset($errors['priority']) ? 'is-invalid' : '' ?>"
                                    required
                                >
                                    <?php foreach ($priorities as $priority): ?>
                                        <option
                                            value="<?= e($priority) ?>"
                                            <?= ($formData['priority'] ?? 'Medium') === $priority ? 'selected' : '' ?>
                                        >
                                            <?= e($priority) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <?php if (isset($errors['priority'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['priority']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-field form-field-full">
                                <label for="description" class="form-label">
                                    Description
                                    <span class="required-mark">*</span>
                                </label>

                                <textarea
                                    id="description"
                                    name="description"
                                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                    rows="7"
                                    maxlength="10000"
                                    required
                                    placeholder="Describe the problem, what you were doing, and any relevant details."
                                ><?= e($formData['description'] ?? '') ?></textarea>

                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['description']) ?>
                                    </div>
                                <?php endif; ?>

                                <p class="form-hint">
                                    Include enough detail to help the support team understand the issue.
                                </p>
                            </div>

                        </div>
                    </div>
                    
                    <div class="form-field form-field-full">
                        <label for="attachments" class="form-label">
                            Attachments
                            <span class="text-secondary fw-normal">(Optional)</span>
                        </label>

                        <input
                            type="file"
                            id="attachments"
                            name="attachments[]"
                            class="form-control <?= isset($errors['attachments']) ? 'is-invalid' : '' ?>"
                            accept=".pdf,.png,.jpg,.jpeg,.txt"
                            multiple
                        >

                        <?php if (isset($errors['attachments'])): ?>
                            <div class="invalid-feedback d-block">
                                <?= e($errors['attachments']) ?>
                            </div>
                        <?php endif; ?>

                        <p class="form-hint">
                            Attach up to five files. Each file must be 5 MB or smaller.
                            Supported formats: PDF, PNG, JPG, JPEG and TXT.
                        </p>
                    </div>


                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">

                        <a href="/tickets" class="btn btn-outline-secondary">
                            Cancel
                        </a>

                        <button type="submit" class="btn-brand">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Submit Ticket</span>
                        </button>

                    </div>

                </form>

            </div>
        </section>

        <aside class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Before You Submit</h2>
                    <p>Help us resolve your request efficiently.</p>
                </div>
            </div>

            <div class="p-3">
                <div class="d-flex gap-3 mb-4">
                    <i class="bi bi-card-text fs-5" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block mb-1">Clear subject</strong>
                        <p class="text-secondary small mb-0">
                            Summarize the issue in a few words.
                        </p>
                    </div>
                </div>

                <div class="d-flex gap-3 mb-4">
                    <i class="bi bi-tags fs-5" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block mb-1">Correct category</strong>
                        <p class="text-secondary small mb-0">
                            Choose the category that best describes the problem.
                        </p>
                    </div>
                </div>

                <div class="d-flex gap-3">
                    <i class="bi bi-chat-left-text fs-5" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block mb-1">Helpful details</strong>
                        <p class="text-secondary small mb-0">
                            Explain what happened and include any relevant error messages.
                        </p>
                    </div>
                </div>
            </div>
        </aside>

    </div>
</div>