<?php
// Wer diese Adresse direkt aufruft, landet auf der Website.
$config = require __DIR__ . '/config.php';
header('Location: ' . rtrim($config['site_url'], '/') . '/', true, 302);
