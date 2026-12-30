# Revisão — Fase 3: Chamada, avaliações e notas (Etapa 8)

## Resumo

Schema, models, enums e constraints de `attendances`, `assessments` e `assessment_results` aderem bem ao plano (parciais de chamada e recuperação, CHECKs de justificativa, peso, período e nota/conceito, `#[Hidden]` em `justified_reason` e `restrictOnDelete`). Os únicos desvios são a falta de índices cobrindo as FKs compostas com `classroom_id` em `attendances` e `assessment_results`, e a incoerência de datas nas factories em relação ao `enrolled_on` de `EnrollmentFactory`.

**Contagem por severidade:** 0 Crítico | 2 Importante | 1 Menor

---

## Cobertura

| Item do plano | Status | Evidência |
|---|---|---|
| `attendances`: estrutura, `timestampsTz()`, `down()`, `restrictOnDelete` | OK | `database/migrations/2026_12_16_000001_create_attendances_table.php:14-36, 61-64` |
| `attendances`: `status` e `justified_reason` (`string` + CHECK + enum PHP) | OK | `database/migrations/2026_12_16_000001_create_attendances_table.php:44-45`; `app/Enums/AttendanceStatus.php:7-11`; `app/Enums/JustifiedAbsenceReason.php:7-14` |
| `attendances`: CHECK de justificativa e de chamada diária/por aula | OK | `database/migrations/2026_12_16_000001_create_attendances_table.php:46-48` |
| `attendances`: dois índices únicos parciais (`daily` e `lesson`) | OK | `database/migrations/2026_12_16_000001_create_attendances_table.php:56-57` |
| `attendances`: FKs compostas com `team_id` e `classroom_id` | OK | `database/migrations/2026_12_16_000001_create_attendances_table.php:28-36` |
| `attendances`: índices cobrindo todas as FKs na ordem | Divergente | `database/migrations/2026_12_16_000001_create_attendances_table.php:28-31, 38-41` (ver `E8-F3-01`) |
| `Attendance` model (`BelongsToTeam`, `fillable`, `#[Hidden(['justified_reason'])]`, casts, relações) | OK | `app/Models/Attendance.php:29-84` |
| `assessments`: estrutura, `timestampsTz()`, `down()`, `restrictOnDelete` | OK | `database/migrations/2026_12_16_000002_create_assessments_table.php:14-32, 56-59` |
| `assessments`: `type` (`string` + CHECK + `AssessmentType`), `weight > 0`, CHECK `final_recovery` x `academic_period_id` | OK | `database/migrations/2026_12_16_000002_create_assessments_table.php:41-45`; `app/Enums/AssessmentType.php:7-11` |
| `assessments`: uniques parciais de recuperação (`period_recovery` e `final_recovery`) | OK | `database/migrations/2026_12_16_000002_create_assessments_table.php:51-52` |
| `assessments`: FKs compostas, target unique e índices cobrindo FKs na ordem | OK | `database/migrations/2026_12_16_000002_create_assessments_table.php:25-38` |
| `Assessment` model (`BelongsToTeam`, `fillable`, casts, relações) | OK | `app/Models/Assessment.php:28-87` |
| `assessment_results`: estrutura, `timestampsTz()`, `down()`, `restrictOnDelete` | OK | `database/migrations/2026_12_16_000003_create_assessment_results_table.php:14-36, 47-50` |
| `assessment_results`: CHECK `score` ou `concept_id`, unique `(assessment_id, enrollment_id)` | OK | `database/migrations/2026_12_16_000003_create_assessment_results_table.php:38, 44` |
| `assessment_results`: FKs compostas com `classroom_id` para `assessments` e `enrollments` | OK | `database/migrations/2026_12_16_000003_create_assessment_results_table.php:25-32` |
| `assessment_results`: índices cobrindo todas as FKs na ordem | Divergente | `database/migrations/2026_12_16_000003_create_assessment_results_table.php:25-32, 38-41` (ver `E8-F3-02`) |
| `AssessmentResult` model (`BelongsToTeam`, `fillable`, casts, relações) | OK | `app/Models/AssessmentResult.php:25-76` |
| Coerência de datas das factories (`AttendanceFactory`, `AssessmentResultFactory` vs `EnrollmentFactory`) | Divergente | `database/factories/AttendanceFactory.php:31`; `database/factories/AssessmentFactory.php:42-44`; `database/factories/EnrollmentFactory.php:30` (ver `E8-F3-03`) |
| Cálculo de frequência (`ExpectedLessonsResolver`, `total`, `presentes`, limite bruto) | Pendente conhecido | `docs/plano/03-grade-e-frequencia.md` ("Frequência") |
| Regras de Actions da chamada (aula prevista/extra, `attendance_mode`, permissões, período/ano fechado, `sharedLock()`) | Pendente conhecido | `docs/plano/03-grade-e-frequencia.md` ("Frequência" e "Actions: o que o banco não garante") |
| Visibilidade de `justified_reason` em Resources/Policies/logs | Pendente conhecido | `docs/plano/03-grade-e-frequencia.md` ("Frequência") |
| `PeriodAverageCalculator`, prévia na tela, cálculo de médias e recuperação | Pendente conhecido | `docs/plano/04-avaliacao-e-fechamento.md` ("Avaliações e notas" e "Recuperação") |
| Regras de Actions de avaliação e nota (`date` no período/ano, período/disciplina/conceito da turma, escala, recuperação, `sharedLock()`) | Pendente conhecido | `docs/plano/04-avaliacao-e-fechamento.md` ("Actions: o que o banco não garante") |
| Travamento do esquema na primeira avaliação lançada e painel de pendências | Pendente conhecido | `docs/plano/04-avaliacao-e-fechamento.md` ("Fechamento e resultado" e "Actions: o que o banco não garante") |

