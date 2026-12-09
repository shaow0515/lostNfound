<?php
// Module owner: Ng Shao Wei. Encapsulated domain object; persistence is deferred.
namespace App\Models;

use Carbon\CarbonImmutable;

class FoundItem
{
    private array $attributes;

    public function __construct(array $attributes)
    {
        $this->attributes = $attributes;
    }

    public function getId(): string
    {
        return $this->attributes['id'];
    }

    public function isUnclaimed(): bool
    {
        return $this->attributes['status'] === 'available';
    }

    public function toArray(): array
    {
        $data = $this->attributes;
        $found = CarbonImmutable::parse(
            $data['found_date'],
        )->startOfDay();
        $due = CarbonImmutable::parse(
            $data['retain_until'],
        )->startOfDay();
        $today = CarbonImmutable::today();
        $data['days_held'] = (int) $found->diffInDays($today);
        $data['days_remaining'] = (int) $today->diffInDays($due, false);
        $data['overdue'] =
            $this->isUnclaimed() && $today->greaterThan($due);
        return $data;
    }
}
