<?php

declare(strict_types=1);

namespace Ecourier\Data\Responses;

use Ecourier\Data\Responses\Concerns\ParsesResponseData;

final readonly class DocumentListUblData
{
    use ParsesResponseData;

    public function __construct(
        public ?string $id,
        public ?string $uuid,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: self::optionalString($data, 'id'),
            uuid: self::optionalString($data, 'uuid'),
        );
    }
}
