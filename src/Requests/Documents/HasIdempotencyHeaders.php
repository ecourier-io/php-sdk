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

        if ($this->idempotencyKey !== null) {
            if (strpbrk($this->idempotencyKey, "\r\n\0") !== false) {
                throw new InvalidArgumentException('Invalid header value for idempotencyKey.');
            }

            $headers['Idempotency-Key'] = $this->idempotencyKey;
        }

        if ($this->idempotencyKeyTtl !== null) {
            $headers['Idempotency-Key-TTL'] = (string) $this->idempotencyKeyTtl;
        }

        return $headers;
    }
}
