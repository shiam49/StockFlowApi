<?php

declare(strict_types=1);

/**
 * Container definitions for PHP-DI.
 *
 * Classes with type-hinted constructors are autowired, so they need no entry.
 * Only list what the container cannot work out on its own: settings,
 * interface-to-class bindings and factories for third-party services.
 */

return [
    'settings' => require __DIR__ . '/settings.php',
];
