<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use Ecourier\Data\Responses\Concerns\ParsesResponseData;

/**
 * A contact from a participant's business card. Every field is free text, and null when not given.
 */
final readonly class ParticipantLookupContactData
{
    use ParsesResponseData;

    public function __construct(
        public ?string $type,
        public ?string $name,
        public ?string $phoneNumber,
        public ?string $email,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            type: self::optionalString($data, 'type'),
            name: self::optionalString($data, 'name'),
            phoneNumber: self::optionalString($data, 'phoneNumber'),
            email: self::optionalString($data, 'email'),
        );
    }
}
