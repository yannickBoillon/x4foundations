<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

// Garde-fou : les tests remettent la base à zéro (ResetDatabase). Ils ne doivent jamais
// tourner hors de l'environnement "test", dont la base est suffixée par "_test".
$appEnv = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? null;
if ('test' !== $appEnv || 'test' !== ($_SERVER['APP_ENV'] ?? null)) {
    fwrite(\STDERR, sprintf("Les tests doivent tourner avec APP_ENV=test (reçu : %s). Arrêt pour protéger la base de développement.\n", var_export($appEnv, true)));
    exit(1);
}

// Journal des tests (voir config/services.yaml, when@test)
if (!is_dir($logDir = dirname(__DIR__).'/var/log')) {
    mkdir($logDir, 0777, true);
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
