<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use Ecourier\Data\Responses\SendDocumentData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;
use Ecourier\Requests\Concerns\SendsIdempotencyKey;
use InvalidArgumentException;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasXmlBody;

class SendDocumentAsXmlRequest extends Request implements HasBody
{
    use HasXmlBody;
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
        private readonly string $xml,
        private readonly Channel $channel,
        private readonly IdentifierScheme $senderScheme,
        private readonly string $senderId,
        private readonly IdentifierScheme $recipientScheme,
        private readonly string $recipientId,
        ?string $idempotencyKey = null,
        ?int $idempotencyKeyTtl = null,
    ) {
        $this->idempotencyHeaders = self::idempotencyHeaders($idempotencyKey, $idempotencyKeyTtl);
    }

    public function resolveEndpoint(): string
    {
        return '/documents/xml';
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/xml',
            'Ecourier-Channel' => $this->channel->value,
            'Ecourier-Sender-Scheme' => $this->senderScheme->value,
            'Ecourier-Sender-Id' => $this->senderId,
            'Ecourier-Recipient-Scheme' => $this->recipientScheme->value,
            'Ecourier-Recipient-Id' => $this->recipientId,
            ...$this->idempotencyHeaders,
        ];
    }

    protected function defaultBody(): string
    {
        return $this->xml;
    }

    public function createDtoFromResponse(Response $response): SendDocumentData
    {
        return SendDocumentData::fromResponse($response);
    }
}
