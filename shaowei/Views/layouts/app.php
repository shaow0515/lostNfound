<?php // Module owner: Ng Shao Wei. ?>
<!doctype html>
<html lang="en">

    <head>
        <meta charset="utf-8">
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        >
        <meta
            name="csrf-token"
            content="<?= escape($_SESSION['_found']['token']) ?>"
        >
        <title><?= escape($title ?? 'Found items') ?> · lostNfound</title>
        <link
            rel="stylesheet"
            href="<?= escape(asset('css/module.css') . '?v=found-layout') ?>"
        >
        <script
            src="<?= escape(asset('js/module.js') . '?v=remove-photo') ?>"
            defer
        ></script>
    </head>

    <body>
        <a
            class="skip"
            href="#main"
        >Skip to content</a>
        <div class="workspace">
            <?php if (\App\Support\ModuleIdentity::demoEnabled()): ?>
                <div class="demo-bar">
                    <span>
                        <strong>Local demo</strong> · Sample records and file storage. Database integration
                        pending.</span>
                    <form
                        action="<?= escape(route('demo.identity')) ?>"
                        method="post"
                    >
                        <?= csrfField() ?>
                        <label for="demo-identity">Test as</label>
                        <select
                            id="demo-identity"
                            name="identity"
                        >
                            <?php foreach (\App\Support\ModuleIdentity::choices() as $choice): ?>
                                <option
                                    value="<?= escape($choice['id']) ?>"
                                    <?= (($actor['id'] ?? '') === $choice['id']) ? 'selected' : '' ?>
                                ><?= escape($choice['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button
                            class="text-button"
                            type="submit"
                        >Switch</button>
                    </form>
                </div>
            <?php endif; ?>
            <main
                id="main"
                tabindex="-1"
            >
                <?php if (session('success')): ?>
                    <div
                        class="notice success"
                        role="status"
                    >
                        <?= icon('check') ?>
                        <span><?= escape(session('success')) ?></span>
                    </div>
                <?php endif; ?>
                <?php
                $globalErrors = $errors->all();
                if (str_contains($content, 'found-register-form')) {
                    $globalErrors = [];
                    foreach ($errors->getMessages() as $field => $messages) {
                        if (in_array($field, ['name', 'colour', 'category', 'description', 'found_date', 'location', 'location_detail', 'storage_location', 'photos', 'user_name', 'user_email'], true) || str_starts_with($field, 'photos.')) continue;
                        foreach ($messages as $message) $globalErrors[] = $message;
                    }
                }
                ?>
                <?php if ($globalErrors): ?>
                    <div
                        class="notice error"
                        role="alert"
                    >
                        <div>
                            <strong>Please correct the following.</strong>
                            <ul>
                                <?php foreach ($globalErrors as $error): ?>
                                    <li><?= escape($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
                <?= $content ?>
            </main>
        </div>
    </body>

</html>
