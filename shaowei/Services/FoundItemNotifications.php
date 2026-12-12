<?php
// Module owner: Ng Shao Wei.
declare(strict_types=1);

namespace App\Services;

use App\Integrations\LostItemApiClient;
use App\Models\FoundItem;
use App\Strategies\AttributeMatchingStrategy;
use Shared\NotificationPublisher;
use Shared\Settings;

final class FoundItemNotifications
{
    public static function changed(array $item, string $event): void
    {
        if (!Settings::enabled()) {
            return;
        }
        try {
            NotificationPublisher::send(
                str_starts_with($event, 'unclaimed.') ? 'unclaimed_items' : 'found_items',
                $event, 'found_item', (string) $item['id'], (string) $item['version'],
            );
            if (!str_starts_with($event, 'unclaimed.')) {
                self::checkOverdue($item);
                self::checkMatches($item);
            }
        } catch (\Throwable) {
            error_log('TULFMS could not process a found-item notification.');
        }
    }

    public static function checkOverdue(array $item): bool
    {
        if (!(new FoundItem($item))->toArray()['overdue']) {
            return true;
        }
        return NotificationPublisher::send(
            'unclaimed_items', 'unclaimed.retention_due', 'found_item', (string) $item['id'],
            $item['retain_until'],
        );
    }

    public static function checkMatches(array $item, ?array $reports = null): bool
    {
        if ($item['status'] !== 'available' || (!empty($item['lost_report_id']) && empty($item['public_release']))) {
            return true;
        }
        $success = true;
        $linkedReportId = (string) ($item['lost_report_id'] ?? '');
        if ($linkedReportId !== '') {
            $success = NotificationPublisher::send(
                'matching', 'matching.potential_match', 'lost_report', $linkedReportId, (string) $item['id'],
            );
        }
        $matcher = new ItemMatchingService(new AttributeMatchingStrategy());
        foreach ($matcher->match($item, $reports ?? (new LostItemApiClient())->getReports()) as $match) {
            $reportId = (string) $match['report']['id'];
            if ($reportId !== $linkedReportId && !NotificationPublisher::send(
                'matching', 'matching.potential_match', 'lost_report', $reportId, (string) $item['id'],
            )) {
                $success = false;
            }
        }
        return $success;
    }
}
