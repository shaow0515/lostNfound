<?php
// Module owner: Ng Shao Wei. Strategy context, switchable at runtime.
namespace App\Services;
use App\Strategies\MatchingStrategy;

class ItemMatchingService
{
    public function __construct(private MatchingStrategy $strategy) {}
    public function setStrategy(MatchingStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }
    public function match(array $item, array $reports): array
    {
        if ($item['status'] !== 'available') {
            return [];
        }
        $matches = [];
        foreach ($reports as $report) {
            $match = $this->strategy->compare($item, $report);
            if ($match !== null) {
                $matches[] = $match;
            }
        }
        usort($matches, fn($a, $b) => $b['score'] <=> $a['score']);
        return $matches;
    }
}
