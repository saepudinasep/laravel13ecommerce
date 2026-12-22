<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class AdminProfileUpdateRequest extends ProfileUpdateRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'mobile' => ['required', 'string', 'digits_between:11,13', Rule::unique('users')->ignore($this->user()->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
