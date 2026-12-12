<?php // Module owner: Ng Shao Wei. ?>
<!doctype html>
<html lang="en">

    <head>
        <meta charset="utf-8">
        <meta
            name="viewport"
            content="width=device-width,initial-scale=1"
        >
        <title><?= escape($code) ?> · lostNfound</title>
        <link
            rel="stylesheet"
            href="<?= escape(asset('css/module.css')) ?>"
        >
    </head>

    <body>
        <main class="error-page">
            <a
                class="brand error-brand"
                href="<?= escape(route('found.index')) ?>"
            >lostNfound</a>
            <section class="panel detail-panel">
                <p class="muted">Error <?= escape($code) ?></p>
                <h1><?= escape($heading) ?></h1>
                <p><?= escape($detail) ?></p>
                <div class="heading-actions">
                    <a
                        class="button primary"
                        href="<?= escape(route('found.index')) ?>"
                    >Return to found items</a>
                </div>
            </section>
        </main>
    </body>

</html>
