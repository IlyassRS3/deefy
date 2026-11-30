<?php

declare(strict_types=1);

use iutnc\deefy\dispatch\Dispatcher;
use iutnc\deefy\loader\Psr4ClassLoader;
use iutnc\deefy\repository\DeefyRepository;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/src/classes/loader/Psr4ClassLoader.php';
    $loader = new Psr4ClassLoader('iutnc\\deefy\\', __DIR__ . '/src/classes/');
    $loader->register();
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

DeefyRepository::setConfig(__DIR__ . '/config/deefy.db.ini');

$dispatcher = new Dispatcher((string) ($_GET['action'] ?? 'default'));
$dispatcher->run();
