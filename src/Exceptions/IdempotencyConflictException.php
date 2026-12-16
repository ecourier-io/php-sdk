<?php

declare(strict_types=1);

namespace Ecourier\Exceptions;

/**
 * The idempotency key was already used for a different document request. Retry with the exact same
 * request, or use a new key for a new document.
 */
class IdempotencyConflictException extends ValidationException {}
