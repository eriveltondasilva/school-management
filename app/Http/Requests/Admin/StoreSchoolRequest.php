<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Rules\NotSuperAdminEmail;
use App\Rules\TeamName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class StoreSchoolRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The slug is frozen on creation and becomes the first URL segment, so reserved names are refused.
            'name' => ['required', 'string', 'max:255', new TeamName],
            'admin_email' => ['required', 'string', 'email', 'max:255', new NotSuperAdminEmail],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('admin_email'))) {
            $this->merge(['admin_email' => Str::lower(mb_trim($this->input('admin_email')))]);
        }
    }
}
