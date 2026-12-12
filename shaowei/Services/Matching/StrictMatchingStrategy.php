<?php
// Module owner: Ng Shao Wei.

namespace App\Strategies;
class StrictMatchingStrategy extends AttributeMatchingStrategy
{
    public function __construct()
    {
        parent::__construct(true);
    }
}
