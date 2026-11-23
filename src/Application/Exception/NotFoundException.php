<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Exception;

use RuntimeException;

/**
 * Something the client asked for does not exist. The message is safe to
 * show to the client; the HTTP layer answers with 404 Not Found.
 */
abstract class NotFoundException extends RuntimeException {}
