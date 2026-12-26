<?php
const DB = '/var/www/data/modpacks.json';
const FILES = __DIR__ . '/files';

function load(): array
{
    return is_file(DB) ? json_decode(file_get_contents(DB), true) ?? [] : [];
}

function save(array $packs): void
{
    file_put_contents(DB, json_encode($packs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES);
}

function size(int $bytes): string
{
    return number_format($bytes / 1048576, 1, ',', ' ') . ' Mo';
}

function url(string $file): string
{
    return rtrim(getenv('SITE_URL'), '/') . '/files/' . rawurlencode($file);
}

function notify(string $title, array $pack, int $color, bool $link = true): void
{
    $hook = getenv('WEBHOOK_URL');
    if (!$hook) {
        return;
    }
    $text = "**{$pack['name']}** v{$pack['version']}\nMinecraft {$pack['mc']} · {$pack['loader']}";
    if ($link) {
        $text .= "\n[Télécharger](" . url($pack['file']) . ')';
    }
    $curl = curl_init($hook);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'embeds' => [['title' => $title, 'description' => $text, 'color' => $color]],
            'allowed_mentions' => ['parse' => []],
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($curl);
}
