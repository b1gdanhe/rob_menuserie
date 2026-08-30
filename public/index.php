<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = \App\App::create(dirname(__DIR__));

$app->run();
