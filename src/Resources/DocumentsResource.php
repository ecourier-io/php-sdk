<?php

declare(strict_types=1);

namespace Ecourier\Resources;

use Ecourier\Data\Responses\DocumentData;
use Ecourier\Data\Requests\Invoice\InvoiceDocumentData;
use Ecourier\Data\Responses\SendDocumentData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\Direction;
use Ecourier\Enums\DocumentStatus;
use Ecourier\Enums\IdentifierScheme;
use Ecourier\Enums\Locale;
use Ecourier\Pagination\DocumentsPaginator;
use Ecourier\Requests\Documents\GetDocumentsRequest;
use Ecourier\Requests\Documents\GetDocumentRequest;
use Ecourier\Requests\Documents\GetDocumentContentRequest;
use Ecourier\Requests\Documents\GetDocumentHtmlRequest;
use Ecourier\Requests\Documents\GetDocumentPdfRequest;
use Ecourier\Requests\Documents\MarkDocumentDeliveredRequest;
use Ecourier\Requests\Documents\SendDocumentAsJsonRequest;
use Ecourier\Requests\Documents\SendDocumentAsXmlRequest;
use InvalidArgumentException;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class DocumentsResource extends BaseResource
{
    public function list(
        DocumentStatus|array|null $status = null,
        Channel|array|null $channel = null,
        string|array|null $companyId = null,
        Direction|array|null $direction = null,
        int $perPage = 25,
    ): DocumentsPaginator {
        $request = new GetDocumentsRequest(
            status: $status,
            channel: $channel,
            companyId: $companyId,
            direction: $direction,
            perPage: $perPage,
        );

        return new DocumentsPaginator($this->connector, $request);
    }

    public function get(string $document): Response
    {
        return $this->connector->send(new GetDocumentRequest($document));
    }

    public function find(string $document): DocumentData
    {
        return $this->get($document)->dto();
    }

    /**
     * @param string|null $idempotencyKey A unique key for this send. Retrying with the same key returns the original document instead of sending it twice.
     * @param int|null $idempotencyKeyTtl How long the key lasts, in seconds. Requires a key. The API defaults to 24 hours and allows 86400 to 2592000.
     *
     * @throws InvalidArgumentException If a TTL is given without a key.
     */
    public function sendJson(
        Channel $channel,
        InvoiceDocumentData $document,
        ?string $idempotencyKey = null,
        ?int $idempotencyKeyTtl = null,
    ): SendDocumentData {
        return $this->connector->send(new SendDocumentAsJsonRequest(
            channel: $channel,
            document: $document,
            idempotencyKey: $idempotencyKey,
            idempotencyKeyTtl: $idempotencyKeyTtl,
        ))->dto();
    }

    /**
     * @param string|null $idempotencyKey A unique key for this send. Retrying with the same key returns the original document instead of sending it twice.
     * @param int|null $idempotencyKeyTtl How long the key lasts, in seconds. Requires a key. The API defaults to 24 hours and allows 86400 to 2592000.
     *
     * @throws InvalidArgumentException If a TTL is given without a key.
     */
    public function sendXml(
        string $xml,
        Channel $channel,
        IdentifierScheme $senderScheme,
        string $senderId,
        IdentifierScheme $recipientScheme,
        string $recipientId,
        ?string $idempotencyKey = null,
        ?int $idempotencyKeyTtl = null,
    ): SendDocumentData {
        return $this->connector->send(new SendDocumentAsXmlRequest(
            xml: $xml,
            channel: $channel,
            senderScheme: $senderScheme,
            senderId: $senderId,
            recipientScheme: $recipientScheme,
            recipientId: $recipientId,
            idempotencyKey: $idempotencyKey,
            idempotencyKeyTtl: $idempotencyKeyTtl,
        ))->dto();
    }

    public function contentAsXml(string $document): Response
    {
        return $this->connector->send(new GetDocumentContentRequest($document));
    }

    public function renderAsHtml(string $document, ?Locale $locale = null): Response
    {
        return $this->connector->send(new GetDocumentHtmlRequest($document, $locale));
    }

    public function renderAsPdf(string $document, ?Locale $locale = null): Response
    {
        return $this->connector->send(new GetDocumentPdfRequest($document, $locale));
    }

    public function markDelivered(string $document, bool $delivered = true): DocumentData
    {
        return $this->connector->send(new MarkDocumentDeliveredRequest($document, $delivered))->dto();
    }
}
