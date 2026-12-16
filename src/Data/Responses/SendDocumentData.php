<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use DateTimeImmutable;
use Ecourier\Data\Responses\Concerns\ParsesResponseData;
use Ecourier\Support\ResponseBody;
use Saloon\Http\Response;

final readonly class SendDocumentData
{
    use ParsesResponseData;

    /**
     * @param DateTimeImmutable|null $idempotencyKeyExpiresAt When the idempotency key expires, or null for a send without a key.
     * @param bool $replayed True when the API returned a document it had already accepted for the same idempotency key.
     */
    public function __construct(
        public string $id,
        public ?DateTimeImmutable $idempotencyKeyExpiresAt = null,
        public bool $replayed = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: self::string($data, 'id'),
        );
    }

    /**
     * Reads the document ID from the body and the idempotency details from the headers.
     */
    public static function fromResponse(Response $response): self
    {
        $headers = [
            'Idempotency-Key-Expires-At' => $response->header('Idempotency-Key-Expires-At'),
        ];
        $replayed = $response->header('Idempotency-Replayed');

        return new self(
            id: self::fromArray(ResponseBody::decode($response))->id,
            idempotencyKeyExpiresAt: self::optionalDate($headers, 'Idempotency-Key-Expires-At'),
            replayed: is_string($replayed) && strtolower(trim($replayed)) === 'true',
        );
    }
}