---

## Achados

### `E8-F3-01` — FK composta com `classroom_id` sem índice em `attendances`
- **Severidade:** Importante
- **Regra do plano:** `AGENTS.md` ("Toda FK indexada") e checklist da revisão ("Toda FK tem índice que cubra as suas colunas na ordem?").
- **Local:** `database/migrations/2026_12_16_000001_create_attendances_table.php:28-31, 38-41`
- **O que acontece:** A FK composta `['team_id', 'classroom_id', 'enrollment_id']` que referencia `enrollments(['team_id', 'classroom_id', 'id'])` não possui índice cobrindo essas três colunas na ordem. Os índices existentes são `(team_id, classroom_id, date)`, `(team_id, enrollment_id, date)`, `(team_id, classroom_id, subject_id)`, `(recorded_by)` e os dois índices parciais iniciados por `enrollment_id`.
- **Correção sugerida:** Adicionar `$table->index(['team_id', 'classroom_id', 'enrollment_id']);` na migration de `attendances`.

### `E8-F3-02` — FKs compostas com `classroom_id` sem índice em `assessment_results`
- **Severidade:** Importante
- **Regra do plano:** `AGENTS.md` ("Toda FK indexada") e checklist da revisão ("Toda FK tem índice que cubra as suas colunas na ordem?").
- **Local:** `database/migrations/2026_12_16_000003_create_assessment_results_table.php:25-32, 38-41`
- **O que acontece:** As duas FKs compostas `['team_id', 'classroom_id', 'assessment_id']` (para `assessments`) e `['team_id', 'classroom_id', 'enrollment_id']` (para `enrollments`) não possuem índices cobrindo suas colunas na ordem. O unique existente é `(assessment_id, enrollment_id)` e o índice de matrícula é `(team_id, enrollment_id)`, sem `classroom_id`.
- **Correção sugerida:** Adicionar `$table->index(['team_id', 'classroom_id', 'assessment_id']);` e `$table->index(['team_id', 'classroom_id', 'enrollment_id']);` na migration de `assessment_results`.

