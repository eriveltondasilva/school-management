<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case SchoolCreated = 'school_created';
    case SchoolInvitationResent = 'school_invitation_resent';
    case MemberRoleChanged = 'member_role_changed';
    case MemberRemoved = 'member_removed';
    case StudentUpdated = 'student_updated';
    case PublicTokenRegenerated = 'public_token_regenerated';
    case DocumentIssued = 'document_issued';
    case GradingSchemeChanged = 'grading_scheme_changed';
    case TimetableVersionCreated = 'timetable_version_created';
    case CalendarEventCreated = 'calendar_event_created';
    case CalendarEventUpdated = 'calendar_event_updated';
    case CalendarEventDeleted = 'calendar_event_deleted';
    case LessonCancelled = 'lesson_cancelled';
    case LessonSubstituted = 'lesson_substituted';
    case ClosedAttendanceUpdated = 'closed_attendance_updated';
    case ReopenedScoreUpdated = 'reopened_score_updated';
    case PeriodReopened = 'period_reopened';
    case YearReopened = 'year_reopened';
    case OutcomeOverridden = 'outcome_overridden';
}
