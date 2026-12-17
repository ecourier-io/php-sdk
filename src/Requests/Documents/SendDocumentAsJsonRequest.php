<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use Ecourier\Data\Requests\Invoice\InvoiceDocumentData;
use Ecourier\Data\Responses\SendDocumentData;
use Ecourier\Enums\Channel;
use Ecourier\Support\ResponseBody;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class SendDocumentAsJsonRequest extends Request implements HasBody
{
    use HasJsonBody;
    use HasIdempotencyHeaders;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly Channel $channel,
        private readonly InvoiceDocumentData $document,
        private readonly ?string $idempotencyKey = null,
        private readonly ?int $idempotencyKeyTtl = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/documents/json';
    }

    protected function defaultHeaders(): array
    {
        return $this->idempotencyHeaders();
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
        return SendDocumentData::fromArray(ResponseBody::decode($response));
    }
}
