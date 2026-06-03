<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');

$tema    = get_tema();
$nome    = $tema['nome_igreja']   ?? 'Igreja';
$primary = $tema['primary_color'] ?? '#166534';
$bg      = $tema['bg']            ?? '#ffffff';
$short   = mb_strlen($nome) > 14 ? mb_substr($nome, 0, 12) . '…' : $nome;

echo json_encode([
    'name'             => $nome,
    'short_name'       => $short,
    'description'      => $nome . ' — Aplicativo da Igreja',
    'start_url'        => '/?pwa=1',
    'scope'            => '/',
    'display'          => 'standalone',
    'display_override' => ['window-controls-overlay', 'standalone'],
    'orientation'      => 'portrait-primary',
    'theme_color'      => $primary,
    'background_color' => $bg,
    'lang'             => 'pt-BR',
    'dir'              => 'ltr',
    'categories'       => ['religion', 'social'],
    'icons'            => [
        [
            'src'     => '/api/pwa-icon.php?size=192',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => '/api/pwa-icon.php?size=192&maskable=1',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
        [
            'src'     => '/api/pwa-icon.php?size=512',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => '/api/pwa-icon.php?size=512&maskable=1',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
    'shortcuts'        => [
        [
            'name'        => 'Eventos',
            'short_name'  => 'Eventos',
            'description' => 'Ver próximos eventos',
            'url'         => '/eventos.php?pwa=1',
        ],
        [
            'name'        => 'Sobre',
            'short_name'  => 'Sobre',
            'description' => 'Conheça a igreja',
            'url'         => '/sobre.php?pwa=1',
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
