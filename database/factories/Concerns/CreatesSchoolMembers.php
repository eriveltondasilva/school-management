<?php

declare(strict_types=1);

namespace Database\Factories\Concerns;

use App\Models\User;

/**
 * Authors of school records must belong to the school of the record.
 */
trait CreatesSchoolMembers
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTeacher(array $attributes): int
    {
        return User::factory()->teacherIn((int) $attributes['team_id'])->create()->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAdmin(array $attributes): int
    {
        return User::factory()->adminIn((int) $attributes['team_id'])->create()->id;
    }
}
