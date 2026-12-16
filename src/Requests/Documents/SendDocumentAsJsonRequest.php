<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use Ecourier\Data\Requests\Invoice\InvoiceDocumentData;
use Ecourier\Data\Responses\SendDocumentData;
use Ecourier\Enums\Channel;
use Ecourier\Requests\Concerns\SendsIdempotencyKey;
use InvalidArgumentException;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class SendDocumentAsJsonRequest extends Request implements HasBody
{
    use HasJsonBody;
    use SendsIdempotencyKey;

    protected Method $method = Method::POST;

    /** @var array<string, string> */
    private readonly array $idempotencyHeaders;

    /**
     * @param string|null $idempotencyKey A unique key for this send, so that a retry with the same key returns the original document instead of sending it twice.
     * @param int|null $idempotencyKeyTtl How long the key lasts, in seconds from acceptance. The API defaults to 24 hours and allows 86400 to 2592000.
     *
     * @throws InvalidArgumentException If a TTL is given without a key.
     */
    public function __construct(
        private readonly Channel $channel,
        private readonly InvoiceDocumentData $document,
        ?string $idempotencyKey = null,
        ?int $idempotencyKeyTtl = null,
    ) {
        $this->idempotencyHeaders = self::idempotencyHeaders($idempotencyKey, $idempotencyKeyTtl);
    }

    public function resolveEndpoint(): string
    {
        return '/documents/json';
    }

    protected function defaultHeaders(): array
    {
        return $this->idempotencyHeaders;
    }

    protected function defaultBody(): array
    {
        return [
            'channel' => $this->channel->value,
            'document' => $this->document->toArray(),
        ];
    }

    public function createDtoFromResponse(Response $response): SendDocumentData
    {
        return SendDocumentData::fromResponse($response);
    }
}
