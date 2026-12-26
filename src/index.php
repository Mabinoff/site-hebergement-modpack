<?php
require 'lib.php';
$packs = load();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modpacks</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Modpacks</h1>
        <a href="admin.php">Admin</a>
    </header>
    <?php if (!$packs): ?>
        <p>Aucun modpack pour le moment.</p>
    <?php endif ?>
    <?php foreach (array_reverse($packs) as $pack): ?>
        <article>
            <h2><?= e($pack['name']) ?> <small>v<?= e($pack['version']) ?></small></h2>
            <p>Minecraft <?= e($pack['mc']) ?> · <?= e($pack['loader']) ?> · <?= size($pack['size']) ?> · <?= e($pack['date']) ?></p>
            <a class="button" href="files/<?= rawurlencode($pack['file']) ?>" download>Télécharger</a>
        </article>
    <?php endforeach ?>
</body>
</html>
