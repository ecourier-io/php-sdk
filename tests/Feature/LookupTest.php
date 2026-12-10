<?php

declare(strict_types=1);

use Ecourier\Data\Responses\ParticipantLookupData;
use Ecourier\Enums\DocumentType;
use Ecourier\Exceptions\InvalidResponseFieldException;
use Ecourier\Exceptions\MissingResponseFieldException;
use Ecourier\EcourierConnector;
use Ecourier\Enums\Channel;
use Ecourier\Enums\IdentifierScheme;
use Ecourier\Enums\Mode;
use Ecourier\Requests\Lookup\GetParticipantRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('can look up a participant', function () {
    $mockClient = new MockClient([
        GetParticipantRequest::class => MockResponse::make(
            body: file_get_contents(__DIR__ . '/../Fixtures/lookup-participant.json'),
            status: 200,
            headers: ['Content-Type' => 'application/json'],
        ),
    ]);

    $connector = new EcourierConnector(apiKey: 'pk_test_fake');
    $connector->withMockClient($mockClient);

    $participant = $connector->lookup()->findParticipant(
        channel: Channel::Peppol,
        scheme: IdentifierScheme::GLN,
        participantId: '5790000123456',
    );

    expect($participant)->toBeInstanceOf(ParticipantLookupData::class);
    expect($participant->channel)->toBe(Channel::Peppol);
    expect($participant->mode)->toBe(Mode::Live);
    expect($participant->entityName)->toBe('GLN Denmark');
    expect($participant->orgNo)->toBe('9999796418186');
    expect($participant->geoInfo)->toBe('Copenhagen');
    expect($participant->additionalInfo)->toBeNull();
    expect($participant->websites)->toBe(['https://www.gs1.dk']);

    expect($participant->contacts)->toHaveCount(1);
    expect($participant->contacts[0]->type)->toBe('Support');
    expect($participant->contacts[0]->name)->toBe('GS1 Denmark');
    expect($participant->contacts[0]->phoneNumber)->toBe('+45 39 27 85 27');
    expect($participant->contacts[0]->email)->toBe('info@gs1.dk');

    expect($participant->documentTypes)->toHaveCount(2);

    $invoice = $participant->documentTypes[0];
    expect($invoice->type)->toBe(DocumentType::Invoice);
    expect($invoice->name)->toBe('Peppol BIS 3.0');
    expect($invoice->id)->toStartWith('busdox-docid-qns::urn:oasis:names:specification:ubl:schema:xsd:Invoice-2::Invoice##');
    expect($invoice->profiles)->toHaveCount(2);
    expect($invoice->profiles[0]->id)->toBe('urn:fdc:peppol.eu:2017:poacc:billing:01:1.0');
    expect($invoice->profiles[0]->name)->toBe('Peppol BIS Billing 3.0');
    expect($invoice->profiles[0]->supported)->toBeTrue();
    expect($invoice->profiles[1]->name)->toBeNull();
    expect($invoice->profiles[1]->supported)->toBeFalse();
    expect($invoice->supportedProfiles())->toBe([$invoice->profiles[0]]);

    // A document type this version of the SDK doesn't know becomes null
    expect($participant->documentTypes[1]->type)->toBeNull();
    expect($participant->documentTypes[1]->name)->toBe('End User Statistics Report');
    expect($participant->documentTypes[1]->supportedProfiles())->toBe([]);
});

it('maps a participant without a business card', function () {
    $participant = ParticipantLookupData::fromArray([
        'channel' => 'Peppol',
        'mode' => 'Live',
        'entityName' => null,
        'country' => null,
        'registrationDate' => null,
        'orgNo' => null,
        'registryUrl' => 'https://peppol.helger.com/public/locale-en_US/menuitem-tools-participant',
        'geoInfo' => null,
        'additionalInfo' => null,
        'websites' => [],
        'contacts' => [],
        'documentTypes' => [
            [
                'id' => 'busdox-docid-qns::urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2::CreditNote##urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0::2.1',
                'type' => 'CreditNote',
                'name' => 'Peppol BIS 3.0',
                'profiles' => [['id' => 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0', 'name' => 'Peppol BIS Billing 3.0', 'supported' => true]],
            ],
        ],
    ]);

    expect($participant->entityName)->toBeNull();
    expect($participant->registrationDate)->toBeNull();
    expect($participant->orgNo)->toBeNull();
    expect($participant->websites)->toBe([]);
    expect($participant->contacts)->toBe([]);
    expect($participant->documentTypes[0]->type)->toBe(DocumentType::CreditNote);
});

it('rejects a lookup response with malformed new fields', function (array $fields, string $exception) {
    expect(fn() => ParticipantLookupData::fromArray([
        'channel' => 'Peppol',
        'mode' => 'Live',
        'registryUrl' => 'https://directory.peppol.eu',
        ...$fields,
    ]))->toThrow($exception);
})->with([
    'a website that is not a string' => [['websites' => [123]], InvalidResponseFieldException::class],
    'a contact that is not an object' => [['contacts' => ['nope']], InvalidResponseFieldException::class],
    'a profile without supported' => [['documentTypes' => [['id' => 'x', 'profiles' => [['id' => 'y']]]]], MissingResponseFieldException::class],
    'a supported that is not a boolean' => [['documentTypes' => [['id' => 'x', 'profiles' => [['id' => 'y', 'supported' => 'yes']]]]], InvalidResponseFieldException::class],
    'a document type without an id' => [['documentTypes' => [['type' => 'Invoice']]], MissingResponseFieldException::class],
]);

it('maps the lookup response from the api schema', function () {
    $participant = ParticipantLookupData::fromArray([
        'channel' => 'Peppol',
        'mode' => 'Live',
        'entityName' => 'GLN Denmark',
        'country' => 'DK',
        'registrationDate' => '2024-01-01',
        'orgNo' => '9999796418186',
        'registryUrl' => 'https://directory.peppol.eu/public/locale-en_US/menuitem-search',
    ]);

    expect($participant->channel)->toBe(Channel::Peppol);
    expect($participant->mode)->toBe(Mode::Live);
    expect($participant->entityName)->toBe('GLN Denmark');
    expect($participant->orgNo)->toBe('9999796418186');
});

it('maps a lookup response with no known country to null', function () {
    $participant = ParticipantLookupData::fromArray([
        'channel' => 'Peppol',
        'mode' => 'Live',
        'entityName' => 'Unknown Registry Co',
        'country' => null,
        'registrationDate' => '2024-01-01',
        'orgNo' => '123456789',
        'registryUrl' => 'https://directory.peppol.eu/public/locale-en_US/menuitem-search',
    ]);

    expect($participant->country)->toBeNull();
});

it('builds the correct lookup endpoint', function () {
    $request = new GetParticipantRequest(
        channel: Channel::NemHandel,
        scheme: IdentifierScheme::DK_CVR,
        participantId: '12345678',
    );

    expect($request->resolveEndpoint())->toBe('/lookup/participants/NemHandel/DK:CVR/12345678');
});
