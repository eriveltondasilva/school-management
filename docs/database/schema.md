# Data dictionary

## academic_periods

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('academic_periods_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| academic_year_id | bigint | no |  | FK |
| name | character varying(60) | no |  |  |
| start_date | date | no |  |  |
| end_date | date | no |  |  |
| position | smallint | no |  |  |
| weight | numeric(5,2) | no | '1'::numeric |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: academic_periods_academic_year_id_position_unique (academic_year_id, position) UNIQUE; academic_periods_no_overlap (academic_year_id, daterange(start_date, end_date, '[]'::text)); academic_periods_team_id_academic_year_id_index (team_id, academic_year_id); academic_periods_team_id_id_unique (team_id, id) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_year_id -> academic_years.team_id, id (on delete: restrict, on update: no action)

## academic_years

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('academic_years_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| year | smallint | no |  |  |
| start_date | date | no |  |  |
| end_date | date | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: academic_years_team_id_id_unique (team_id, id) UNIQUE; academic_years_team_id_year_unique (team_id, year) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## assessment_results

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('assessment_results_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| assessment_id | bigint | no |  | FK |
| enrollment_id | bigint | no |  | FK |
| score | numeric(5,2) | yes |  |  |
| concept_id | bigint | yes |  | FK |
| excused | boolean | no | false |  |
| recorded_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: assessment_results_assessment_id_enrollment_id_unique (assessment_id, enrollment_id) UNIQUE; assessment_results_recorded_by_index (recorded_by); assessment_results_team_id_concept_id_index (team_id, concept_id); assessment_results_team_id_enrollment_id_index (team_id, enrollment_id)

Foreign keys: recorded_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id, assessment_id -> assessments.team_id, classroom_id, id (on delete: restrict, on update: no action); team_id, classroom_id, enrollment_id -> enrollments.team_id, classroom_id, id (on delete: restrict, on update: no action); team_id, concept_id -> grading_scheme_concepts.team_id, id (on delete: restrict, on update: no action)

## assessments

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('assessments_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| academic_period_id | bigint | yes |  | FK |
| date | date | no |  |  |
| weight | numeric(5,2) | no | '1'::numeric |  |
| type | character varying(20) | no | 'regular'::character varying |  |
| created_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: assessments_created_by_index (created_by); assessments_final_recovery_unique (team_id, classroom_id, subject_id) UNIQUE; assessments_period_recovery_unique (team_id, classroom_id, subject_id, academic_period_id) UNIQUE; assessments_team_id_academic_period_id_index (team_id, academic_period_id); assessments_team_id_classroom_id_id_unique (team_id, classroom_id, id) UNIQUE; assessments_team_id_classroom_id_subject_id_academic_period_id_ (team_id, classroom_id, subject_id, academic_period_id)

Foreign keys: created_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_period_id -> academic_periods.team_id, id (on delete: restrict, on update: no action); team_id, classroom_id, subject_id -> classroom_subjects.team_id, classroom_id, subject_id (on delete: restrict, on update: no action)

## attendances

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('attendances_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| enrollment_id | bigint | no |  | FK |
| date | date | no |  |  |
| status | character varying(20) | no |  |  |
| justified_reason | character varying(20) | yes |  |  |
| subject_id | bigint | yes |  | FK |
| lesson_number | smallint | yes |  |  |
| recorded_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: attendances_daily_unique (enrollment_id, date) UNIQUE; attendances_lesson_unique (enrollment_id, date, lesson_number) UNIQUE; attendances_recorded_by_index (recorded_by); attendances_team_id_classroom_id_date_index (team_id, classroom_id, date); attendances_team_id_classroom_id_subject_id_index (team_id, classroom_id, subject_id); attendances_team_id_enrollment_id_date_index (team_id, enrollment_id, date)

Foreign keys: recorded_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id, enrollment_id -> enrollments.team_id, classroom_id, id (on delete: restrict, on update: no action); team_id, classroom_id, subject_id -> classroom_subjects.team_id, classroom_id, subject_id (on delete: restrict, on update: no action)

## audit_logs

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('audit_logs_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| user_id | bigint | yes |  | FK |
| ip_address | inet | yes |  |  |
| auditable_type | character varying(60) | no |  |  |
| auditable_id | bigint | no |  |  |
| action | character varying(60) | no |  |  |
| before | jsonb | yes |  |  |
| after | jsonb | yes |  |  |
| created_at | timestamp(0) with time zone | no | CURRENT_TIMESTAMP |  |

Indexes: audit_logs_team_id_auditable_type_auditable_id_index (team_id, auditable_type, auditable_id); audit_logs_team_id_created_at_index (team_id, created_at); audit_logs_team_id_user_id_index (team_id, user_id); audit_logs_user_id_index (user_id)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); user_id -> users.id (on delete: restrict, on update: no action)

## calendar_events

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('calendar_events_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| academic_year_id | bigint | no |  | FK |
| classroom_id | bigint | yes |  | FK |
| title | character varying(150) | no |  |  |
| type | character varying(20) | no |  |  |
| start_date | date | no |  |  |
| end_date | date | no |  |  |
| effect | character varying(20) | no |  |  |
| follows_weekday | smallint | yes |  |  |
| created_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: calendar_events_classroom_id_index (classroom_id); calendar_events_created_by_index (created_by); calendar_events_team_id_academic_year_id_start_date_index (team_id, academic_year_id, start_date)

Foreign keys: created_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_year_id -> academic_years.team_id, id (on delete: restrict, on update: no action); team_id, academic_year_id, classroom_id -> classrooms.team_id, academic_year_id, id (on delete: restrict, on update: no action)

## classroom_period_closures

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('classroom_period_closures_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| academic_period_id | bigint | no |  | FK |
| closed_at | timestamp(0) with time zone | no |  |  |
| closed_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: classroom_period_closures_closed_by_index (closed_by); classroom_period_closures_period_unique (team_id, classroom_id, academic_period_id) UNIQUE; classroom_period_closures_team_id_academic_period_id_index (team_id, academic_period_id)

Foreign keys: closed_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_period_id -> academic_periods.team_id, id (on delete: restrict, on update: no action); team_id, classroom_id -> classrooms.team_id, id (on delete: restrict, on update: no action)

## classroom_subjects

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('classroom_subjects_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| counts_for_approval | boolean | no | true |  |
| annual_hours | smallint | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: classroom_subjects_team_id_classroom_id_subject_id_unique (team_id, classroom_id, subject_id) UNIQUE; classroom_subjects_team_id_subject_id_index (team_id, subject_id)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id -> classrooms.team_id, id (on delete: restrict, on update: no action); team_id, subject_id -> subjects.team_id, id (on delete: restrict, on update: no action)

## classroom_timetables

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('classroom_timetables_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| valid_from | date | no |  |  |
| valid_until | date | yes |  |  |
| created_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: classroom_timetables_created_by_index (created_by); classroom_timetables_no_overlap (classroom_id, daterange(valid_from, valid_until, '[]'::text)); classroom_timetables_team_id_classroom_id_id_unique (team_id, classroom_id, id) UNIQUE

Foreign keys: created_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id -> classrooms.team_id, id (on delete: restrict, on update: no action)

## classrooms

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('classrooms_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| academic_year_id | bigint | no |  | FK |
| grade_level_id | bigint | no |  | FK |
| name | character varying(60) | no |  |  |
| shift | character varying(20) | no |  |  |
| grading_scheme_id | bigint | no |  | FK |
| attendance_mode | character varying(20) | no |  |  |
| homeroom_teacher_id | bigint | yes |  | FK |
| closed_at | timestamp(0) with time zone | yes |  |  |
| closed_by | bigint | yes |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: classrooms_closed_by_index (closed_by); classrooms_grade_level_id_index (grade_level_id); classrooms_team_id_academic_year_id_id_unique (team_id, academic_year_id, id) UNIQUE; classrooms_team_id_academic_year_id_name_unique (team_id, academic_year_id, name) UNIQUE; classrooms_team_id_grading_scheme_id_index (team_id, grading_scheme_id); classrooms_team_id_homeroom_teacher_id_index (team_id, homeroom_teacher_id); classrooms_team_id_id_unique (team_id, id) UNIQUE

Foreign keys: closed_by -> users.id (on delete: restrict, on update: no action); grade_level_id -> grade_levels.id (on delete: restrict, on update: no action); homeroom_teacher_id -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_year_id -> academic_years.team_id, id (on delete: restrict, on update: no action); team_id, grading_scheme_id -> grading_schemes.team_id, id (on delete: restrict, on update: no action)

## enrollment_period_remarks

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('enrollment_period_remarks_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| enrollment_id | bigint | no |  | FK |
| academic_period_id | bigint | no |  | FK |
| text | text | no |  |  |
| written_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: enrollment_period_remarks_period_unique (team_id, enrollment_id, academic_period_id) UNIQUE; enrollment_period_remarks_team_id_academic_period_id_index (team_id, academic_period_id); enrollment_period_remarks_written_by_index (written_by)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_period_id -> academic_periods.team_id, id (on delete: restrict, on update: no action); team_id, enrollment_id -> enrollments.team_id, id (on delete: restrict, on update: no action); written_by -> users.id (on delete: restrict, on update: no action)

## enrollments

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('enrollments_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| student_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| academic_year_id | bigint | no |  | FK |
| status | character varying(20) | no | 'active'::character varying |  |
| enrolled_on | date | no |  |  |
| left_on | date | yes |  |  |
| outcome | character varying(20) | yes |  |  |
| calculated_outcome | character varying(20) | yes |  |  |
| failure_reason | character varying(20) | yes |  |  |
| outcome_override_reason | text | yes |  |  |
| outcome_override_by | bigint | yes |  | FK |
| outcome_override_at | timestamp(0) with time zone | yes |  |  |
| final_attendance_percentage | numeric(5,2) | yes |  |  |
| imported_attendance_present | smallint | yes |  |  |
| imported_attendance_total | smallint | yes |  |  |
| origin_school_name | character varying(255) | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |
| deleted_at | timestamp(0) with time zone | yes |  |  |

Indexes: enrollments_active_student_year_unique (student_id, academic_year_id) UNIQUE; enrollments_outcome_override_by_index (outcome_override_by); enrollments_team_id_classroom_id_id_unique (team_id, classroom_id, id) UNIQUE; enrollments_team_id_classroom_id_status_index (team_id, classroom_id, status); enrollments_team_id_id_unique (team_id, id) UNIQUE; enrollments_team_id_student_id_academic_year_id_index (team_id, student_id, academic_year_id); enrollments_team_id_student_id_id_unique (team_id, student_id, id) UNIQUE

Foreign keys: outcome_override_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_year_id, classroom_id -> classrooms.team_id, academic_year_id, id (on delete: restrict, on update: no action); team_id, student_id -> students.team_id, id (on delete: restrict, on update: no action)

## grade_level_subjects

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('grade_level_subjects_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| grade_level_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| annual_hours | smallint | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: grade_level_subjects_grade_level_id_index (grade_level_id); grade_level_subjects_team_id_grade_level_id_subject_id_unique (team_id, grade_level_id, subject_id) UNIQUE; grade_level_subjects_team_id_subject_id_index (team_id, subject_id)

Foreign keys: grade_level_id -> grade_levels.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, subject_id -> subjects.team_id, id (on delete: restrict, on update: no action)

## grade_levels

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('grade_levels_id_seq'::regclass) | PK |
| name | character varying(255) | no |  |  |
| position | smallint | no |  |  |
| stage | character varying(255) | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: grade_levels_name_unique (name) UNIQUE; grade_levels_position_unique (position) UNIQUE

## grading_scheme_concepts

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('grading_scheme_concepts_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| grading_scheme_id | bigint | no |  | FK |
| name | character varying(255) | no |  |  |
| position | smallint | no |  |  |
| is_passing_threshold | boolean | no | false |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: grading_scheme_concepts_team_id_grading_scheme_id_name_unique (team_id, grading_scheme_id, name) UNIQUE; grading_scheme_concepts_team_id_grading_scheme_id_position_uniq (team_id, grading_scheme_id, position) UNIQUE; grading_scheme_concepts_team_id_id_unique (team_id, id) UNIQUE; grading_scheme_concepts_threshold_unique (team_id, grading_scheme_id) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, grading_scheme_id -> grading_schemes.team_id, id (on delete: restrict, on update: no action)

## grading_schemes

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('grading_schemes_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| name | character varying(255) | no |  |  |
| type | character varying(255) | no |  |  |
| scale_min | numeric(5,2) | yes |  |  |
| scale_max | numeric(5,2) | yes |  |  |
| passing_score | numeric(5,2) | yes |  |  |
| averaging_method | character varying(255) | yes | 'arithmetic'::character varying |  |
| annual_method | character varying(255) | yes | 'simple_average'::character varying |  |
| decimal_places | smallint | yes | '1'::smallint |  |
| minimum_attendance_percentage | smallint | no | '75'::smallint |  |
| justified_absences_count_as_absence | boolean | no | true |  |
| period_recovery_enabled | boolean | no | false |  |
| final_recovery_enabled | boolean | no | false |  |
| period_recovery_method | character varying(255) | yes |  |  |
| final_recovery_method | character varying(255) | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: grading_schemes_team_id_id_unique (team_id, id) UNIQUE; grading_schemes_team_id_name_unique (team_id, name) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## guardians

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('guardians_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| student_id | bigint | no |  | FK |
| name | character varying(255) | no |  |  |
| relationship | character varying(60) | no |  |  |
| phone | text | yes |  |  |
| cpf | text | yes |  |  |
| position | smallint | no |  |  |
| is_affiliation | boolean | no | false |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: guardians_affiliation_position_unique (student_id, position) UNIQUE; guardians_team_id_student_id_index (team_id, student_id)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, student_id -> students.team_id, id (on delete: restrict, on update: no action)

## issued_documents

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('issued_documents_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| type | character varying(20) | no |  |  |
| student_id | bigint | no |  | FK |
| enrollment_id | bigint | yes |  | FK |
| academic_period_id | bigint | yes |  | FK |
| issued_by | bigint | no |  | FK |
| issued_at | timestamp(0) with time zone | no |  |  |
| snapshot | jsonb | no |  |  |
| verification_code | character(12) | no |  |  |
| file_path | character varying(255) | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: issued_documents_issued_by_index (issued_by); issued_documents_team_id_academic_period_id_index (team_id, academic_period_id); issued_documents_team_id_student_id_enrollment_id_index (team_id, student_id, enrollment_id); issued_documents_verification_code_unique (verification_code) UNIQUE

Foreign keys: issued_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_period_id -> academic_periods.team_id, id (on delete: restrict, on update: no action); team_id, student_id -> students.team_id, id (on delete: restrict, on update: no action); team_id, student_id, enrollment_id -> enrollments.team_id, student_id, id (on delete: restrict, on update: no action)

## lesson_exceptions

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('lesson_exceptions_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| date | date | no |  |  |
| subject_id | bigint | no |  | FK |
| lesson_number | smallint | no |  |  |
| type | character varying(20) | no |  |  |
| substitute_user_id | bigint | yes |  | FK |
| reason | character varying(255) | yes |  |  |
| created_by | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: lesson_exceptions_created_by_index (created_by); lesson_exceptions_lesson_unique (classroom_id, date, subject_id, lesson_number) UNIQUE; lesson_exceptions_substitute_user_id_index (substitute_user_id); lesson_exceptions_team_id_classroom_id_date_index (team_id, classroom_id, date); lesson_exceptions_team_id_classroom_id_subject_id_index (team_id, classroom_id, subject_id); lesson_exceptions_team_id_substitute_user_id_date_index (team_id, substitute_user_id, date)

Foreign keys: created_by -> users.id (on delete: restrict, on update: no action); substitute_user_id -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id, subject_id -> classroom_subjects.team_id, classroom_id, subject_id (on delete: restrict, on update: no action)

## lesson_slots

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('lesson_slots_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| shift | character varying(20) | no |  |  |
| lesson_number | smallint | no |  |  |
| starts_at | time(0) without time zone | no |  |  |
| ends_at | time(0) without time zone | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: lesson_slots_team_id_id_unique (team_id, id) UNIQUE; lesson_slots_team_id_shift_lesson_number_unique (team_id, shift, lesson_number) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## passkeys

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('passkeys_id_seq'::regclass) | PK |
| user_id | bigint | no |  | FK |
| name | character varying(255) | no |  |  |
| credential_id | character varying(255) | no |  |  |
| credential | json | no |  |  |
| last_used_at | timestamp(0) with time zone | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: passkeys_credential_id_unique (credential_id) UNIQUE; passkeys_user_id_index (user_id)

Foreign keys: user_id -> users.id (on delete: cascade, on update: no action)

## period_results

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('period_results_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| enrollment_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| academic_period_id | bigint | no |  | FK |
| source | character varying(20) | no |  |  |
| original_source | character varying(20) | yes |  |  |
| average | numeric(5,2) | yes |  |  |
| recovery_score | numeric(5,2) | yes |  |  |
| score | numeric(5,2) | yes |  |  |
| concept_id | bigint | yes |  | FK |
| recorded_by | bigint | yes |  | FK |
| imported_by | bigint | yes |  | FK |
| closed_at | timestamp(0) with time zone | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: period_results_imported_by_index (imported_by); period_results_recorded_by_index (recorded_by); period_results_student_subject_period_unique (team_id, enrollment_id, subject_id, academic_period_id) UNIQUE; period_results_team_id_academic_period_id_index (team_id, academic_period_id); period_results_team_id_concept_id_index (team_id, concept_id); period_results_team_id_subject_id_index (team_id, subject_id)

Foreign keys: imported_by -> users.id (on delete: restrict, on update: no action); recorded_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_period_id -> academic_periods.team_id, id (on delete: restrict, on update: no action); team_id, concept_id -> grading_scheme_concepts.team_id, id (on delete: restrict, on update: no action); team_id, enrollment_id -> enrollments.team_id, id (on delete: restrict, on update: no action); team_id, subject_id -> subjects.team_id, id (on delete: restrict, on update: no action)

## school_days

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('school_days_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| academic_year_id | bigint | no |  | FK |
| classroom_id | bigint | yes |  | FK |
| calendar_event_id | bigint | yes |  | FK |
| date | date | no |  |  |
| is_instructional | boolean | no |  |  |
| description | character varying(150) | yes |  |  |
| follows_weekday | smallint | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: school_days_calendar_event_id_index (calendar_event_id); school_days_classroom_date_unique (classroom_id, date) UNIQUE; school_days_school_date_unique (team_id, academic_year_id, date) UNIQUE; school_days_team_id_academic_year_id_classroom_id_index (team_id, academic_year_id, classroom_id)

Foreign keys: calendar_event_id -> calendar_events.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, academic_year_id -> academic_years.team_id, id (on delete: restrict, on update: no action); team_id, academic_year_id, classroom_id -> classrooms.team_id, academic_year_id, id (on delete: restrict, on update: no action)

## school_signatories

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('school_signatories_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| position | character varying(255) | no |  |  |
| name | character varying(255) | no |  |  |
| registration_number | character varying(255) | yes |  |  |
| is_active | boolean | no | true |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: school_signatories_team_id_is_active_index (team_id, is_active)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## students

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('students_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| registration_number | character varying(30) | no |  |  |
| public_token | uuid | no |  |  |
| full_name | character varying(255) | no |  |  |
| birth_date | date | no |  |  |
| birthplace_city | character varying(255) | yes |  |  |
| birthplace_state | character(2) | yes |  |  |
| nationality | character varying(60) | yes |  |  |
| birth_certificate_number | text | yes |  |  |
| cpf | text | yes |  |  |
| cpf_hash | character(64) | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |
| deleted_at | timestamp(0) with time zone | yes |  |  |

Indexes: students_full_name_search_index (immutable_unaccent(full_name::text)); students_public_token_unique (public_token) UNIQUE; students_team_id_cpf_hash_unique (team_id, cpf_hash) UNIQUE; students_team_id_full_name_index (team_id, full_name); students_team_id_id_unique (team_id, id) UNIQUE; students_team_id_registration_number_unique (team_id, registration_number) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## subject_results

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('subject_results_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| enrollment_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| annual_average | numeric(5,2) | yes |  |  |
| final_recovery_score | numeric(5,2) | yes |  |  |
| final_score | numeric(5,2) | yes |  |  |
| concept_id | bigint | yes |  | FK |
| recorded_by | bigint | yes |  | FK |
| closed_at | timestamp(0) with time zone | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: subject_results_recorded_by_index (recorded_by); subject_results_student_subject_unique (team_id, enrollment_id, subject_id) UNIQUE; subject_results_team_id_concept_id_index (team_id, concept_id); subject_results_team_id_subject_id_index (team_id, subject_id)

Foreign keys: recorded_by -> users.id (on delete: restrict, on update: no action); team_id -> teams.id (on delete: restrict, on update: no action); team_id, concept_id -> grading_scheme_concepts.team_id, id (on delete: restrict, on update: no action); team_id, enrollment_id -> enrollments.team_id, id (on delete: restrict, on update: no action); team_id, subject_id -> subjects.team_id, id (on delete: restrict, on update: no action)

## subjects

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('subjects_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| name | character varying(255) | no |  |  |
| is_active | boolean | no | true |  |
| counts_for_approval | boolean | no | true |  |
| curriculum_part | character varying(255) | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: subjects_team_id_id_unique (team_id, id) UNIQUE; subjects_team_id_name_unique (team_id, name) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action)

## teaching_assignments

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('teaching_assignments_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| user_id | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: teaching_assignments_team_id_classroom_id_subject_id_unique (team_id, classroom_id, subject_id) UNIQUE; teaching_assignments_team_id_user_id_index (team_id, user_id); teaching_assignments_user_id_index (user_id)

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id, subject_id -> classroom_subjects.team_id, classroom_id, subject_id (on delete: restrict, on update: no action); user_id -> users.id (on delete: restrict, on update: no action)

## team_invitations

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('team_invitations_id_seq'::regclass) | PK |
| code | character varying(64) | no |  |  |
| team_id | bigint | no |  | FK |
| email | character varying(255) | no |  |  |
| role | character varying(255) | no |  |  |
| invited_by | bigint | no |  | FK |
| expires_at | timestamp(0) with time zone | yes |  |  |
| accepted_at | timestamp(0) with time zone | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: team_invitations_code_unique (code) UNIQUE; team_invitations_email_index (email); team_invitations_invited_by_index (invited_by); team_invitations_team_id_index (team_id)

Foreign keys: invited_by -> users.id (on delete: cascade, on update: no action); team_id -> teams.id (on delete: cascade, on update: no action)

## team_members

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('team_members_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| user_id | bigint | no |  | FK |
| role | character varying(255) | no |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: team_members_team_id_user_id_unique (team_id, user_id) UNIQUE; team_members_user_id_index (user_id)

Foreign keys: team_id -> teams.id (on delete: cascade, on update: no action); user_id -> users.id (on delete: cascade, on update: no action)

## teams

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('teams_id_seq'::regclass) | PK |
| name | character varying(255) | no |  |  |
| slug | character varying(255) | no |  |  |
| inep_code | character varying(8) | yes |  |  |
| cnpj | character varying(14) | yes |  |  |
| maintainer_name | character varying(255) | yes |  |  |
| street | character varying(255) | yes |  |  |
| number | character varying(20) | yes |  |  |
| district | character varying(255) | yes |  |  |
| city | character varying(255) | yes |  |  |
| state | character(2) | yes |  |  |
| zip_code | character varying(8) | yes |  |  |
| phone | character varying(20) | yes |  |  |
| email | character varying(255) | yes |  |  |
| authorization_act | text | yes |  |  |
| logo_path | character varying(255) | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |
| deleted_at | timestamp(0) with time zone | yes |  |  |

Indexes: teams_inep_code_unique (inep_code) UNIQUE; teams_slug_unique (slug) UNIQUE

## timetable_entries

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('timetable_entries_id_seq'::regclass) | PK |
| team_id | bigint | no |  | FK |
| timetable_id | bigint | no |  | FK |
| classroom_id | bigint | no |  | FK |
| weekday | smallint | no |  |  |
| lesson_slot_id | bigint | no |  | FK |
| subject_id | bigint | no |  | FK |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |

Indexes: timetable_entries_team_id_classroom_id_subject_id_index (team_id, classroom_id, subject_id); timetable_entries_team_id_lesson_slot_id_index (team_id, lesson_slot_id); timetable_entries_timetable_id_weekday_lesson_slot_id_unique (timetable_id, weekday, lesson_slot_id) UNIQUE

Foreign keys: team_id -> teams.id (on delete: restrict, on update: no action); team_id, classroom_id, subject_id -> classroom_subjects.team_id, classroom_id, subject_id (on delete: restrict, on update: no action); team_id, classroom_id, timetable_id -> classroom_timetables.team_id, classroom_id, id (on delete: restrict, on update: no action); team_id, lesson_slot_id -> lesson_slots.team_id, id (on delete: restrict, on update: no action)

## users

| Column | Type | Null | Default | Key |
| --- | --- | --- | --- | --- |
| id | bigint | no | nextval('users_id_seq'::regclass) | PK |
| name | character varying(255) | no |  |  |
| email | character varying(255) | no |  |  |
| email_verified_at | timestamp(0) with time zone | yes |  |  |
| password | character varying(255) | no |  |  |
| is_super_admin | boolean | no | false |  |
| remember_token | character varying(100) | yes |  |  |
| created_at | timestamp(0) with time zone | yes |  |  |
| updated_at | timestamp(0) with time zone | yes |  |  |
| two_factor_secret | text | yes |  |  |
| two_factor_recovery_codes | text | yes |  |  |
| two_factor_confirmed_at | timestamp(0) with time zone | yes |  |  |
| current_team_id | bigint | yes |  | FK |

Indexes: users_current_team_id_index (current_team_id); users_email_unique (email) UNIQUE

Foreign keys: current_team_id -> teams.id (on delete: set null, on update: no action)
