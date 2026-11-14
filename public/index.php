<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Slim\App;

/**
 * Front controller: every HTTP request enters the application here.
 */

/** @var App<ContainerInterface> $app */
$app = require dirname(__DIR__) . '/config/app.php';

$app->run();
