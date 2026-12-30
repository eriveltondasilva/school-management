# Revisão — Fase 0: Visão Geral (Etapas 6 a 10)

## Resumo

Fotografia inicial do projeto após a conclusão das migrations, models, enums, factories e testes de schema das etapas 6 a 10. `composer check` (364 testes Pest, 99,8% de cobertura de tipos, Pint e PHPStan) e `bun run check` passaram; `composer security` falhou com 7 avisos em 5 pacotes. Dos 9 itens "corrigir antes da etapa 6" de `docs/revisao/consolidado.md`, 8 foram corrigidos e 1 permanece parcial (`C-08b` em `calendar_events`).

**Contagem por severidade:** Crítico: 0 | Importante: 1 | Menor: 0

---

## Resultado dos Comandos

| Comando | Status | Detalhes |
| --- | --- | --- |
| `composer check` | Passou (exit 0) | `pint --parallel --test`: passed; `phpstan analyse`: 0 errors; `pest --type-coverage --min=90`: Total 99,8% (`app/Support/VerificationCode.php` 75% em L10, L12); `pest`: 364 passed (1020 assertions, 162s). |
| `composer security` | Falhou (exit 1) | `composer audit`: 7 advisories em 5 pacotes — `egulias/email-validator` (2 high: `PKSA-q5t3-8g8c-p7t9`, `PKSA-vkg8-98zx-4wms`), `league/commonmark` (medium: `PKSA-xfng-ksst-nh51`), `nesbot/carbon` (medium: `PKSA-b3p7-s4gx-q5h5`; low: `PKSA-nd2j-dhbc-377c`), `nette/utils` (low: `PKSA-n1cr-865k-z8y6`), `spomky-labs/pki-framework` (medium: `PKSA-5fcg-ymjr-sx1z`). |
| `bun run check` | Passou (exit 0) | `vp check`: 83 arquivos formatados corretamente; 0 avisos, erros de lint ou erros de tipo em 76 arquivos. |

---

## Cobertura

| Item do plano / Fase 0 | Status | Evidência |
| --- | --- | --- |
| Execução de `composer check`, `composer security` e `bun run check` | OK | Todos executados; resultados registrados acima (`composer security` falhou com 7 advisories). |
| Mapeamento das etapas 6 a 10 | OK | Tabela confirmada pelas datas das migrations (`2026_12_14_*` a `2026_12_18_*`) e arquivos correspondentes abaixo. |
| Verificação dos itens "corrigir antes da etapa 6" (`consolidado.md`) | Divergente | 8 de 9 corrigidos (`C-01`, `C-02`, `C-03`, `C-05`, `C-06`, `C-07`, `C-08`, `C-10`); `C-08b` corrigido apenas em `school_days`, pendente em `calendar_events` (`E6-F0-01`). |
| Alinhamento de `docs/notas-de-implementacao.md` e `.ai/guidelines/project.md` com código e plano | OK | `CurrentTeam` (singleton removido das notas), `composer test` vs `composer check` (L24 das notas) e typo de `pgsql` (`.ai/guidelines/project.md` L24) já corrigidos. |

---

## Mapeamento das Etapas 6 a 10

O mapeamento inferido pela data das migrations foi **confirmado**:

