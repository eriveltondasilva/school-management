# Revisão do projeto contra o plano — Etapas 6 a 10: Fase 1 (Etapa 6)

**Escopo:** alunos (`students`), responsáveis (`guardians`) e matrícula (`enrollments`).

## Resumo

A etapa 6 implementa bem as unicidades, FKs compostas com `team_id`, índice de busca sem acento e a maioria dos CHECKs previstos no plano. Foram encontrados 3 problemas importantes (índice faltante para a FK composta de `classrooms` em `enrollments`, ausência de CHECK ligando `status` e `left_on` em `enrollments`, e `cpf_hash`/`public_token` fora de `#[Hidden]` e da pendência das notas) e 2 menores (uso de `today()` na `EnrollmentFactory` e inconsistência de `@property` e casts imutáveis nos models).

- **Crítico:** 0
- **Importante:** 3
- **Menor:** 2

## Cobertura

| Item do plano | Status | Evidência |
|---|---|---|
| `students`: soft delete, `registration_number` unique `(team_id, registration_number)` | OK | `database/migrations/2026_12_14_000001_create_students_table.php:29,31`; `app/Models/Student.php:31` |
| `students`: `public_token` UUID v4 unique global, não fillable | OK | `database/migrations/2026_12_14_000001_create_students_table.php:18`; `app/Models/Student.php:16-27,51-56` |
| `students`: `cpf` e `cpf_hash` nulos ou preenchidos juntos (CHECK) e unique parcial por team | OK | `database/migrations/2026_12_14_000001_create_students_table.php:37-38` |
| `students`: `birthplace_city`, `birthplace_state`, `nationality` nullable; `cpf` e `birth_certificate_number` cifrados | OK | `database/migrations/2026_12_14_000001_create_students_table.php:21-25`; `app/Models/Student.php:65-66` |
| `students`: índice GIN (`gin_trgm_ops`) com `immutable_unaccent(full_name)` | OK | `database/migrations/2026_12_14_000001_create_students_table.php:41-46` |
| `students`: `#[Hidden]` nos campos cifrados, `cpf_hash` e `public_token` | Divergente | `app/Models/Student.php:17-30`; `docs/notas-de-implementacao.md:15` (`cpf_hash` e `public_token` ausentes) |
| `guardians`: FK composta `(team_id, student_id)` com índice e `restrictOnDelete` | OK | `database/migrations/2026_12_14_000002_create_guardians_table.php:27-33` |
| `guardians`: filiação máx. 2 (`CHECK` posições 1/2 e unique parcial `(student_id, position) WHERE is_affiliation`) | OK | `database/migrations/2026_12_14_000002_create_guardians_table.php:37-38` |
| `guardians`: `relationship` (60), `phone` e `cpf` cifrados, sem soft delete | OK | `database/migrations/2026_12_14_000002_create_guardians_table.php:19-24`; `app/Models/Guardian.php:25-34` |
| `guardians`: `#[Hidden]` em `phone` e `cpf` | Pendente conhecido | `docs/notas-de-implementacao.md:15` |
| `enrollments`: `status`, `outcome`, `calculated_outcome`, `failure_reason` (`string` + CHECK + enum PHP) | OK | `database/migrations/2026_12_14_000003_create_enrollments_table.php:59-63`; `app/Enums/EnrollmentStatus.php`; `app/Enums/EnrollmentOutcome.php`; `app/Enums/FailureReason.php` |
| `enrollments`: FKs compostas `(team_id, student_id)` e `(team_id, academic_year_id, classroom_id)` | Divergente | `database/migrations/2026_12_14_000003_create_enrollments_table.php:38-45,54-55` (falta índice para a FK de `classrooms`) |
| `enrollments`: alvos de FKs compostas `unique(team_id, id)`, `unique(team_id, classroom_id, id)`, `unique(team_id, student_id, id)` | OK | `database/migrations/2026_12_14_000003_create_enrollments_table.php:49-51` |
| `enrollments`: índice único parcial `(student_id, academic_year_id) WHERE status = 'active' AND deleted_at IS NULL` | OK | `database/migrations/2026_12_14_000003_create_enrollments_table.php:79` |
| `enrollments`: CHECKs (`dates`, `result_only_when_active`, `outcome_override`, `final_attendance`, `imported_attendance_*`) | Divergente | `database/migrations/2026_12_14_000003_create_enrollments_table.php:64-72` (não impede `active` com `left_on`) |
| `enrollments`: colunas de resultado/override/frequência final fora de `#[Fillable]` | OK | `app/Models/Enrollment.php:18-30` |
| Models `Student`, `Guardian`, `Enrollment` com `BelongsToTeam`, `timestampsTz()` e `down()` | OK | `app/Models/Student.php:31`; `app/Models/Guardian.php:27`; `app/Models/Enrollment.php:33` |
| Actions de aluno e matrícula (calcular `cpf_hash`, bloquear soft delete com matrícula, troca de turma, `origin_school_name`) | Pendente conhecido | `docs/plano/02-cadastros.md:77-81`; `docs/notas-de-implementacao.md:10` |

