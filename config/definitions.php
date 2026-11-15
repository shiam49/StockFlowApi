<?php

declare(strict_types=1);

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Container definitions for PHP-DI.
 *
 * Classes with type-hinted constructors are autowired, so they need no entry.
 * Only list what the container cannot work out on its own: settings,
 * interface-to-class bindings and factories for third-party services.
 */

return [
    'settings' => require __DIR__ . '/settings.php',

    // Adds the same random ID ("uid") to every log record. PHP-FPM builds the
    // container once per request, so the ID identifies one request.
    // RequestLoggingMiddleware returns it to the client as X-Request-Id.
    UidProcessor::class => static fn(): UidProcessor => new UidProcessor(16),

    // The application logger. Code depends on the PSR-3 LoggerInterface,
    // so Monolog could be swapped without touching it.
    LoggerInterface::class => static function (ContainerInterface $container): LoggerInterface {
        /** @var array{logger: array{name: string, stream: string, level: Level}} $settings */
        $settings = $container->get('settings');

        $handler = new StreamHandler($settings['logger']['stream'], $settings['logger']['level']);
        $handler->setFormatter(new LineFormatter(ignoreEmptyContextAndExtra: true, includeStacktraces: true));

        return new Logger($settings['logger']['name'], [$handler]);
    },
];
