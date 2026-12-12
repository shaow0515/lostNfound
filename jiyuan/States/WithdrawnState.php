<?php
// Module owner: Yang Ji Yuan.
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
declare(strict_types=1);
namespace App\States;

use App\Core\HttpException;
use App\Models\LostReport;

class WithdrawnState implements ReportState
{
    public function canEdit(): bool { return false; }

    public function withdraw(LostReport $report): void
    {
        throw new HttpException(409, 'This report has already been withdrawn.');
    }
}
