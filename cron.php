<?php
// Fehler werden protokolliert, aber nicht an HTTP-Aufrufer ausgegeben.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Konfiguration und Klassen laden
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Logger.php';
require_once __DIR__ . '/src/Bot.php';

use DreiBot\Logger;
use DreiBot\Bot;

// Konfiguration laden
$config = require __DIR__ . '/config/config.php';
Logger::init($config);

// Zugriffsschutz per Secret
$provided = $_GET['secret'] ?? '';
$expected = $config['cronjob_secret'] ?? '';

if (!is_string($expected) || $expected === '' || $expected === 'DEIN_GEHEIMER_TOKENSTRING') {
    Logger::error('Cronjob-Secret fehlt oder ist nicht konfiguriert.');
    http_response_code(503);
    echo "Cronjob nicht konfiguriert.";
    exit;
}

if (!is_string($provided) || !hash_equals($expected, $provided)) {
    Logger::warn('Unberechtigter Zugriff auf cron.php.');
    http_response_code(403);
    echo "Zugriff verweigert.";
    exit;
}

// Bot starten
Logger::log("cron.php gestartet mit gültigem Secret.");
$bot = new Bot();
$bot->run();

echo "Botlauf abgeschlossen.";


