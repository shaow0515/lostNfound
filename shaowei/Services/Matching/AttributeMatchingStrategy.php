<?php
// Module owner: Ng Shao Wei. Deterministic comparison, not an ownership decision.
namespace App\Strategies;
use Carbon\CarbonImmutable;

class AttributeMatchingStrategy implements MatchingStrategy
{
    public function __construct(private bool $strict = false) {}

    public function compare(array $found, array $lost): ?array
    {
        $days = CarbonImmutable::parse($lost['lost_date'])->diffInDays(
            CarbonImmutable::parse($found['found_date']),
            false,
        );
        if ($days < 0 || $days > 90) {
            return null;
        }
        $category = static fn(string $value): string => $value ===
            'Accessories' && \Shared\Settings::enabled()
            ? 'Other'
            : $value;
        if (
            strcasecmp(
                $category($found['category']),
                $category($lost['category']),
            ) !== 0
        ) {
            return null;
        }
        $hasColour =
            !empty($found['colour']) && !empty($lost['colour']);
        $sameColour =
            $hasColour &&
            strcasecmp(
                trim($found['colour']),
                trim($lost['colour']),
            ) === 0;
        $campusLocation = trim($found['location']);
        $samePlace =
            strcasecmp($campusLocation, trim($lost['location'])) === 0;
        if (
            !$samePlace &&
            $campusLocation !== 'Other' &&
            \Shared\Settings::enabled()
        ) {
            $samePlace =
                preg_match(
                    '~\b' . preg_quote($campusLocation, '~') . '\b~iu',
                    $lost['location'],
                ) === 1;
        }
        $reasons = ['Same category'];
        $score = 35;
        if ($sameColour) {
            $score += 20;
            $reasons[] = 'Same colour';
        }
        if ($samePlace) {
            $score += 25;
            $reasons[] = 'Same campus location';
        }
        $words = function (string $text) {
            return array_values(
                array_unique(
                    array_filter(
                        preg_split('/[^a-z0-9]+/', strtolower($text)),
                        fn($w) => strlen($w) >= 4 &&
                            !in_array(
                                $w,
                                [
                                    'with',
                                    'from',
                                    'lost',
                                    'found',
                                    'item',
                                    'that',
                                    'this',
                                ],
                                true,
                            ),
                    ),
                ),
            );
        };
        $shared = array_intersect(
            $words($found['name'] . ' ' . $found['description']),
            $words($lost['name'] . ' ' . $lost['description']),
        );
        $strictEvidence =
            $sameColour ||
            (!$hasColour &&
                \Shared\Settings::enabled() &&
                $shared !== []);
        if (
            $this->strict &&
            (!$strictEvidence || !$samePlace || $days > 7)
        ) {
            return null;
        }
        if (count($shared) > 0) {
            $score += min(10, count($shared) * 5);
            $reasons[] =
                'Shared description: ' .
                implode(', ', array_slice($shared, 0, 3));
        }
        if ($days <= 7) {
            $score += 10;
            $reasons[] = 'Lost within 7 days before discovery';
        }
        if (!$sameColour && !$samePlace && count($shared) === 0) {
            return null;
        }
        return [
            'report' => $lost,
            'score' => min(100, $score),
            'reasons' => $reasons,
        ];
    }
}
