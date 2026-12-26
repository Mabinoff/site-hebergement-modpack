<?php
require 'lib.php';
date_default_timezone_set('Europe/Paris');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$_SESSION['token'] ??= bin2hex(random_bytes(16));
$error = '';

function upload(string $name, string $version): ?array
{
    $file = $_FILES['file'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['zip', 'mrpack'])) {
        return null;
    }
    $slug = trim(preg_replace('/[^a-z0-9.]+/i', '-', "$name-$version"), '-.');
    $target = $slug . '-' . bin2hex(random_bytes(3)) . ".$ext";
    if (!move_uploaded_file($file['tmp_name'], FILES . "/$target")) {
        return null;
    }
    return ['file' => $target, 'size' => $file['size']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $error = 'Session expirée ou fichier trop gros.';
    } elseif ($action === 'login') {
        $password = getenv('ADMIN_PASSWORD');
        if ($password && $password !== 'change-moi' && hash_equals($password, $_POST['password'] ?? '')) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            header('Location: admin.php');
            exit;
        }
        sleep(2);
        $error = 'Mot de passe incorrect.';
    } elseif (!empty($_SESSION['admin'])) {
        $packs = load();
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $version = trim($_POST['version'] ?? '');
        if ($action === 'add') {
            $file = upload($name, $version);
            if ($file && $name && $version) {
                $pack = [
                    'name' => $name,
                    'version' => $version,
                    'mc' => trim($_POST['mc']),
                    'loader' => $_POST['loader'],
                    'date' => date('d/m/Y'),
                ] + $file;
                $packs[bin2hex(random_bytes(4))] = $pack;
                save($packs);
                notify('Nouveau modpack', $pack, 0x57F287);
                header('Location: admin.php');
                exit;
            }
            $error = 'Envoi impossible (.zip ou .mrpack uniquement).';
        } elseif ($action === 'update' && isset($packs[$id])) {
            $file = upload($packs[$id]['name'], $version);
            if ($file && $version) {
                @unlink(FILES . '/' . $packs[$id]['file']);
                $packs[$id] = array_merge($packs[$id], $file, ['version' => $version, 'date' => date('d/m/Y')]);
                save($packs);
                notify('Mise à jour', $packs[$id], 0x5865F2);
                header('Location: admin.php');
                exit;
            }
            $error = 'Mise à jour impossible (.zip ou .mrpack uniquement).';
        } elseif ($action === 'delete' && isset($packs[$id])) {
            $pack = $packs[$id];
            @unlink(FILES . '/' . $pack['file']);
            unset($packs[$id]);
            save($packs);
            notify('Modpack supprimé', $pack, 0xED4245, false);
            header('Location: admin.php');
            exit;
        }
    }
}
$token = $_SESSION['token'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Modpacks</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Admin</h1>
        <a href="index.php">Retour</a>
    </header>
    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif ?>
    <?php if (empty($_SESSION['admin'])): ?>
        <form method="post">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button name="action" value="login">Connexion</button>
        </form>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input name="name" placeholder="Nom" required>
            <input name="version" placeholder="Version du pack" required>
            <input name="mc" placeholder="Version Minecraft" required>
            <select name="loader">
                <option>NeoForge</option>
                <option>Forge</option>
                <option>Fabric</option>
                <option>Quilt</option>
            </select>
            <input type="file" name="file" accept=".zip,.mrpack" required>
            <button name="action" value="add">Ajouter</button>
        </form>
        <?php foreach (array_reverse(load(), true) as $id => $pack): ?>
            <article>
                <h2><?= e($pack['name']) ?> <small>v<?= e($pack['version']) ?></small></h2>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="token" value="<?= $token ?>">
                    <input type="hidden" name="id" value="<?= e((string) $id) ?>">
                    <input name="version" placeholder="Nouvelle version" required>
                    <input type="file" name="file" accept=".zip,.mrpack" required>
                    <button name="action" value="update">Mettre à jour</button>
                </form>
                <form method="post" onsubmit="return confirm('Supprimer ce modpack ?')">
                    <input type="hidden" name="token" value="<?= $token ?>">
                    <input type="hidden" name="id" value="<?= e((string) $id) ?>">
                    <button class="danger" name="action" value="delete">Supprimer</button>
                </form>
            </article>
        <?php endforeach ?>
    <?php endif ?>
</body>
</html>
