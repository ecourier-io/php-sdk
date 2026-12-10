<?php

declare(strict_types=1);

namespace Ecourier\Exceptions;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The team sent more requests than its rate limit allows. Wait {@see getRetryAfter()} seconds before trying again.
 */
class RateLimitExceededException extends EcourierException
{
    /**
     * Seconds until the API accepts a request again, from the `Retry-After` header.
     */
    public function getRetryAfter(): ?int
    {
        $value = $this->header('Retry-After');

        if ($value === null) {
            return null;
        }

        if (ctype_digit($value)) {
            return (int) $value;
        }

        // Retry-After may also be an HTTP date, which is always in GMT
        $date = DateTimeImmutable::createFromFormat('D, d M Y H:i:s \\G\\M\\T', $value, new DateTimeZone('UTC'));

        return $date === false ? null : max(0, $date->getTimestamp() - time());
    }

    /**
     * Requests allowed per minute, from the `X-RateLimit-Limit` header.
     */
    public function getLimit(): ?int
    {
        return $this->integerHeader('X-RateLimit-Limit');
    }

    /**
     * Requests left in the current minute, from the `X-RateLimit-Remaining` header.
     */
    public function getRemaining(): ?int
    {
        return $this->integerHeader('X-RateLimit-Remaining');
    }

    /**
     * When the limit resets, from the `X-RateLimit-Reset` header.
     */
    public function getResetsAt(): ?DateTimeImmutable
    {
        $timestamp = $this->integerHeader('X-RateLimit-Reset');

        return $timestamp === null ? null : new DateTimeImmutable('@' . $timestamp);
    }

    private function integerHeader(string $name): ?int
    {
        $value = $this->header($name);

        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }

    private function header(string $name): ?string
    {
        $value = $this->getResponse()->header($name);

        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
