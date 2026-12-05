<?php
declare(strict_types=1);
/**
 * Study Nest — autoloader (بدون Composer؛ برای هاست اشتراکی)
 * App\Core\X → app/Core/X.php ، App\Controllers\X → app/Controllers/X.php ، …
 */
spl_autoload_register(static function (string $class): void {
    $map = [
        'App\\Core\\' => __DIR__ . '/Core/',
        'App\\Controllers\\' => __DIR__ . '/Controllers/',
        'App\\Models\\' => __DIR__ . '/Models/',
        'App\\Services\\' => __DIR__ . '/Services/',
        'App\\Middleware\\' => __DIR__ . '/Middleware/',
        'App\\Helpers\\' => __DIR__ . '/Helpers/',
        'App\\Data\\' => __DIR__ . '/Data/',
    ];
    foreach ($map as $ns => $dir) {
        if (strpos($class, $ns) === 0) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($ns))) . '.php';
            if (is_file($file)) { require $file; }
            return;
        }
    }
});

/** توابع سراسری (e(), url(), fa(), new_id(), slugify(), …) */
require_once __DIR__ . '/Helpers/helpers.php';
require_once __DIR__ . '/Helpers/JsBridge.php';
