<?php
// Module owner: Ng Shao Wei.

namespace App\Strategies;
interface MatchingStrategy
{
    public function compare(array $found, array $lost): ?array;
}