## Achados

### E6-F1-01 — Importante
- **Regra do plano:** `docs/plano/01-fundacao.md` ("Multi-tenancy": "Toda FK tem índice") e verificação comum ("Toda FK tem índice que cubra as suas colunas na ordem").
- **Local:** `database/migrations/2026_12_14_000003_create_enrollments_table.php:42-45,54-55`.
- **O que acontece:** A FK composta `(team_id, academic_year_id, classroom_id)` referencia `classrooms(team_id, academic_year_id, id)`, mas o índice criado é `index(['team_id', 'classroom_id', 'status'])` (sem `academic_year_id` e em outra ordem). O outro índice composto (`['team_id', 'student_id', 'academic_year_id']`) também não cobre `(team_id, academic_year_id, classroom_id)`.
- **Correção sugerida:** Adicionar `$table->index(['team_id', 'academic_year_id', 'classroom_id'])` em `enrollments`, mantendo `index(['team_id', 'classroom_id', 'status'])` para consultas de alunos ativos na turma.

### E6-F1-02 — Importante
- **Regra do plano:** `docs/plano/02-cadastros.md` ("Matrícula": matrícula encerra por status com `left_on`; notas e frequência são calculadas no intervalo da matrícula).
- **Local:** `database/migrations/2026_12_14_000003_create_enrollments_table.php:59-72`.
- **O que acontece:** Os CHECKs atuais (`dates` e `result_only_when_active`) não vinculam `status` a `left_on`. O banco aceita matrícula com `status = 'active'` e `left_on` preenchido, bem como matrícula encerrada (`transferred`, `dropped`, `changed_classroom`) com `left_on IS NULL`.
- **Correção sugerida:** Adicionar `CHECK ((status = 'active') = (left_on IS NULL))` na migration de `enrollments` e registrar a regra na lista de CHECKs de `docs/plano/02-cadastros.md`.

### E6-F1-03 — Importante
- **Regra do plano:** `docs/plano/01-fundacao.md` ("Estrutura do código", "Privacidade (LGPD)") e `docs/notas-de-implementacao.md:15`.
- **Local:** `app/Models/Student.php:17-30`.
- **O que acontece:** `Student` não possui `#[Hidden]` nem `$hidden`. Enquanto a pendência em `docs/notas-de-implementacao.md:15` cita apenas os campos cifrados de `Student` e `Guardian`, `cpf_hash` (HMAC do CPF) e `public_token` (token da rota pública do QR) também são sensíveis e ficam expostos na serialização do model.
- **Correção sugerida:** Adicionar `#[Hidden(['cpf', 'cpf_hash', 'birth_certificate_number', 'public_token'])]` em `Student` (e `#[Hidden(['phone', 'cpf'])]` em `Guardian` quando a pendência for resolvida).

### E6-F1-04 — Menor
- **Regra do plano:** coerência entre factories de teste.
- **Local:** `database/factories/EnrollmentFactory.php:32` (em contraste com `database/factories/AcademicYearFactory.php:21-24`, `database/factories/AcademicPeriodFactory.php:23-24`, `database/factories/AttendanceFactory.php:30` e `database/factories/AssessmentFactory.php:41-43`).
- **O que acontece:** `EnrollmentFactory` define `'enrolled_on' => today()`, enquanto as demais factories fixam o ano letivo de 2026 (`2026-02-01` a `2026-12-18`, chamada em `2026-03-02`, avaliação em `2026-02-02` ou `2026-12-10`). Em 2026-12-30 (e a partir de 2027), `enrolled_on` nasce posterior ao fim do ano letivo e às datas de chamada e avaliação geradas pelas outras factories.
- **Correção sugerida:** Trocar `'enrolled_on' => today()` por `'enrolled_on' => '2026-02-02'` em `EnrollmentFactory`.