| Etapa | Fase | Migrations (`database/migrations/`) | Models (`app/Models/`) | Enums (`app/Enums/`) | Factories (`database/factories/`) | Testes (`tests/Feature/`) |
| --- | --- | --- | --- | --- | --- | --- |
| **6** | 1 | `2026_12_14_000001_create_students_table.php`, `2026_12_14_000002_create_guardians_table.php`, `2026_12_14_000003_create_enrollments_table.php` | `Student`, `Guardian`, `Enrollment` | `EnrollmentStatus`, `EnrollmentOutcome`, `FailureReason` | `StudentFactory`, `GuardianFactory`, `EnrollmentFactory` | `Students/StudentTest.php`, `Students/GuardianTest.php`, `Students/EnrollmentTest.php` |
| **7** | 2 | `2026_12_15_000001_create_lesson_slots_table.php`, `2026_12_15_000002_create_classroom_timetables_table.php`, `2026_12_15_000003_create_timetable_entries_table.php`, `2026_12_15_000004_create_lesson_exceptions_table.php` | `LessonSlot`, `ClassroomTimetable`, `TimetableEntry`, `LessonException` | `Shift`, `LessonExceptionType` | `LessonSlotFactory`, `ClassroomTimetableFactory`, `TimetableEntryFactory`, `LessonExceptionFactory` | `Database/TimetableConstraintsTest.php`, `Database/TimetableFactoriesTest.php` |
| **8** | 3 | `2026_12_16_000001_create_attendances_table.php`, `2026_12_16_000002_create_assessments_table.php`, `2026_12_16_000003_create_assessment_results_table.php` | `Attendance`, `Assessment`, `AssessmentResult` | `AttendanceStatus`, `JustifiedAbsenceReason`, `AssessmentType` | `AttendanceFactory`, `AssessmentFactory`, `AssessmentResultFactory`, `Concerns/ResolvesAcademicPeriod.php` | `Database/AttendanceConstraintsTest.php`, `Database/AssessmentConstraintsTest.php`, `Database/AssessmentResultConstraintsTest.php` |
| **9** | 4 | `2026_12_17_000001_create_period_results_table.php`, `2026_12_17_000002_create_classroom_period_closures_table.php`, `2026_12_17_000003_create_subject_results_table.php`, `2026_12_17_000004_create_enrollment_period_remarks_table.php` | `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult`, `EnrollmentPeriodRemark` | `PeriodResultSource`, `RecoveryMethod`, `AnnualMethod` | `PeriodResultFactory`, `ClassroomPeriodClosureFactory`, `SubjectResultFactory`, `EnrollmentPeriodRemarkFactory` | `Database/ResultConstraintsTest.php` |
| **10** | 5 | `2026_12_18_000001_create_audit_logs_table.php`, `2026_12_18_000002_create_issued_documents_table.php` | `AuditLog`, `IssuedDocument` (+ `app/Support/VerificationCode.php`, MorphMap em `AppServiceProvider`) | `AuditAction`, `IssuedDocumentType` | `AuditLogFactory`, `IssuedDocumentFactory` | `Database/AuditLogConstraintsTest.php`, `Database/IssuedDocumentConstraintsTest.php` |

*(Isolamento multi-tenant transversal em `tests/Feature/Tenancy/AcademicModelsIsolationTest.php` e `BelongsToTeamTest.php`.)*

---

## Verificação do `docs/revisao/consolidado.md` ("Corrigir antes da etapa 6")

- **`C-01` (`ProfileController::destroy` e último admin):** Corrigido. `ProfileController::destroy` foi removido (`app/Http/Controllers/Settings/ProfileController.php`, 47 linhas) e `TeamMemberController` delega `update`/`destroy` para `UpdateMemberRole` e `RemoveMember` (`app/Http/Controllers/Teams/TeamMemberController.php:27,40`).
- **`C-02` (`super_admin` em convites e usuário sem escola):** Corrigido. `CreateTeamInvitationRequest` aplica `NotSuperAdminEmail` (`app/Http/Requests/Teams/CreateTeamInvitationRequest.php:34`), `ValidTeamInvitation` bloqueia `is_super_admin` (`app/Rules/ValidTeamInvitation.php:32`) e `RedirectsToCurrentTeam` redireciona para `home.redirect` quando `$team === null` (`app/Http/Responses/Concerns/RedirectsToCurrentTeam.php:22-24`).
- **`C-03` (`redirectUsersTo` e `super_admin`):** Corrigido em `bootstrap/app.php:38` (`$middleware->redirectUsersTo('/dashboard')`), compatível com `config/fortify.php:78` e `home.redirect`.
- **`C-05` (colunas `timestampTz` do starter kit):** Corrigido em `0001_01_01_000000_create_users_table.php:20,30`, `0001_01_01_000002_create_jobs_table.php:46`, `2024_01_01_000000_create_passkeys_table.php:22-23` e `2025_08_14_170933_add_two_factor_columns_to_users_table.php:19`.
- **`C-06` (índice em `users.current_team_id`):** Corrigido em `2026_01_27_000002_add_current_team_id_to_users_table.php:23` (`$table->index('current_team_id')`).
- **`C-07` (`EnsureTeamMembership` antes de `SubstituteBindings`):** Corrigido em `bootstrap/app.php:32-35` (`prependToPriorityList`).
- **`C-08` (FK composta `['team_id', 'academic_year_id']`):** Corrigido em `academic_periods` (`2026_12_09_225810:25-28`), `calendar_events` (`2026_12_09_225842:29-32`) e `school_days` (`2026_12_09_225921:26-29`).
- **`C-08b` (índices em `school_days` e `calendar_events`):** Parcialmente corrigido. `school_days` ganhou `$table->index(['team_id', 'academic_year_id', 'classroom_id'])` (`2026_12_09_225921:32`), mas **`calendar_events` continua sem esse índice** (`E6-F0-01`).
- **`C-10` (`TeamName` em `StoreSchoolRequest`):** Corrigido em `app/Http/Requests/Admin/StoreSchoolRequest.php:20`.

---

## Achados

### `E6-F0-01` — Importante: `calendar_events` ainda sem índice para a FK composta `(team_id, academic_year_id, classroom_id)`

