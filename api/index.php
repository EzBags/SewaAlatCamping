<?php

// Arahkan sertifikat SSL Aiven otomatis ke file ca.pem di root proyek
$caPath = realpath(__DIR__ . '/../ca.pem');
if ($caPath) {
    $_ENV['MYSQL_ATTR_SSL_CA'] = $caPath;
    $_SERVER['MYSQL_ATTR_SSL_CA'] = $caPath;
    putenv('MYSQL_ATTR_SSL_CA=' . $caPath);
}

require __DIR__ . '/../public/index.php';