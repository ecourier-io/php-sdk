<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use Ecourier\Data\Responses\Concerns\ParsesResponseData;
use Ecourier\Enums\Channel;
use Ecourier\Enums\Mode;
use Ecourier\Exceptions\InvalidResponseFieldException;

/**
 * A participant as found on a network: its business card from the network's directory, and the document types and
 * profiles it has registered. A participant can be registered without a business card, and then the business card
 * fields are null or empty.
 */
final readonly class ParticipantLookupData
{
    use ParsesResponseData;

    /**
     * @param ?string $entityName The registered legal name. Null when the participant has no business card.
     * @param ?string $country The ISO 3166-1 alpha-2 country code, when known.
     * @param ?string $registrationDate The date the participant was registered, as YYYY-MM-DD. Null when the participant has no business card.
     * @param ?string $orgNo The organisation registration number, when the business card has one. Peppol business cards usually don't.
     * @param string $registryUrl Link to details of the participant in the network's directory or registry.
     * @param list<string> $websites
     * @param list<ParticipantLookupContactData> $contacts
     * @param list<ParticipantLookupDocumentTypeData> $documentTypes The document types the participant has registered, each with the profiles it accepts them with.
     */
    public function __construct(
        public Channel $channel,
        public Mode $mode,
        public ?string $entityName,
        public ?string $country,
        public ?string $registrationDate,
        public ?string $orgNo,
        public string $registryUrl,
        public ?string $geoInfo = null,
        public ?string $additionalInfo = null,
        public array $websites = [],
        public array $contacts = [],
        public array $documentTypes = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            channel: self::requiredEnum($data, 'channel', Channel::class),
            mode: self::requiredEnum($data, 'mode', Mode::class),
            entityName: self::optionalString($data, 'entityName'),
            country: self::optionalString($data, 'country'),
            registrationDate: self::optionalString($data, 'registrationDate'),
            orgNo: self::optionalString($data, 'orgNo'),
            registryUrl: self::string($data, 'registryUrl'),
            geoInfo: self::optionalString($data, 'geoInfo'),
            additionalInfo: self::optionalString($data, 'additionalInfo'),
            websites: self::strings($data, 'websites'),
            contacts: array_map(fn(array $contact) => ParticipantLookupContactData::fromArray($contact), self::objects($data, 'contacts')),
            documentTypes: array_map(fn(array $type) => ParticipantLookupDocumentTypeData::fromArray($type), self::objects($data, 'documentTypes')),
        );
    }

    /**
     * @return list<string>
     */
    private static function strings(array $data, string $key): array
    {
        $strings = [];

        foreach (self::list($data, $key) as $value) {
            if (! is_string($value)) {
                throw new InvalidResponseFieldException(self::class, $key, 'a list of strings', $value);
            }

            $strings[] = $value;
        }

        return $strings;
    }
}
