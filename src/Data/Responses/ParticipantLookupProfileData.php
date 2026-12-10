<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use Ecourier\Data\Responses\Concerns\ParsesResponseData;
use Ecourier\Exceptions\InvalidResponseFieldException;

/**
 * A profile (process) a participant accepts a document type with.
 */
final readonly class ParticipantLookupProfileData
{
    use ParsesResponseData;

    /**
     * @param string $id The process identifier, e.g. "urn:fdc:peppol.eu:2017:poacc:billing:01:1.0".
     * @param ?string $name The profile's name, when eCourier recognises it.
     * @param bool $supported Whether eCourier can send and receive documents with this profile.
     */
    public function __construct(
        public string $id,
        public ?string $name,
        public bool $supported,
    ) {}

    public static function fromArray(array $data): self
    {
        $supported = self::required($data, 'supported');

        if (! is_bool($supported)) {
            throw new InvalidResponseFieldException(self::class, 'supported', 'a boolean', $supported);
        }

        return new self(
            id: self::string($data, 'id'),
            name: self::optionalString($data, 'name'),
            supported: $supported,
        );
    }
}
