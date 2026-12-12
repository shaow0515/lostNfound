<?php
// Module owner: Yang Ji Yuan.
declare(strict_types=1);

namespace App\States;

use App\Core\HttpException;
use App\Models\LostReport;

class ProcessingState implements ReportState
{
    public function canEdit(): bool
    {
        return false;
    }

    public function withdraw(LostReport $report): void
    {
        throw new HttpException(409, 'This report is being processed or has been recovered.');
    }
}
