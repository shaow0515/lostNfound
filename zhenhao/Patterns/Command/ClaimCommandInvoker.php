<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: invokes requests through the Command interface.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use App\Models\CollectionArrangement;
use App\Models\Handover;

class ClaimCommandInvoker
{
    public function execute(ClaimCommand $command): CollectionArrangement|Handover|null
    {
        return $command->execute();
    }
}
