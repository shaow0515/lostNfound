<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\States;

use App\Models\LostReport;

interface ReportState
{
    public function canEdit(): bool;
    public function withdraw(LostReport $report): void;
}
