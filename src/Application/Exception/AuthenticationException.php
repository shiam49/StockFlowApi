<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Exception;

use RuntimeException;

/**
 * Login failed due to invalid credentials, e.g. a wrong email or password.
 * HttpErrorHandler turns it into a 401 response; the message shown to the client.
 */
abstract class AuthenticationException extends RuntimeException {}
