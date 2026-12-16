<?php

declare(strict_types=1);

namespace Ecourier\Requests\Concerns;

use InvalidArgumentException;

/**
 * Adds the optional `Idempotency-Key` and `Idempotency-Key-TTL` headers to a document send.
 *
 * @internal
 */
trait SendsIdempotencyKey
{
    /**
     * @return array<string, string>
     *
     * @throws InvalidArgumentException If a TTL is given without a key.
     */
    protected static function idempotencyHeaders(?string $key, ?int $ttl): array
    {
        if ($key === null) {
            if ($ttl !== null) {
                throw new InvalidArgumentException('An idempotency key TTL requires an idempotency key.');
            }

            return [];
        }

        // The API reads an unquoted comma as two combined header values, so a key with a comma must be quoted.
        if (str_contains($key, ',') && ! (strlen($key) > 1 && str_starts_with($key, '"') && str_ends_with($key, '"'))) {
            $key = '"' . $key . '"';
        }

        $headers = ['Idempotency-Key' => $key];

        if ($ttl !== null) {
            $headers['Idempotency-Key-TTL'] = (string) $ttl;
        }

        return $headers;
    }
}
