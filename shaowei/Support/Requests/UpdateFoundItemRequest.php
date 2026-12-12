<?php
// Module owner: Ng Shao Wei.

namespace App\Http\Requests;

class UpdateFoundItemRequest extends StoreFoundItemRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'version' => ['required', 'integer', 'min:1'],
            'remove_photos' => ['nullable', 'array', 'max:5'],
            'remove_photos.*' => [
                'required',
                'string',
                'distinct',
                'max:80',
            ],
        ]);
    }
}
