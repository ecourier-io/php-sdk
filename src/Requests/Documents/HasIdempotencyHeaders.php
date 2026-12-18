<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use InvalidArgumentException;

/** @internal */
trait HasIdempotencyHeaders
{
    /** @return array<string, string> */
    private function idempotencyHeaders(): array
    {
        $headers = [];

        $key = $this->idempotencyKey;
        if ($key !== null) {
            if (strpbrk($key, "\r\n\0") !== false) {
                throw new InvalidArgumentException('Invalid header value for idempotencyKey.');
            }

            // Guzzle trims outer spaces and tabs, which could turn two keys into one.
            if (trim($key, " \t") !== $key) {
                throw new InvalidArgumentException('idempotencyKey cannot start or end with a space or tab.');
            }

            $headers['Idempotency-Key'] = $key;
        }

        if ($this->idempotencyKeyTtl !== null) {
            $headers['Idempotency-Key-TTL'] = (string) $this->idempotencyKeyTtl;
        }

        return $headers;
    }
}
