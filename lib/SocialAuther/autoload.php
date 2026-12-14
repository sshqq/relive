<?php

spl_autoload_register(function ($class) {
    if (strpos($class, 'SocialAuther\\') !== 0) return;
    $file = __DIR__.'/'.str_replace('\\', '/', substr($class, 13)).'.php';
    if (is_file($file)) require_once $file;
});
