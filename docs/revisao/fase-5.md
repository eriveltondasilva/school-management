# Revisão — Fase 5: matriz, turmas e atribuições

## Resumo

A modelagem de banco das tabelas da etapa 5 (`grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`) e as FKs compostas de turma em `calendar_events` e `school_days` estão alinhadas ao plano, com isolamento por `team_id` e coerência de `academic_year_id` garantidos no PostgreSQL, `restrictOnDelete`, `timestampsTz()`, enums `string` + CHECK e `down()` em todas as migrations. As tabelas já oferecem as chaves únicas compostas exigidas pela etapa 6 (`enrollments`) e pelas etapas 7 e 8 (`timetable_entries`, `lesson_exceptions`, `attendances`). Não há achados críticos nem importantes; os pontos encontrados são menores (índice da FK composta de turma no calendário, relações `classroom()` ausentes nos models de calendário e atenção na factory `TeachingAssignmentFactory` ao sobrescrever `classroom_id`). As Actions, Rules de papel do professor, travas e testes de isolamento desta etapa já constam como pendências conhecidas em `docs/notas-de-implementacao.md`.

**Contagem por severidade:** 0 Crítico · 0 Importante · 3 Menor

## Cobertura

| Item do plano | Status | Evidência |
| --- | --- | --- |
| `grade_level_subjects`: colunas, FK composta `(team_id, subject_id)`, `annual_hours > 0`, unique `(team_id, grade_level_id, subject_id)` (`02-cadastros.md`) | OK | `database/migrations/2026_12_13_000001_create_grade_level_subjects_table.php` (linhas 14–32) |
| Model `GradeLevelSubject`: `BelongsToTeam`, relações e cast `annual_hours` | OK | `app/Models/GradeLevelSubject.php` (linhas 23–53) |
| `classrooms`: colunas, `shift` e `attendance_mode` como `string` + CHECK, `closed_at`/`closed_by` juntos ou nulos (`02-cadastros.md`, `03-grade-e-frequencia.md`) | OK | `database/migrations/2026_12_13_000002_create_classrooms_table.php` (linhas 14–57) |
| `classrooms`: FKs compostas `(team_id, academic_year_id)` e `(team_id, grading_scheme_id)` e unique `(team_id, academic_year_id, name)` (`02-cadastros.md`) | OK | `database/migrations/2026_12_13_000002_create_classrooms_table.php` (linhas 28–37) |
| `classrooms`: CHECK `attendance_mode <> 'daily' OR homeroom_teacher_id IS NOT NULL` (`02-cadastros.md`) | OK | `database/migrations/2026_12_13_000002_create_classrooms_table.php` (linha 51) |
| `classrooms`: alvos de FK composta para etapas 6, 7 e 8 (`(team_id, id)` e `(team_id, academic_year_id, id)`) | OK | `database/migrations/2026_12_13_000002_create_classrooms_table.php` (linhas 39–40) |
| `classrooms`: `Shift` e `AttendanceMode` backed por string, com `AttendanceMode::defaultFor()` | OK | `app/Enums/Shift.php` (linhas 7–13); `app/Enums/AttendanceMode.php` (linhas 7–19) |
| `classrooms`: model com `BelongsToTeam`, `closed_at`/`closed_by` fora de `#[Fillable]`, casts e relações | OK | `app/Models/Classroom.php` (linhas 31–113) |
| `classroom_subjects`: colunas, FKs compostas `(team_id, classroom_id)` e `(team_id, subject_id)`, `counts_for_approval` default `true`, `annual_hours > 0`, unique `(team_id, classroom_id, subject_id)` (`02-cadastros.md`, `03-grade-e-frequencia.md`) | OK | `database/migrations/2026_12_13_000003_create_classroom_subjects_table.php` (linhas 14–38) |
| Model `ClassroomSubject`: `BelongsToTeam`, relações e casts | OK | `app/Models/ClassroomSubject.php` (linhas 22–53) |
| `teaching_assignments`: FK composta `(team_id, classroom_id, subject_id)` para `classroom_subjects`, unique `(team_id, classroom_id, subject_id)`, `user_id` com `restrictOnDelete` (`02-cadastros.md`) | OK | `database/migrations/2026_12_13_000004_create_teaching_assignments_table.php` (linhas 13–30) |
| Model `TeachingAssignment`: `BelongsToTeam` e relações | OK | `app/Models/TeachingAssignment.php` (linhas 21–49) |
| FK composta `(team_id, academic_year_id, classroom_id)` para `classrooms` em `calendar_events` e `school_days` (`02-cadastros.md`) | OK | `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php` (linhas 11–36) |
| Índices cobrindo a FK composta `(team_id, academic_year_id, classroom_id)` e começando por `team_id` (`01-fundacao.md`) | Divergente | `calendar_events` tem apenas `classroom_id`; `school_days` tem apenas o único parcial `(classroom_id, date) WHERE classroom_id IS NOT NULL` (ver F5-01) |
| `docs/database/schema.md` sincronizado com as migrations da etapa 5 | OK | `docs/database/schema.md` (linhas 38–114, 189–208, 243–258) |
| `timestampsTz()`, `restrictOnDelete` e `down()` em todas as migrations da etapa 5 | OK | Migrations `2026_12_13_000001` a `2026_12_13_000005` |
| Actions de turma (copiar matriz, modo padrão, Rule de papel do professor, travas de `grading_scheme_id`/`attendance_mode`/remoção de disciplina) | Pendente conhecido | Listado em `docs/notas-de-implementacao.md` (linha 16) |
| Bloquear remoção ou rebaixamento de membro com atribuições no ano aberto | Pendente conhecido | Listado em `docs/notas-de-implementacao.md` (linha 16) |
| Testes de isolamento das tabelas da etapa 5 | Pendente conhecido | Listado em `docs/notas-de-implementacao.md` (linha 16); nenhuma ocorrência de `Classroom`, `GradeLevelSubject` ou `TeachingAssignment` em `tests/` |
| Prontidão para etapa 6 (`enrollments`): FK composta `(team_id, academic_year_id, classroom_id)` -> `classrooms` | OK | `classrooms_team_id_academic_year_id_id_unique` presente em `database/migrations/2026_12_13_000002_create_classrooms_table.php` (linha 40) |