### E6-F1-05 — Menor
- **Regra do plano:** consistência com os demais models do projeto (`app/Models/AcademicPeriod.php:15-24,45-46`, `app/Models/Classroom.php:17-29,110`).
- **Local:** `app/Models/Student.php:28,64`, `app/Models/Guardian.php:24`, `app/Models/Enrollment.php:31,75-79`.
- **O que acontece:** `Student`, `Guardian` e `Enrollment` não têm bloco `@property` no PHPDoc, e `Student` (`birth_date => 'date'`) e `Enrollment` (`enrolled_on => 'date'`, `left_on => 'date'`, `outcome_override_at => 'datetime'`) usam casts mutáveis em vez de `immutable_date` / `immutable_datetime`.
- **Correção sugerida:** Adicionar os blocos `@property` nos três models e atualizar os casts de data/hora para `immutable_date` e `immutable_datetime`.

## Testes faltando

- Isolamento de `Guardian` entre duas escolas (teste de rota/escopo semelhante ao de `StudentTest` e `EnrollmentTest`).
- `restrictOnDelete` de `users` quando referenciado por `enrollments.outcome_override_by`.
- Cenário do futuro CHECK `(status = 'active') = (left_on IS NULL)` em `EnrollmentTest` (após correção de `E6-F1-02`).

## Dúvidas

Nenhuma.

## Pontos a confirmar

1. **`cpf_hash` e `public_token` não são `#[Hidden]`, e a pendência das notas fala só dos campos cifrados.**
   - **Confirmado.** `app/Models/Student.php:17-30` não tem `#[Hidden]` e `docs/notas-de-implementacao.md:15` menciona apenas os campos cifrados (registrado em `E6-F1-03`).
2. **O banco aceita matrícula `active` com `left_on` preenchido.**
   - **Confirmado.** `database/migrations/2026_12_14_000003_create_enrollments_table.php:59-72` não possui CHECK relacionando `status` e `left_on` (registrado em `E6-F1-02`).
3. **`EnrollmentFactory` usa `today()` em `enrolled_on`, enquanto o ano letivo e as datas de chamada e avaliação das outras factories são fixos em 2026.**
   - **Confirmado.** `database/factories/EnrollmentFactory.php:32` usa `today()`, enquanto `AcademicYearFactory.php:21-24`, `AcademicPeriodFactory.php:23-24`, `AttendanceFactory.php:30` e `AssessmentFactory.php:41-43` usam datas fixas em 2026 (registrado em `E6-F1-04`).
4. **`Student`, `Guardian` e `Enrollment` não têm `@property` nem usam os mesmos casts de data dos demais models.**
   - **Confirmado.** Os três models não têm `@property` e usam `date`/`datetime` mutáveis em `Student.php:64` e `Enrollment.php:75-79`, diferentemente de `AcademicPeriod.php:15-24,45-46` e `Classroom.php:17-29,110` (registrado em `E6-F1-05`).

## Arquivos lidos

- `docs/revisao/prompt-revisao-etapas-6-10.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/02-cadastros.md`
- `docs/notas-de-implementacao.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_13_000002_create_classrooms_table.php`
- `database/migrations/2026_12_14_000001_create_students_table.php`
- `database/migrations/2026_12_14_000002_create_guardians_table.php`
- `database/migrations/2026_12_14_000003_create_enrollments_table.php`
- `app/Models/Student.php`
- `app/Models/Guardian.php`
- `app/Models/Enrollment.php`
- `app/Models/AcademicPeriod.php`
- `app/Models/Classroom.php`
- `app/Enums/EnrollmentStatus.php`
- `app/Enums/EnrollmentOutcome.php`
- `app/Enums/FailureReason.php`
- `database/factories/StudentFactory.php`
- `database/factories/GuardianFactory.php`
- `database/factories/EnrollmentFactory.php`
- `database/factories/AcademicYearFactory.php`
- `database/factories/AcademicPeriodFactory.php`
- `database/factories/ClassroomFactory.php`
- `database/factories/AttendanceFactory.php`
- `database/factories/AssessmentFactory.php`
- `database/factories/AssessmentResultFactory.php`
- `tests/Helpers/Inserts.php`
- `tests/Feature/Students/StudentTest.php`
- `tests/Feature/Students/GuardianTest.php`
- `tests/Feature/Students/EnrollmentTest.php`
