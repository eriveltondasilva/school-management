<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\Classroom;
use App\Models\ClassroomPeriodClosure;
use App\Models\ClassroomSubject;
use App\Models\ClassroomTimetable;
use App\Models\Enrollment;
use App\Models\EnrollmentPeriodRemark;
use App\Models\GradeLevel;
use App\Models\GradeLevelSubject;
use App\Models\GradingScheme;
use App\Models\GradingSchemeConcept;
use App\Models\Guardian;
use App\Models\IssuedDocument;
use App\Models\LessonException;
use App\Models\LessonSlot;
use App\Models\Membership;
use App\Models\PeriodResult;
use App\Models\SchoolDay;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\TeachingAssignment;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TimetableEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    /** Register any application services. */
    public function register(): void
    {
        //
    }

    /** Bootstrap any application services. */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
    }

    /** Configure default behaviors for production-ready applications. */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // TODO: Enable strict mode when Laravel supports it in production.
        // Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(app()->isProduction());

        URL::forceHttps(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()
            : null,
        );
    }

    // Stored in audit_logs.auditable_type: renaming a class must not orphan old rows.
    private function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'academic_period' => AcademicPeriod::class,
            'academic_year' => AcademicYear::class,
            'assessment' => Assessment::class,
            'assessment_result' => AssessmentResult::class,
            'attendance' => Attendance::class,
            'audit_log' => AuditLog::class,
            'calendar_event' => CalendarEvent::class,
            'classroom' => Classroom::class,
            'classroom_period_closure' => ClassroomPeriodClosure::class,
            'classroom_subject' => ClassroomSubject::class,
            'classroom_timetable' => ClassroomTimetable::class,
            'enrollment' => Enrollment::class,
            'enrollment_period_remark' => EnrollmentPeriodRemark::class,
            'grade_level' => GradeLevel::class,
            'grade_level_subject' => GradeLevelSubject::class,
            'grading_scheme' => GradingScheme::class,
            'grading_scheme_concept' => GradingSchemeConcept::class,
            'guardian' => Guardian::class,
            'issued_document' => IssuedDocument::class,
            'lesson_exception' => LessonException::class,
            'lesson_slot' => LessonSlot::class,
            'membership' => Membership::class,
            'period_result' => PeriodResult::class,
            'school_day' => SchoolDay::class,
            'school_signatory' => SchoolSignatory::class,
            'student' => Student::class,
            'subject' => Subject::class,
            'subject_result' => SubjectResult::class,
            'team' => Team::class,
            'team_invitation' => TeamInvitation::class,
            'teaching_assignment' => TeachingAssignment::class,
            'timetable_entry' => TimetableEntry::class,
            'user' => User::class,
        ]);
    }
}
