<?php

// Load Composer autoloader (for PHPMailer, Twilio SDK, etc.)
require_once __DIR__ . '/../vendor/autoload.php';

// Basic PSR-4 style autoloader for the App namespace
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Load configuration
require_once __DIR__ . '/config.php';

// Initialize PaymentService with API credentials
\App\Services\PaymentService::setApiCredentials(
    \App\Config::HDEV_API_ID,
    \App\Config::HDEV_API_KEY
);


