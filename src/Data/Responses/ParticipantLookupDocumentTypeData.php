<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use Ecourier\Data\Responses\Concerns\ParsesResponseData;
use Ecourier\Enums\DocumentType;

/**
 * A document type a participant has registered on the network.
 */
final readonly class ParticipantLookupDocumentTypeData
{
    use ParsesResponseData;

    /**
     * @param string $id The document type identifier, e.g. "busdox-docid-qns::urn:oasis:names:specification:ubl:schema:xsd:Invoice-2::Invoice##…::2.1".
     * @param ?DocumentType $type The kind of document. `Other` when eCourier doesn't know it, and null when this version of the SDK doesn't.
     * @param ?string $name A readable name, e.g. "Peppol BIS 3.0", when one can be worked out.
     * @param list<ParticipantLookupProfileData> $profiles The profiles (processes) the participant accepts this document type with.
     */
    public function __construct(
        public string $id,
        public ?DocumentType $type,
        public ?string $name,
        public array $profiles = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: self::string($data, 'id'),
            type: self::enum(DocumentType::class, self::optional($data, 'type')),
            name: self::optionalString($data, 'name'),
            profiles: array_map(fn(array $profile) => ParticipantLookupProfileData::fromArray($profile), self::objects($data, 'profiles')),
        );
    }

    /**
     * The profiles eCourier can send and receive this document type with.
     *
     * @return list<ParticipantLookupProfileData>
     */
    public function supportedProfiles(): array
    {
        return array_values(array_filter($this->profiles, fn(ParticipantLookupProfileData $profile) => $profile->supported));
    }
}
