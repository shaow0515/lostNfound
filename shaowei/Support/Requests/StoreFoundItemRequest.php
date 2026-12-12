<?php
// Module owner: Ng Shao Wei.

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Shared\DateWindow;

class StoreFoundItemRequest
{

    public function __construct(private readonly ?string $savedFoundDate = null) {}

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'category' => [
                'required',
                Rule::in(config('found.categories')),
            ],
            'colour' => ['nullable', 'string', 'max:40'],
            'description' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
            'location' => [
                'required',
                Rule::in(config('found.locations')),
            ],
            'location_detail' => ['required', 'string', 'max:200'],
            'found_date' => [
                'bail',
                'required',
                'string',
                'date_format:Y-m-d',
                'before_or_equal:today',
                function (string $attribute, string $value, \Closure $fail): void {
                    if ($value !== $this->savedFoundDate && !DateWindow::containsRecentDate($value)) {
                        $fail('Choose a found date within the last ' . DateWindow::DAYS . ' days.');
                    }
                },
            ],
            'storage_location' => ['required', 'string', 'max:160'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'location_detail' => 'exact found location',
            'storage_location' => 'current storage location',
            'photos.*' => 'photo',
        ];
    }
}
