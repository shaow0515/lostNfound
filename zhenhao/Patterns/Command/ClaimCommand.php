<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: common contract for an executable claim request.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Models\CollectionArrangement;
use App\Models\Handover;

interface ClaimCommand
{
    public function name(): string;

    public function canExecute(): bool;

    public function execute(): CollectionArrangement|Handover|null;
}
