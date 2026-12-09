<?php
// Module owner: Ng Shao Wei. Concrete Strategy requiring category, colour, place and date agreement.
namespace App\Strategies;
class StrictMatchingStrategy extends AttributeMatchingStrategy
{
    public function __construct()
    {
        parent::__construct(true);
    }
}
