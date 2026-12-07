<?php
// Module owner: Ng Shao Wei. Strategy interface from Practical 3 Part C.
namespace App\Strategies;
interface MatchingStrategy
{
    public function compare(array $found, array $lost): ?array;
}
