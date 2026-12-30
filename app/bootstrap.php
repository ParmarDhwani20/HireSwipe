<?php
/** Loads the helpers and finds classes on first use. */
define('ROOT', dirname(__DIR__));

require ROOT . '/app/core/helpers.php';

spl_autoload_register(function (string $class) {
    foreach (['core', 'models', 'controllers'] as $folder) {
        $file = ROOT . "/app/$folder/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

ErrorHandler::register();
