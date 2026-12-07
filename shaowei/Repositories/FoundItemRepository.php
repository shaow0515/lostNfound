<?php
// Module owner: Ng Shao Wei. Swap this binding for an ORM repository in the database phase.
namespace App\Repositories;

interface FoundItemRepository
{
    public function all(): array;
    public function find(string $id): array;
    public function insert(array $item): array;
    public function update(
        string $id,
        int $version,
        callable $change,
    ): array;
}
