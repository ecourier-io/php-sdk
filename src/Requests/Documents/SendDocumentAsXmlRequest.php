<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use Ecourier\Data\Responses\SendDocumentData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;
use Ecourier\Support\ResponseBody;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasXmlBody;

class SendDocumentAsXmlRequest extends Request implements HasBody
{
    use HasXmlBody;
    use HasIdempotencyHeaders;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $xml,
        private readonly Channel $channel,
        private readonly IdentifierScheme $senderScheme,
        private readonly string $senderId,
        private readonly IdentifierScheme $recipientScheme,
        private readonly string $recipientId,
        private readonly ?string $idempotencyKey = null,
        private readonly ?int $idempotencyKeyTtl = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/documents/xml';
    }

    protected function defaultHeaders(): array
    {
        return [
            ...$this->idempotencyHeaders(),
            'Content-Type' => 'application/xml',
            'Ecourier-Channel' => $this->channel->value,
            'Ecourier-Sender-Scheme' => $this->senderScheme->value,
            'Ecourier-Sender-Id' => $this->senderId,
            'Ecourier-Recipient-Scheme' => $this->recipientScheme->value,
            'Ecourier-Recipient-Id' => $this->recipientId,
        ];
    }

    protected function defaultBody(): string
    {
        return $this->xml;
    }

    public function createDtoFromResponse(Response $response): SendDocumentData
    {
        return SendDocumentData::fromArray(ResponseBody::decode($response));
    }
}