### `E8-F3-03` — `AttendanceFactory` e `AssessmentResultFactory` geram lançamento anterior ao `enrolled_on` da matrícula
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/03-grade-e-frequencia.md` ("Frequência": cálculo dentro do intervalo da matrícula) e `docs/plano/04-avaliacao-e-fechamento.md` ("Avaliações e notas": pendência para aluno matriculado na data da avaliação).
- **Local:** `database/factories/AttendanceFactory.php:28-31`; `database/factories/AssessmentFactory.php:42-44`; `database/factories/AssessmentResultFactory.php:24-30`; `database/factories/EnrollmentFactory.php:30`
- **O que acontece:** `AttendanceFactory` fixa `'date' => '2026-03-02'` e `AssessmentFactory` usa `academic_periods.start_date` (`'2026-02-02'` em `AcademicPeriodFactory.php:26`), enquanto `EnrollmentFactory` define `'enrolled_on' => today()`. Como `today()` (atualmente `2026-12-30`) é posterior a fevereiro/março de 2026, as factories padrão de `Attendance` e `AssessmentResult` criam registros com data anterior à matrícula do aluno.
- **Correção sugerida:** Alinhar as datas padrão das factories (por exemplo, fazer `EnrollmentFactory` usar uma data coerente com o início do ano letivo 2026 quando não informada, ou ajustar `AttendanceFactory` / `AssessmentResultFactory` para usar data compatível com `enrolled_on`).

---

## Testes faltando

- **Isolamento multi-tenant (`BelongsToTeam`):** `Attendance`, `Assessment` e `AssessmentResult` não possuem teste de isolamento entre duas escolas (consulta, `find` e `delete` via model com `CurrentTeam`, como em `tests/Feature/Tenancy/AcademicModelsIsolationTest.php`).
- **`AttendanceConstraintsTest.php`:**
  - `attendances_status_check` (valor inválido de `status`).
  - `attendances_lesson_number_check` (`lesson_number <= 0`).
  - `restrictOnDelete` em `enrollments`, `classroom_subjects` e `users` (`recorded_by`) quando referenciados por `attendances`.
- **`AssessmentConstraintsTest.php`:**
  - `assessments_type_check` (valor inválido de `type`).
  - `restrictOnDelete` em `classroom_subjects`, `academic_periods` e `users` (`created_by`) quando referenciados por `assessments`.
- **`AssessmentResultConstraintsTest.php`:**
  - Rejeição de FK composta quando `assessment_id` ou `enrollment_id` pertence a outra escola.
  - `restrictOnDelete` em `enrollments`, `grading_scheme_concepts` e `users` (`recorded_by`) quando referenciados por `assessment_results`.

---

## Dúvidas

Nenhuma.

---

## Pontos a confirmar

1. **FKs compostas com `classroom_id` em `attendances` e `assessment_results` sem índice correspondente:** **Confirmado** (`E8-F3-01` e `E8-F3-02`). Em `attendances`, falta índice para `(team_id, classroom_id, enrollment_id)`. Em `assessment_results`, faltam índices para `(team_id, classroom_id, assessment_id)` e `(team_id, classroom_id, enrollment_id)`.
2. **O banco aceita, na mesma data e matrícula, chamada diária e chamada por aula. O plano deixa isso para a Action?** **Confirmado.** Os dois índices únicos parciais (`attendances_daily_unique` com `WHERE lesson_number IS NULL` e `attendances_lesson_unique` com `WHERE lesson_number IS NOT NULL`) são disjuntos, permitindo ambos os registros na mesma `(enrollment_id, date)`. O plano (`docs/plano/03-grade-e-frequencia.md`) define exatamente esses dois índices no banco e deixa a validação do modo da turma (`attendance_mode` em `classrooms`) e da aula prevista/extra para as Actions.
3. **`AssessmentResultFactory` e `AttendanceFactory` geram lançamento anterior ao `enrolled_on` da matrícula:** **Confirmado** (`E8-F3-03`). `AttendanceFactory` usa `'2026-03-02'` e `AssessmentResultFactory` herda `academic_periods.start_date` (`'2026-02-02'`), enquanto `EnrollmentFactory` usa `today()`.

---

## Arquivos lidos

- `docs/revisao/prompt-revisao-etapas-6-10.md`
- `docs/plano/README.md`
- `docs/notas-de-implementacao.md`
- `docs/plano/03-grade-e-frequencia.md`
- `docs/plano/04-avaliacao-e-fechamento.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_16_000001_create_attendances_table.php`
- `database/migrations/2026_12_16_000002_create_assessments_table.php`
- `database/migrations/2026_12_16_000003_create_assessment_results_table.php`
- `app/Models/Attendance.php`
- `app/Models/Assessment.php`
- `app/Models/AssessmentResult.php`
- `app/Enums/AttendanceStatus.php`
- `app/Enums/JustifiedAbsenceReason.php`
- `app/Enums/AssessmentType.php`
- `database/factories/AttendanceFactory.php`
- `database/factories/AssessmentFactory.php`
- `database/factories/AssessmentResultFactory.php`
- `database/factories/EnrollmentFactory.php`
- `database/factories/AcademicPeriodFactory.php`
- `tests/Feature/Database/AttendanceConstraintsTest.php`
- `tests/Feature/Database/AssessmentConstraintsTest.php`
- `tests/Feature/Database/AssessmentResultConstraintsTest.php`
- `tests/Feature/TenancyHardeningTest.php`
- `tests/Feature/Tenancy/AcademicModelsIsolationTest.php`
- `tests/Feature/Tenancy/BelongsToTeamTest.php`
- `tests/Helpers/Inserts.php`
