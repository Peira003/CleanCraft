<?php
/**
 * @var string      $content
 * @var string      $title
 * @var string[]    $styles
 * @var string[]    $scripts
 * @var string|null $backUrl
 */
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?>></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/base.css">
    <?php foreach ($styles as $style): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/css/<?= $style ?>.css">
    <?php endforeach; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.php'; ?>

    <?= $content ?>

    <?php require __DIR__ . '/partials/footer.php'; ?>

    <?php foreach ($scripts as $script): ?>
        <script src="<?= BASE_URL ?>/js/<?= $script ?>.js"></script>
    <?php endforeach; ?>
</body>
</html>
