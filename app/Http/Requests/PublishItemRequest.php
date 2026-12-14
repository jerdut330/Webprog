<?php

namespace App\Http\Requests;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('item')
            ? $this->user()->can('update', $this->route('item'))
            : $this->user()->can('create', Item::class);
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! $this->user()->whatsapp) {
                $validator->errors()->add('whatsapp', 'Add a WhatsApp number to your profile before publishing.');
            }
        }];
    }

    public function rules(): array
    {
        return [
            'photos' => [
                Rule::requiredIf(fn () => $this->input('condition') === ItemCondition::Scraps->value
                    && ! $this->route('item')?->photos()->exists()),
                'array', 'list', 'max:5',
            ],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=1,min_height=1'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'project_of_origin' => ['nullable', 'string', 'max:255'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'width' => ['required', 'decimal:0,2', 'between:0.01,10000'],
            'height' => ['required', 'decimal:0,2', 'between:0.01,10000'],
            'thickness' => ['required', 'decimal:0,2', 'between:0.01,1000'],
            'quantity' => ['required', 'integer', 'between:1,10000'],
            'reported_weight' => ['nullable', 'decimal:0,3', 'between:0.001,9999999'],
            'pickup_spot' => ['required', 'string', 'max:255'],
            'available_until' => [
                Rule::requiredIf($this->route('item')?->effectiveStatus() === ItemStatus::Expired),
                'nullable', 'date_format:Y-m-d', 'after_or_equal:today',
            ],
        ];
    }
}