## Achados

### F5-01 — Índices da FK composta de turma no calendário não seguem `(team_id, academic_year_id, classroom_id)`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção *Multi-tenancy* (linha 26): *"Todo índice de consulta em tabela escolar começa por `team_id`. Toda FK tem índice."*
- **Local:**
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php` (linha 31)
  - `database/migrations/2026_12_09_225921_create_school_days_table.php` (linhas 32–33)
  - `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php` (linhas 20–25)
- **O que acontece:** A migration `2026_12_13_000005` adiciona a FK composta `(team_id, academic_year_id, classroom_id)` em `calendar_events` e `school_days` sem criar um índice composto correspondente. Em `calendar_events`, há apenas `index('classroom_id')` (não começa por `team_id`). Em `school_days`, não há índice dedicado à FK além do único parcial `(classroom_id, date) WHERE classroom_id IS NOT NULL` (que atende consultas por turma quando não nulo, mas também não começa por `team_id`).
- **Correção sugerida:** Adicionar índice em `(team_id, academic_year_id, classroom_id)` (eventualmente parcial `WHERE classroom_id IS NOT NULL`, dependendo do padrão de consulta) em `calendar_events` e `school_days` — ou registrar no plano se o índice parcial `(classroom_id, date)` de `school_days` é aceito como cobertura da FK.

### F5-02 — `CalendarEvent` e `SchoolDay` não definem a relação `classroom()`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/02-cadastros.md`, seção *Período letivo e calendário* (linhas 21–22, 24–25).
- **Local:** `app/Models/CalendarEvent.php` (linhas 31–66) e `app/Models/SchoolDay.php` (linhas 26–43).
- **O que acontece:** A etapa 5 criou a FK de `classroom_id` em `calendar_events` e `school_days`, mas os dois models ainda não expõem o relacionamento `BelongsTo` `classroom()`. (`SchoolDay` também não expõe `academicYear()` nem `calendarEvent()`, herança da etapa 3.)
- **Correção sugerida:** Adicionar `classroom(): BelongsTo` em `CalendarEvent` e `SchoolDay` quando essas relações passarem a ser usadas nas Actions ou telas de calendário.

