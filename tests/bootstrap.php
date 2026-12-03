<?php

require __DIR__ . '/../vendor/autoload.php';

if (!class_exists('Swoole\\Http\\Request')) {
    require __DIR__ . '/swoole-stubs.php';
}
