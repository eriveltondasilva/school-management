<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A super admin lives outside any school, so the e-mail cannot be invited to one.
 */
final class NotSuperAdminEmail implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isSuperAdmin = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $value)])
            ->where('is_super_admin', true)
            ->exists();

        if ($isSuperAdmin) {
            $fail(__('This e-mail belongs to a platform administrator and cannot join a school.'));
        }
    }
}
