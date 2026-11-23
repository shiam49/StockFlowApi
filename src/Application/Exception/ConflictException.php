<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Exception;

use RuntimeException;

/**
 * The request clashes with the current data, for example a name that is
 * already taken. The message is safe to show to the client; the HTTP layer
 * answers with 409 Conflict.
 */
abstract class ConflictException extends RuntimeException {}
