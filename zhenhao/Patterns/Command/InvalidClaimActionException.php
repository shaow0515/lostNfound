<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS - Module 4: an invalid claim action or missing decision remarks.
 * Author: Liew Zheng Hao
 */

declare(strict_types=1);

namespace App\Patterns\Command;

use DomainException;

class InvalidClaimActionException extends DomainException
{
}
