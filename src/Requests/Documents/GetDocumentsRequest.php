<?php

declare(strict_types=1);

namespace Ecourier\Requests\Documents;

use BackedEnum;
use DateTimeImmutable;
use DateTimeZone;
use Ecourier\Enums\Channel;
use Ecourier\Enums\Direction;
use Ecourier\Enums\DocumentStatus;
use Ecourier\Enums\DocumentType;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\PaginationPlugin\Contracts\Paginatable;

class GetDocumentsRequest extends Request implements Paginatable
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly DocumentStatus|array|null $status = null,
        private readonly Channel|array|null $channel = null,
        private readonly string|array|null $companyId = null,
        private readonly Direction|array|null $direction = null,
        private readonly int $perPage = 25,
        private readonly DocumentType|array|null $type = null,
        private readonly string|array|null $ublId = null,
        private readonly string|array|null $ublUuid = null,
        private readonly ?DateTimeImmutable $createdFrom = null,
        private readonly ?DateTimeImmutable $createdTo = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/documents';
    }

    protected function defaultQuery(): array
    {
        $query = ['per_page' => $this->perPage];

        $filter = array_filter([
            'channel' => $this->values($this->channel),
            'company_id' => $this->values($this->companyId),
            'direction' => $this->values($this->direction),
            'type' => $this->values($this->type),
            'ubl_id' => $this->values($this->ublId),
            'ubl_uuid' => $this->values($this->ublUuid),
            'created_from' => $this->timestamp($this->createdFrom),
            'created_to' => $this->timestamp($this->createdTo),
            'status' => $this->values($this->status),
        ], fn($v) => $v !== null);

        if (!empty($filter)) {
            $query['filter'] = $filter;
        }

        return $query;
    }

    private function timestamp(?DateTimeImmutable $time): ?string
    {
        if ($time === null) {
            return null;
        }

        $utc = $time->setTimezone(new DateTimeZone('UTC'));

        return rtrim(rtrim($utc->format('Y-m-d\TH:i:s.u'), '0'), '.') . 'Z';
    }

    private function values(BackedEnum|string|array|null $values): ?array
    {
        if ($values === null || $values === []) {
            return null;
        }

        return array_map(
            fn(BackedEnum|string $value) => $value instanceof BackedEnum ? $value->value : $value,
            is_array($values) ? $values : [$values],
        );
    }
}
