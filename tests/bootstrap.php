<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    new Dotenv()->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// clés de signature des jetons propres aux tests (indépendantes des clés de dev)
$jwtDir = dirname(__DIR__).'/var/jwt-test';
if (!is_file($jwtDir.'/private.pem')) {
    // sous Windows, PHP ne trouve pas toujours sa configuration OpenSSL tout seul
    $sslConfig = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
    $options = ['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]
        + (is_file($sslConfig) ? ['config' => $sslConfig] : []);

    $key = openssl_pkey_new($options);
    if (false === $key || !openssl_pkey_export($key, $privateKey, $_SERVER['JWT_PASSPHRASE'], $options)) {
        throw new RuntimeException('Impossible de générer les clés de test : '.openssl_error_string());
    }

    if (!is_dir($jwtDir)) {
        mkdir($jwtDir, 0777, true);
    }
    file_put_contents($jwtDir.'/private.pem', $privateKey);
    file_put_contents($jwtDir.'/public.pem', openssl_pkey_get_details($key)['key']);
}
