<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\TeachingAssignment;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingAssignment>
 */
final class TeachingAssignmentFactory extends Factory
{
    /**
     * When passing subject_id, it must already be a subject of the classroom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'classroom_id' => fn (array $attributes): int => Classroom::factory()->create(['team_id' => $attributes['team_id']])->id,
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()->create([
                'team_id' => $attributes['team_id'],
                'classroom_id' => $attributes['classroom_id'],
            ])->subject_id,
            'user_id' => fn (array $attributes): int => User::factory()->teacherIn((int) $attributes['team_id'])->create()->id,
        ];
    }
}
