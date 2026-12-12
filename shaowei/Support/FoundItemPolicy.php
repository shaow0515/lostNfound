<?php
// Module owner: Ng Shao Wei.

namespace App\Policies;

class FoundItemPolicy
{
    public function manage(array $actor, array $item): bool
    {
        return $actor['role'] === 'admin' ||
            (string) $item['owner_id'] === (string) $actor['id'];
    }

    public function amend(array $actor, array $item): bool
    {
        return $this->administer($actor) || ($this->manage($actor, $item)
            && (empty($item['community_submission']) || empty($item['received_at'])));
    }

    public function edit(array $actor, array $item): bool
    {
        return $this->administer($actor)
            || ($this->manage($actor, $item) && empty($item['received_at']));
    }

    public function administer(array $actor): bool
    {
        return $actor['role'] === 'admin';
    }
}