- **Regra do plano:** `docs/plano/01-fundacao.md` (Multi-tenancy / Convenções: toda FK indexada, índices de consulta começando por `team_id`) e `docs/revisao/consolidado.md` (`C-08b`, item 3 de "Corrigir antes da etapa 6").
- **Local no código:** `database/migrations/2026_12_09_225842_create_calendar_events_table.php:34-36` e `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php:18-24`.
- **O que acontece:** A migration `2026_12_13_000005` adiciona a FK composta `(['team_id', 'academic_year_id', 'classroom_id'])` -> `classrooms(['team_id', 'academic_year_id', 'id'])` em `calendar_events` e `school_days`. Em `school_days`, o índice `['team_id', 'academic_year_id', 'classroom_id']` foi adicionado, mas em `calendar_events` os únicos índices são `['team_id', 'academic_year_id', 'start_date']`, `['classroom_id']` e `['created_by']`. Sem um índice que cubra `(team_id, academic_year_id, classroom_id)` na ordem, verificações de integridade referencial (delete/update em `classrooms`) e consultas filtradas por turma em eventos do calendário não contam com índice composto adequado.
- **Correção sugerida:** Adicionar `$table->index(['team_id', 'academic_year_id', 'classroom_id'])` em `calendar_events` (em `2026_12_13_000005` ou na própria migration de criação após ajuste, conforme convenção do projeto antes da produção).

---

## Áreas de Maior Risco para as Próximas Fases

1. **Fase 1 (Etapa 6 — `students`, `guardians`, `enrollments`):**
   - Exposição de dados pessoais/sensíveis na serialização (`cpf_hash`, `public_token` e campos cifrados de `Student`/`Guardian`).
   - Regras de `CHECK` e índices parciais de `enrollments` (coerência entre `status`, `outcome`, `left_on` e unicidade de matrícula ativa).
   - Coerência de datas/anos nas factories (`enrolled_on` vs ano letivo 2026 das demais etapas).
2. **Fase 2 (Etapa 7 — Grade de horários e exceções):**
   - `CHECK`s de `lesson_exceptions` envolvendo `substitute_user_id` (risco de conceder acesso à turma em aula `cancelled`/`extra`).
   - Índices cobrindo FKs compostas (`timetable_entries` -> `classroom_timetables`) e colisões em `LessonSlotFactory`.
3. **Fase 3 (Etapa 8 — Chamada, avaliações e notas):**
   - Índices das FKs compostas com `classroom_id` em `attendances` e `assessment_results`.
   - Convivência de chamada diária e por aula na mesma data/matrícula e coerência de datas nas factories (`enrolled_on`).
4. **Fase 4 (Etapa 9 — Fechamento, resultados e parecer):**
   - Combinações válidas e inválidas de `source`, `original_source`, `score`/`concept_id` e `closed_at` em `period_results` e `subject_results` (especialmente `pending`, `exempt`, `imported`, `carried_over` e rascunho/reabertura).
   - Coerência de `grading_scheme_id` entre turma e `concept_id` nas factories.
5. **Fase 5 (Etapa 10 — Auditoria e documentos):**
   - Cobertura completa de `AuditAction` em relação ao plano e funcionamento do trigger append-only em `audit_logs`.
   - Impacto de `enforceMorphMap` sobre models externos/pacotes (ex.: `Passkey`, notificações).
   - Suporte do schema atual de `issued_documents` para emissão de PDF e rota pública de verificação.

---

## Testes Faltando

Nenhum específico da Fase 0 (cobertura detalhada de testes das etapas 6 a 10 será avaliada nas Fases 1 a 5).

---

## Dúvidas e Pontos a Confirmar

- **Dúvidas:** Nenhuma nesta fase.
- **Pontos a confirmar:** Não aplicável na Fase 0.

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-6-10.md`
- `docs/plano/README.md`
- `docs/notas-de-implementacao.md`
- `.ai/guidelines/project.md`
- `docs/revisao/consolidado.md`
- `composer.json`
- `bootstrap/app.php`
- `config/fortify.php`
- `app/Http/Requests/Admin/StoreSchoolRequest.php`
- `app/Http/Requests/Teams/CreateTeamInvitationRequest.php`
- `app/Http/Controllers/Teams/TeamMemberController.php`
- `app/Http/Controllers/Settings/ProfileController.php`
- `app/Http/Responses/Concerns/RedirectsToCurrentTeam.php`
- `app/Rules/UniqueTeamInvitation.php`
- `app/Rules/ValidTeamInvitation.php`
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/0001_01_01_000002_create_jobs_table.php`
- `database/migrations/2024_01_01_000000_create_passkeys_table.php`
- `database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php`
- `database/migrations/2026_01_27_000002_add_current_team_id_to_users_table.php`
- `database/migrations/2026_12_09_225810_create_academic_periods_table.php`
- `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
- `database/migrations/2026_12_09_225921_create_school_days_table.php`
- `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