### F5-03 — `TeachingAssignmentFactory` depende da ordem de avaliação de `classroom_id` e não valida pertença ao `team_id`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/02-cadastros.md`, seção *Professores e turmas* (linha 54).
- **Local:** `database/factories/TeachingAssignmentFactory.php` (linhas 24–35).
- **O que acontece:** Na definição da factory, o closure de `subject_id` lê `$attributes['classroom_id']` diretamente (`'classroom_id' => $attributes['classroom_id']`). Isso funciona no uso padrão e quando `classroom_id` é inteiro, mas é frágil caso um teste passe uma factory/instância ou use ordem de sobrescrita diferente. Além disso, como o próprio docblock alerta, se o teste informar `subject_id` manualmente sem criar a `ClassroomSubject`, a FK composta falhará no banco (comportamento correto do banco, apenas menos ergonômico na factory).
- **Correção sugerida:** Manter a documentação clara ou oferecer um state/helper `forClassroomSubject(ClassroomSubject $classroomSubject)` quando os testes de atribuição forem escritos.

## Testes faltando

Cenários recomendados (a ausência dos testes de isolamento já é pendência conhecida em `docs/notas-de-implementacao.md`):

- Isolamento via `BelongsToTeam` / `TeamScope` para `GradeLevelSubject`, `Classroom`, `ClassroomSubject` e `TeachingAssignment` (listagem, `find` por ID de outra escola, criação sem `CurrentTeam`).
- Rejeição pelo PostgreSQL de FK entre escolas (cross-team):
  - `grade_level_subjects` com `subject_id` de outra escola;
  - `classrooms` com `academic_year_id` ou `grading_scheme_id` de outra escola;
  - `classroom_subjects` com `classroom_id` ou `subject_id` de outra escola;
  - `teaching_assignments` com `(classroom_id, subject_id)` de outra escola ou ausente em `classroom_subjects`;
  - `calendar_events` e `school_days` com `classroom_id` de outra escola **ou** de outro `academic_year_id` da mesma escola (e aceitando `classroom_id = null` para escopo da escola inteira).
- CHECKs no PostgreSQL:
  - `annual_hours <= 0` em `grade_level_subjects` e `classroom_subjects`;
  - `attendance_mode = 'daily'` com `homeroom_teacher_id = null` em `classrooms`;
  - `closed_at` preenchido sem `closed_by` (e vice-versa) em `classrooms`;
  - valores inválidos de `shift` e `attendance_mode` em `classrooms`.
- `restrictOnDelete` impedindo apagar `classroom` com `classroom_subjects`, `calendar_events` ou `school_days`, e `classroom_subject` com `teaching_assignments`.
- Teste unitário de `AttendanceMode::defaultFor(GradeLevelStage)` (`Early -> Daily`, `Final -> PerLesson`).

## Dúvidas

- Em `classrooms`, `homeroom_teacher_id` e `closed_by` referenciam `users(id)` sem FK composta para `team_members`. Isso é coerente com o plano (que prevê validação de pertença e papel `teacher`/`admin` via `Action + Rule` em `01-fundacao.md`, linha 39). Apenas confirmar na consolidação se não se deseja também impedir, no futuro, que um usuário fora do `team` seja gravado em testes/scripts.

## Pontos a confirmar

Não havia itens na lista *Pontos a confirmar* para a Fase 5 em `docs/revisao/prompt-revisao-etapas-1-5.md`.

## Arquivos lidos

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/02-cadastros.md`
- `docs/plano/03-grade-e-frequencia.md`
- `docs/notas-de-implementacao.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_09_225416_create_academic_years_table.php`
- `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
- `database/migrations/2026_12_09_225921_create_school_days_table.php`
- `database/migrations/2026_12_11_000001_create_subjects_table.php`
- `database/migrations/2026_12_11_000002_create_grading_schemes_table.php`
- `database/migrations/2026_12_13_000001_create_grade_level_subjects_table.php`
- `database/migrations/2026_12_13_000002_create_classrooms_table.php`
- `database/migrations/2026_12_13_000003_create_classroom_subjects_table.php`
- `database/migrations/2026_12_13_000004_create_teaching_assignments_table.php`
- `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
- `app/Models/GradeLevelSubject.php`
- `app/Models/Classroom.php`
- `app/Models/ClassroomSubject.php`
- `app/Models/TeachingAssignment.php`
- `app/Models/CalendarEvent.php`
- `app/Models/SchoolDay.php`
- `app/Enums/Shift.php`
- `app/Enums/AttendanceMode.php`
- `database/factories/GradeLevelSubjectFactory.php`
- `database/factories/ClassroomFactory.php`
- `database/factories/ClassroomSubjectFactory.php`
- `database/factories/TeachingAssignmentFactory.php`
- `tests/Feature/Tenancy/BelongsToTeamTest.php`
- `tests/Unit/ArchitectureTest.php`
