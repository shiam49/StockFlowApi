<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Exception;

use RuntimeException;

/**
 * The caller is known but may not do this, e.g. a customer asking for
 * another customer's data. HttpErrorHandler turns it into a 403 response;
 * the message is shown to the client.
 */
abstract class AccessDeniedException extends RuntimeException {}
