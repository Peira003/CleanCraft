<?php
/**
 * @var int $code
 * @var string $title
 * @var string $message
 */
?>
    <main>
        <div class="form-card wide error-card">
            <p class="error-code"><?= (int) $code ?></p>
            <h1><?= htmlspecialchars($title) ?></h1>
            <p class="chooser-info"><?= htmlspecialchars($message) ?></p>

            <div class="cta-buttons">
                <a href="<?= BASE_URL ?>/" class="btn-primary">Strona główna</a>
                <a href="javascript:history.back()" class="btn-secondary">Wróć</a>
            </div>
        </div>
    </main>