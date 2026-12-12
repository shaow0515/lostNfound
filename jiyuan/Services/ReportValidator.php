<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\Services;

use Shared\DateWindow;

class ReportValidator
{
    public const CATEGORIES = ['Electronics', 'Wallet & Cards', 'Keys', 'Bags', 'Books & Stationery', 'Clothing', 'Other'];

    public function validate(array $input, ?string $savedLostDate = null): array
    {
        $data = [];
        $errors = [];
        foreach (['title', 'category', 'description', 'location', 'lost_date'] as $field) {
            $data[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
        }
        foreach (['title' => [3, 120], 'description' => [10, 2000], 'location' => [3, 160]] as $field => [$min, $max]) {
            $len = mb_strlen($data[$field]);
            if ($len < $min || $len > $max || !mb_check_encoding($data[$field], 'UTF-8')) {
                $errors[$field] = ucfirst($field) . " must contain {$min}–{$max} characters.";
            }
        }
        if (!in_array($data['category'], self::CATEGORIES, true)) {
            $errors['category'] = 'Choose a valid item category.';
        }
        if ($savedLostDate !== null && $savedLostDate < DateWindow::earliest()->format('Y-m-d') && $data['lost_date'] === '') {
            $data['lost_date'] = $savedLostDate;
        }
        if ($data['lost_date'] !== $savedLostDate && !DateWindow::containsRecentDate($data['lost_date'])) {
            $errors['lost_date'] = 'Choose a lost date within the last ' . DateWindow::DAYS . ' days.';
        }
        return [$data, $errors];
    }
}
