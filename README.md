# eCourier PHP SDK

**A clean, modern PHP SDK for the [eCourier API](https://docs.ecourier.io), built with [Saloon](https://docs.saloon.dev).**

[![Tests](https://github.com/utecca/ecourier-php-sdk/actions/workflows/tests.yml/badge.svg)](https://github.com/utecca/ecourier-php-sdk/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/php-%5E8.3-blue)](https://www.php.net)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

Send and receive electronic documents, such as invoices and credit notes, from your PHP application. The SDK wraps the full [eCourier REST API v1](https://docs.ecourier.io/api-reference/v1) and gives you typed responses, automatic pagination, and clear exceptions for every error case.

---

## Installation

```bash
composer require ecourier/ecourier
```

**Requirements:** PHP 8.3+

Upgrading from v1? Read [UPGRADE.md](UPGRADE.md).

---

## Getting Started

Instantiate the connector with your API key. The key prefix determines the mode: `pk_test_` for test, `pk_live_` for production.

```php
use Ecourier\EcourierConnector;

// Test mode
$ecourier = new EcourierConnector(apiKey: 'pk_test_your_key_here');

// Production
$ecourier = new EcourierConnector(apiKey: 'pk_live_your_key_here');
```

---

## Resources

The SDK is organized into four resources, accessible as methods on the connector.

| Resource | Method | Covers |
|---|---|---|
| Companies | `$ecourier->companies()` | List, create, update, delete, and inspect companies |
| Documents | `$ecourier->documents()` | Send, receive, and inspect documents, such as invoices and credit notes |
| Participants | `$ecourier->participants()` | List, create, update, delete, and inspect participants |
| Lookup | `$ecourier->lookup()` | Look up network participants by channel, scheme, and ID |

---

## Companies

### List companies

```php
use Ecourier\Enums\Channel;

$companies = $ecourier->companies()
    ->list(
        channel: Channel::Peppol,
        country: 'DK',
        signed: false,
        perPage: 50,
    );

foreach ($companies->items() as $company) {
    echo $company->name;
}
```

### Get a company

```php
$company = $ecourier->companies()->find('comp_01abc');

echo $company->name;      // Acme Danmark A/S
echo $company->companyNo; // 12345678
$company->mode;           // Mode::Live
```

`find()` returns a typed `CompanyData` DTO. If you need the raw `Response` object instead, use `get()`:

```php
$response = $ecourier->companies()->get('comp_01abc');

$response->status(); // 200
$response->json();   // raw array
```

### Create a company

```php
use Ecourier\Data\Responses\CompanyAuthorisationSignerData;
use Ecourier\Data\Requests\CreateCompanyData;

$company = $ecourier->companies()->create(new CreateCompanyData(
    name: 'Acme Danmark A/S',
    country: 'DK',
    companyNo: '12345678',
    signer: new CompanyAuthorisationSignerData(
        firstName: 'Ada',
        lastName: 'Lovelace',
        title: 'CEO',
    ),
    // Optional: send the signer here after they sign the authorisation agreement.
    // Omit to show eCourier's default confirmation page.
    redirectUrl: 'https://example.com/onboarding/authorisation-complete',
));

$company->authorisation?->signUrl;     // Send the signer here to sign
$company->authorisation?->redirectUrl; // 'https://example.com/onboarding/authorisation-complete'
```

The `signer` is required in the standard signing flow. Teams with a Custom signing flow or the intermediary flow can leave it out, and no agreement is created. In the intermediary flow, participants can be created as soon as the company exists.

### Submit a signed authorisation PDF

Teams with a Custom signing flow can collect the end-user authorisation themselves. Create the company without a `signer`, then upload the signed agreement (a PDF up to 1 MB):

```php
use Ecourier\Data\Requests\SubmitAuthorisationPdfData;
use Ecourier\Data\Responses\CompanyAuthorisationSignerData;

$company = $ecourier->companies()->submitAuthorisationPdf(
    company: '0101knwp96k3ggvkra831yrd74zh',
    data: new SubmitAuthorisationPdfData(
        pdf: file_get_contents('/path/to/signed-authorisation.pdf'), // raw PDF contents, not a path
        signer: new CompanyAuthorisationSignerData(
            firstName: 'Ada',
            lastName: 'Lovelace',
            title: 'CEO',
        ),
    ),
);
```

### Update a company

```php
use Ecourier\Data\Requests\UpdateCompanyData;

$company = $ecourier->companies()->update(
    company: '0101knwp96k3ggvkra831yrd74zh',
    data: new UpdateCompanyData(name: 'Acme Danmark A/S'),
);
```

### Delete a company

```php
$response = $ecourier->companies()->delete('0101knwp96k3ggvkra831yrd74zh');

$response->status(); // 204
```

---

## Documents

Documents are the core of eCourier — they represent invoices, credit notes and other documents moving through the network.

### Send a document as JSON

Build a typed `InvoiceDocumentData` payload and submit it to a specific channel. eCourier converts it to the correct XML schema automatically.

> **Note:** This method can only be used for invoices and credit notes.

```php
use Ecourier\Data\Requests\Invoice\InvoiceDocumentData;
use Ecourier\Data\Requests\Invoice\InvoiceLineData;
use Ecourier\Data\Requests\Invoice\InvoicePartyData;
use Ecourier\Data\Requests\Invoice\InvoiceTotalsData;
use Ecourier\Data\Requests\Invoice\ParticipantIdentifier;
use Ecourier\Data\Requests\Invoice\SimplifiedAddressData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\Currency;
use Ecourier\Enums\InvoiceDocumentType;
use Ecourier\Enums\IdentifierScheme;

$invoice = new InvoiceDocumentData(
    type: InvoiceDocumentType::Invoice,
    id: 'INV-2024-001',
    issueDate: '2024-06-01',
    currency: Currency::DKK,
    supplier: new InvoicePartyData(
        participant: new ParticipantIdentifier(IdentifierScheme::DK_CVR, '12345678'),
        name: 'Acme Danmark A/S',
        simplifiedAddress: new SimplifiedAddressData('Vestergade 1', 'Copenhagen', '1456', 'DK'),
    ),
    customer: new InvoicePartyData(
        participant: new ParticipantIdentifier(IdentifierScheme::DK_CVR, '87654321'),
        name: 'Customer ApS',
        simplifiedAddress: new SimplifiedAddressData('Nørregade 2', 'Aarhus', '8000', 'DK'),
    ),
    lines: [
        new InvoiceLineData(id: 1, name: 'Consulting'),
    ],
    totals: new InvoiceTotalsData(
        subtotalAmount: '1000.00',
        taxAmount: '250.00',
        totalAmount: '1250.00',
    ),
);

$document = $ecourier->documents()->sendJson(Channel::Peppol, $invoice);

echo $document->id; // 01kmkdaf55vrrecfy70180tpr6
```

> **Note:** `sendJson()` returns the accepted document ID. Use webhooks or poll `find()` to track delivery.

On `InvoiceLineData`, `$itemId` must be a GTIN (8, 12, 13 or 14 digits); put your own item numbers in `$sellersItemId`. `$sellersItemId` and `$buyersItemId` can be at most 100 characters.

#### Payment means

Every payment means needs an account, and the code decides which account scheme is allowed. The SDK checks this when you build `InvoicePaymentMeansData` and throws `InvalidArgumentException` otherwise.

| Code | Account scheme | `bankId` |
|---|---|---|
| `CreditTransfer` (30) | `IBAN` | Optional BIC |
| `DebitTransfer` (31) | `IBAN` | Required BIC |
| `PaymentToAccount` (42) | `DK_BBAN` | Required 4-digit registration number |

A standard Peppol invoice paid by bank transfer to an IBAN:

```php
use Ecourier\Data\Requests\Invoice\InvoicePaymentAccountData;
use Ecourier\Data\Requests\Invoice\InvoicePaymentData;
use Ecourier\Data\Requests\Invoice\InvoicePaymentMeansData;
use Ecourier\Enums\AccountSchemeId;
use Ecourier\Enums\PaymentMeansCode;

$payment = new InvoicePaymentData(
    paymentMeans: [
        new InvoicePaymentMeansData(
            code: PaymentMeansCode::CreditTransfer,
            account: new InvoicePaymentAccountData(
                id: 'DK5000400440116243',
                scheme: AccountSchemeId::IBAN,
                bankId: 'DABADKKK', // BIC — optional for CreditTransfer, but commonly expected
            ),
            remittanceText: 'INV-2024-001',
        ),
    ],
    paymentTermsNote: 'Net 30',
);
```

The networks also restrict which codes an invoice may use. NemHandel invoices and Peppol invoices between two Danish companies cannot use code 30. On NemHandel, `remittanceText` can be at most 20 characters for `DK_BBAN` accounts. The API rejects these with a `ValidationException`.

#### Credit notes

Use `invoiceDocumentReferences` to name the invoices a credit note credits. A credit note can reference several invoices, and invoices can use the field too.

```php
use Ecourier\Data\Requests\Invoice\InvoiceDocumentReferenceData;
use Ecourier\Enums\InvoiceDocumentType;

$creditNote = new InvoiceDocumentData(
    type: InvoiceDocumentType::CreditNote,
    id: 'CN-2024-001',
    // ...supplier, customer, lines and totals as for an invoice
    invoiceDocumentReferences: [
        new InvoiceDocumentReferenceData(id: 'INV-2024-001', issueDate: '2024-06-01'),
    ],
);
```

### Send a document as raw XML

Send a UBL document you have built yourself. Use this when you need full control over the XML, or for document types `sendJson()` doesn't support.

```php
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;

$xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2">
    <!-- your UBL invoice XML here -->
</Invoice>
XML;

$document = $ecourier->documents()->sendXml(
    xml: $xml,
    channel: Channel::Peppol,
    senderScheme: IdentifierScheme::DK_CVR,
    senderId: '12345678',
    recipientScheme: IdentifierScheme::GLN,
    recipientId: '5790000123456',
);
```

### Retrying a send safely

Pass an `idempotencyKey` to `sendJson()` or `sendXml()` so that a retry cannot send the same document twice. Generate a unique key for each document you intend to send, and save it with the document before the first attempt. Keys are case-sensitive and shared by both send methods and all API keys of the same team and mode.

```php
use Ecourier\Exceptions\IdempotencyConflictException;

$document = $ecourier->documents()->sendJson(
    Channel::Peppol,
    $invoice,
    idempotencyKey: '55b9bca1-5a24-40b1-afab-ce6f3a5cc6a9',
    idempotencyKeyTtl: 7 * 24 * 60 * 60, // optional: 7 days
);

$document->id;                      // the same ID on every retry with this key
$document->idempotencyKeyExpiresAt; // DateTimeImmutable in UTC
$document->replayed;                // true when the API returned a document it had already accepted
```

If a send times out or fails with a server error, retry the same request with the same key before the key expires. A replay creates no new delivery, webhook or charge. At or after expiry, the same key starts a new send.

- A key lasts 24 hours from acceptance by default. `idempotencyKeyTtl` sets a lifetime in seconds from `86400` (24 hours) to `2592000` (30 days). A retry keeps the original expiry.
- A key is 1 to 255 printable ASCII characters and cannot contain double quotes. The SDK quotes a key that contains a comma. The API rejects an invalid key or TTL with a `BadRequestException`, whose error code is `Api.InvalidIdempotencyKey` or `Api.InvalidIdempotencyKeyTtl`.
- A TTL without a key throws `InvalidArgumentException` before any request is made.
- Reusing a key for a different request throws an `IdempotencyConflictException`. For XML, the bytes and the routing arguments must match exactly.
- If the API refused the send, e.g. with a `ValidationException` or `PaymentRequiredException`, you can fix the problem and reuse the key.

### Get a single document

```php
use Ecourier\Enums\Channel;
use Ecourier\Enums\Direction;
use Ecourier\Enums\DocumentStatus;
use Ecourier\Enums\DocumentType;
use Ecourier\Enums\Mode;
use Ecourier\Enums\SubmissionFormat;

$document = $ecourier->documents()->find('doc_01xyz');

$document->id;               // '01kmkdaf55vrrecfy70180tpr6'
$document->status;           // DocumentStatus::Delivered
$document->channel;          // Channel::NemHandel
$document->mode;             // Mode::Live
$document->direction;        // Direction::Send
$document->type;             // DocumentType::Invoice
$document->submissionFormat; // SubmissionFormat::JSON
$document->sender->scheme;        // IdentifierScheme::DK_CVR
$document->recipient->identifier; // '5790000123456'
$document->company?->name;   // 'Acme Danmark A/S'

// Validation errors and warnings found for the document
if ($document->validation->hasErrors()) {
    foreach ($document->validation->errors as $error) {
        echo "{$error->code}: {$error->message} at {$error->location}";
    }
}
```

### List documents

`list()` returns a lazy paginator of `DocumentListItemData`, newest first. See [Pagination](#pagination) for the full API. Use `find()` to get a document's full details.

### Retrieve document content

Get the raw XML of a delivered document:

```php
$response = $ecourier->documents()->contentAsXml('doc_01xyz');

$xml = $response->body(); // raw XML string
```

### Render a document

Get an HTML or PDF rendering (experimental):

```php
$html = $ecourier->documents()->renderAsHtml('doc_01xyz')->body();
$pdf  = $ecourier->documents()->renderAsPdf('doc_01xyz')->body();

file_put_contents('invoice.pdf', $pdf);
```

Labels are rendered in English by default. Pass a locale to render them in another language:

```php
use Ecourier\Enums\Locale;

$pdf = $ecourier->documents()->renderAsPdf('doc_01xyz', Locale::DA)->body();
```

### Mark a document as delivered

For received documents, mark them as delivered once your application has finished processing them:

```php
$document = $ecourier->documents()->markDelivered('doc_01xyz');

$document->status; // DocumentStatus::Delivered
```

---

## Participants

Participants are how a company registers to send and receive documents on a channel (NemHandel or Peppol).

### List participants

```php
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;

$participants = $ecourier->participants()
    ->list(
        companyId: '0101knwp96k3ggvkra831yrd74zh',
        scheme: IdentifierScheme::GLN,
        channel: Channel::NemHandel,
        perPage: 50,
    );

foreach ($participants->items() as $participant) {
    echo $participant->fullIdentifier;
}
```

### Get a participant

```php
$participant = $ecourier->participants()->find('0101knwp96k3ggvkra831yrd77ghi');

echo $participant->company->name;   // Acme Danmark A/S
echo $participant->fullIdentifier;  // 0088:5790000435944
$participant->mode;                 // Mode::Live
```

`find()` returns a typed `ParticipantData` DTO. If you need the raw `Response` object instead, use `get()`:

```php
$response = $ecourier->participants()->get('0101knwp96k3ggvkra831yrd77ghi');

$response->status(); // 200
$response->json();   // raw array
```

### Create a participant

Leave `identifier` unset (or `null`) when the scheme is `GLN` — a GLN is assigned automatically.

```php
use Ecourier\Data\Requests\CreateParticipantData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;

$participant = $ecourier->participants()->create(new CreateParticipantData(
    companyId: '0101knwp96k3ggvkra831yrd74zh',
    channels: [Channel::NemHandel],
    scheme: IdentifierScheme::DK_CVR,
    identifier: '12345678',
    capabilitySetId: null, // omit or pass null to use the default capability set
));
```

### Update a participant

`channels`, when given, replaces the full set of channels the participant is registered on — channels not listed are removed. Leave it out to keep the current channels. `capabilitySetId` is likewise left out to keep the current capability set, or passed as `null` to reset to the default.

```php
use Ecourier\Data\Requests\UpdateParticipantData;
use Ecourier\Enums\Channel;

$participant = $ecourier->participants()->update(
    participant: '0101knwp96k3ggvkra831yrd77ghi',
    data: new UpdateParticipantData(
        channels: [Channel::NemHandel, Channel::Peppol],
    ),
);
```

### Delete a participant

```php
$response = $ecourier->participants()->delete('0101knwp96k3ggvkra831yrd77ghi');

$response->status(); // 204
```

---

## Lookup

Look up whether a company is reachable on a given channel.

```php
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;

$participant = $ecourier->lookup()->findParticipant(
    channel: Channel::Peppol,
    scheme: IdentifierScheme::GLN,
    participantId: '5790000123456',
);

echo $participant->entityName; // GLN Denmark
echo $participant->mode->value; // Live
echo $participant->orgNo;      // 9999796418186

foreach ($participant->documentTypes as $documentType) {
    echo $documentType->name; // Peppol BIS 3.0
    $documentType->type;      // DocumentType::Invoice

    foreach ($documentType->supportedProfiles() as $profile) {
        echo $profile->name;  // Peppol BIS Billing 3.0
    }
}
```

`findParticipant()` throws a `NotFoundException` when the participant is not registered on the network. A participant can be registered without a business card in the network's directory. Then `entityName`, `registrationDate` and `orgNo` are `null`, and `websites` and `contacts` are empty, but `documentTypes` still lists what it can receive. `orgNo` is also `null` when the business card has none, which is usual on Peppol.

Each document type lists the profiles (processes) the participant accepts it with. `supported` on a profile says whether eCourier can send and receive documents with it, and `supportedProfiles()` returns only those. `type` is `null` for a document type this version of the SDK doesn't know.

The business card also gives `geoInfo`, `additionalInfo`, `websites` and `contacts`, each contact with a `type`, `name`, `phoneNumber` and `email`.

### Identifier schemes

`IdentifierScheme::icd()` returns the ISO 6523 ICD code, which Peppol uses as the identifier `schemeID`, and `fromIcd()`/`tryFromIcd()` convert it back. `Channel::supportedSchemes()` returns the identifier schemes the network can route to:

```php
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;

IdentifierScheme::DK_CVR->icd(); // '0184'
IdentifierScheme::fromIcd('0184'); // IdentifierScheme::DK_CVR
IdentifierScheme::tryFromIcd('0000'); // null

in_array(IdentifierScheme::NO_ORG, Channel::NemHandel->supportedSchemes(), true); // false
```

---

## Webhooks

eCourier sends webhooks for document lifecycle events. Parse the raw request body with `WebhookEventFactory` to get a typed event DTO — no need to know the event type up front.

```php
use Ecourier\Data\Responses\Webhook\WebhookEventFactory;
use Ecourier\Data\Responses\Webhook\WebhookSignature;

$body = $request->getContent(); // the raw, unparsed body

if (! WebhookSignature::verify($body, $request->header(WebhookSignature::HEADER), $webhookSecret)) {
    abort(401);
}

$event = WebhookEventFactory::fromRequestBody($body);
```

Always verify the signature against the body exactly as received, before decoding it.

Without a framework request object, `verifyCurrentRequest()` reads the current request for you:

```php
if (! WebhookSignature::verifyCurrentRequest($webhookSecret)) {
    http_response_code(401);
    exit;
}

$event = WebhookEventFactory::fromRequestBody(file_get_contents('php://input'));
```

If your framework has already consumed the body (so `php://input` can't be re-read), pass it explicitly: `WebhookSignature::verifyCurrentRequest($webhookSecret, $body)`.

`fromArray()` is also available if you've already decoded the JSON body yourself.

Every event type maps to a subclass of the abstract `WebhookEvent`. Document events (`Document.Send.Created`, `Document.Send.Delivered`, `Document.Send.Failed`, `Document.Receive.Created`, `Document.Receive.Ready`, `Document.Receive.Delivered`) map to `DocumentWebhook`, which carries the same `DocumentData` DTO used by [`documents()->find()`](#get-a-single-document):

```php
use Ecourier\Data\Responses\Webhook\DocumentWebhook;
use Ecourier\Enums\WebhookEventType;

if ($event instanceof DocumentWebhook) {
    $event->event;                      // WebhookEventType::DocumentSendDelivered
    echo $event->eventId;               // evt_01hxyz
    echo $event->occurredAt->format(DATE_ATOM);
    echo $event->document->id;          // 01kmkdaf55vrrecfy70180tpr6
    echo $event->document->status?->value; // Delivered
}

if ($event->event === WebhookEventType::DocumentReceiveCreated) {
    // a new inbound document has arrived
}
```

An unknown `event` value, or a body that is not a JSON object, throws `InvalidArgumentException`; malformed JSON throws `JsonException`. A missing or wrong-typed field throws an [`UnexpectedResponseException`](#failures-without-an-error-response).

`companyId` is `null` when the company has been deleted.

---

## Pagination

Every `list()` method fetches 25 items per page unless you pass `perPage`. The API allows up to 100.

Each `list()` returns a lazy paginator (`DocumentsPaginator`, `CompaniesPaginator` or `ParticipantsPaginator`) that fetches pages as you consume items.

### Iterating all pages

`items()` is typed for static analysis: PHPStan and Psalm know `documents()->list()->items()` yields `DocumentListItemData`, `companies()->list()->items()` yields `CompanyListItemData` and `participants()->list()->items()` yields `ParticipantData`.

```php
foreach ($ecourier->documents()->list()->items() as $document) {
    echo $document->id;
}
```

### LazyCollection

`collect()` wraps the paginator in a `LazyCollection`, giving you the full collection API without loading everything into memory. It needs `illuminate/collections`, which every Laravel application already has; outside Laravel, install it with `composer require illuminate/collections` or use `items()`.

```php
$ecourier->documents()->list(perPage: 50)
    ->collect()
    ->each(function (DocumentListItemData $document) {
        // processed one at a time, page by page
    });

// Chain collection methods — pages are fetched as items are consumed
$ecourier->documents()->list()
    ->collect()
    ->filter(fn ($doc) => $doc->company?->name === 'Acme Danmark A/S')
    ->each(fn ($doc) => ProcessDocument::dispatch($doc));
```

### First page only

Use `setMaxPages(1)` to stop after a single page. Exactly one HTTP request is made:

```php
$documents = $ecourier->documents()
    ->list(perPage: 25)
    ->setMaxPages(1)
    ->items();
```

### A specific page

Combine `setStartPage()` and `setMaxPages()` to jump to any page:

```php
$documents = $ecourier->documents()
    ->list(perPage: 25)
    ->setStartPage(3)
    ->setMaxPages(1)
    ->items();
```

### Filtering

Only matching documents are returned:

```php
use Ecourier\Enums\DocumentStatus;
use Ecourier\Enums\Channel;
use Ecourier\Enums\Direction;

$documents = $ecourier->documents()->list(
    status:    DocumentStatus::Delivered,
    channel:   Channel::Peppol,
    companyId: '0101knwp96k3ggvkra831yrd74zh',
    direction: Direction::Send,
    perPage:   50,
);

foreach ($documents->items() as $document) {
    // ...
}
```

---

## Exception Handling

The SDK throws a typed exception for every error response from the API — no checking status codes manually.

| Exception | When |
|---|---|
| `BadRequestException` | The request cannot be carried out as sent, e.g. an unknown filter, XML that is not well-formed, or a sender that is not one of your participants |
| `AuthenticationException` | Invalid or missing API key |
| `PaymentRequiredException` | Insufficient balance to send the document |
| `ForbiddenException` | The API key is not allowed to do this, or the team is suspended from live mode |
| `NotFoundException` | Resource does not exist |
| `GoneException` | The document content has expired |
| `ValidationException` | Invalid request payload, or a request the API refuses, such as deleting a company that still has participants |
| `IdempotencyConflictException` | The idempotency key of a send was already used for a different request. Extends `ValidationException` |
| `FailedDependencyException` | An upstream registry or network lookup failed |
| `RateLimitExceededException` | The team sent more requests than its rate limit allows |
| `EcourierException` | Any other error, such as a server error or a non-JSON response like a proxy's 502 page |

All exceptions extend `EcourierException`, so you can catch broadly or narrowly, and `getResponse()` gives you the HTTP response, including its status code. An ID or lookup identifier that is empty, `.` or `..` throws `InvalidArgumentException` before any request is made.

```php
use Ecourier\Exceptions\AuthenticationException;
use Ecourier\Exceptions\EcourierException;
use Ecourier\Exceptions\NotFoundException;
use Ecourier\Exceptions\ValidationException;

try {
    $document = $ecourier->documents()->find('doc_missing');
} catch (NotFoundException $e) {
    echo $e->getMessage();
} catch (ValidationException $e) {
    foreach ($e->getErrors() as $field => $messages) {
        echo "{$field}: " . implode(', ', $messages) . PHP_EOL;
    }
} catch (AuthenticationException $e) {
    // bad API key
} catch (EcourierException $e) {
    $e->getResponse()->status();
}
```

`getErrors()` is empty when the API rejects a request for a reason that is not tied to a field.

Some errors carry a machine-readable code, so you can tell them apart without parsing the message. `getErrorCode()` returns it, or `null` when the error has none:

```php
use Ecourier\Exceptions\PaymentRequiredException;

try {
    $ecourier->documents()->sendJson(Channel::Peppol, $invoice);
} catch (PaymentRequiredException $e) {
    $e->getErrorCode(); // 'Billing.InsufficientBalance'
}
```

The response from `getResponse()` holds the request that was sent, but its `Authorization` header shows the API key masked, as in `Bearer pk_live_…a1b2`. You can dump or log exceptions and responses, including the raw response from `get()`, without writing out the key.

The connector keeps the key out of `print_r()`, `var_dump()` and `dump()` too, and cannot be serialized. To use the SDK from a queued job, create the connector inside the job instead of passing it in.

A `Saloon\Exceptions\Request\FatalRequestException`, thrown when the API cannot be reached at all, comes from Saloon and still holds the unmasked request.

### Rate limiting

The API limits how many requests a team can make per minute. Above the limit it answers with a `RateLimitExceededException`, whose error code is `Api.RateLimitExceeded`. The exception reads the rate limit headers of the response, and each method returns `null` when its header is missing:

```php
use Ecourier\Exceptions\RateLimitExceededException;

try {
    $company = $ecourier->companies()->find('comp_01abc');
} catch (RateLimitExceededException $e) {
    $e->getRetryAfter(); // 42, the seconds to wait before trying again
    $e->getLimit();      // 300, the requests allowed per minute
    $e->getRemaining();  // 0, the requests left in the current minute
    $e->getResetsAt();   // DateTimeImmutable, when the limit resets
}
```

The SDK does not retry for you. Wait `getRetryAfter()` seconds before sending the request again.

### Failures without an error response

Two kinds of failure are not an `EcourierException`, because the API did not answer with an error:

| Exception | When |
|---|---|
| `Saloon\Exceptions\Request\FatalRequestException` | The request got no response, e.g. a connection failure or a timeout |
| `UnexpectedResponseException` | The request succeeded, but the response does not have the shape this version of the SDK expects |

`UnexpectedResponseException` extends `UnexpectedValueException`. It is thrown as is when the response body is not a JSON object, and has two subclasses with `$dataClass` and `$field` properties:

- `MissingResponseFieldException`: a required field is missing.
- `InvalidResponseFieldException`: a field has the wrong type, e.g. a number where a string is expected.

```php
use Ecourier\Exceptions\EcourierException;
use Ecourier\Exceptions\UnexpectedResponseException;
use Saloon\Exceptions\Request\FatalRequestException;

try {
    $document = $ecourier->documents()->find($id);
} catch (EcourierException $e) {
    // the API answered with an error
} catch (FatalRequestException $e) {
    // no answer from the API
} catch (UnexpectedResponseException $e) {
    // the answer is not what this version of the SDK expects
}
```

An unknown `Channel`, `Mode` or `Direction` value in a response throws PHP's `ValueError`.

---

## Testing & Mocking

The SDK is built on Saloon, which ships with a first-class mock client. No HTTP requests are made in your tests.

### Mocking a response

A mocked response must contain every field the data object requires, or parsing throws a `MissingResponseFieldException`. The easiest way is to save a real API response as a JSON fixture:

```php
use Ecourier\EcourierConnector;
use Ecourier\Enums\Direction;
use Ecourier\Enums\DocumentStatus;
use Ecourier\Requests\Documents\GetDocumentRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

$mockClient = new MockClient([
    GetDocumentRequest::class => MockResponse::make(
        body: json_decode(file_get_contents(__DIR__ . '/fixtures/document.json'), true),
        status: 200,
    ),
]);

$ecourier = new EcourierConnector(apiKey: 'pk_test_fake');
$ecourier->withMockClient($mockClient);

$document = $ecourier->documents()->find('doc_01xyz');

expect($document->status)->toBe(DocumentStatus::Delivered);
expect($document->direction)->toBe(Direction::Send);
```

### Asserting requests were sent

```php
use Ecourier\Requests\Documents\SendDocumentAsJsonRequest;

$mockClient->assertSent(GetDocumentRequest::class);
$mockClient->assertNotSent(SendDocumentAsJsonRequest::class);
$mockClient->assertSentCount(1);
```

### Mocking exceptions

```php
use Ecourier\Requests\Companies\GetCompanyRequest;

$mockClient = new MockClient([
    GetCompanyRequest::class => MockResponse::make(
        body: ['message' => 'Not found.'],
        status: 404,
    ),
]);

$ecourier->withMockClient($mockClient);

// Throws NotFoundException
$ecourier->companies()->find('comp_missing');
```

---

## Advanced Usage

### Accessing the raw Saloon response

Each `find()` has a companion, `get()`, that returns the raw `Saloon\Http\Response` instead of a DTO. `lookup()->get()` does the same for `findParticipant()`:

```php
$response = $ecourier->companies()->get('comp_01abc');

$response->status();    // 200
$response->headers();   // response headers
$response->body();      // raw body string
$response->json();      // decoded array
```

### Sending requests directly

If you need to bypass the resource layer entirely:

```php
use Ecourier\Requests\Documents\GetDocumentRequest;

$response = $ecourier->send(new GetDocumentRequest('doc_01xyz'));
```

---

## Running Tests

```bash
composer test
```

Code style:

```bash
vendor/bin/pint --test  # check
vendor/bin/pint         # fix
```

Static analysis:

```bash
composer analyse
```

---

## Credits

- [Bart Potmalnik](https://github.com/bpotmalnik) — original author
- [All Contributors](https://github.com/utecca/ecourier-php-sdk/graphs/contributors)

## License

MIT — see [LICENSE](LICENSE).
