<?php
// Module owner: Ng Shao Wei.

namespace App\Support;

final class InputError extends \RuntimeException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct(reset($errors)[0] ?? 'The given data was invalid.');
    }
}
