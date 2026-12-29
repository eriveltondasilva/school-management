# Revisão — Fase 0: Visão Geral

## Resumo

Fotografia inicial do projeto cobrindo ferramentas de qualidade, inventário das etapas 1 a 5, ordem das migrations e aderência entre plano, notas de implementação e guidelines. Os checks automáticos (`composer check`, `composer security`, `bun run check`) passaram integralmente, com 124 testes Pest verdes. A ordem das 22 migrations acompanha `docs/plano/README.md`. Foram encontradas 3 divergências menores entre documentação/comentários e o código, além de ausência de testes dedicados às etapas 4 e 5 (parcialmente esperada pelas pendências).

**Contagem por severidade:** Crítico: 0 | Importante: 0 | Menor: 3

---

## Cobertura

| Item do plano / Fase 0 | Status | Evidência |
| --- | --- | --- |
| `composer check` (Pint, PHPStan, type coverage, Pest) | OK | Pint `passed`; PHPStan `0` erros (nível 8); type coverage `100.0 %`; Pest `124 passed` (`450 assertions`, `51599ms`). |
| `composer security` (`composer audit`, `bun audit`) | OK | Composer sem vulnerabilidades; `bun audit` checou 285 pacotes sem vulnerabilidades. |
| `bun run check` (`vp check`) | OK | `82` arquivos formatados e `75` arquivos sem warnings/erros de lint. |
| Mapeamento de arquivos (etapas 1 a 5) | OK | 22 migrations, 18 models, 14 factories, 8 actions, 12 enums e suítes de teste inventariados abaixo. |
| Ordem das migrations vs `docs/plano/README.md` | OK | Todas as migrations das etapas 1 a 5 seguem exatamente a sequência prevista em `docs/plano/README.md` (linhas 31–36). |
| Aderência de `docs/notas-de-implementacao.md` ao código e plano | Divergente | Divergências menores em `CurrentTeam` (singleton vs `#[Scoped]`), descrição de `composer test` vs `composer check` e existência de `CreateTeam.php` (ver achados `F0-01` a `F0-03`). |
| Aderência de `.ai/guidelines/project.md` ao código e plano | OK | Regras de papéis, multi-tenancy, convenções, PostgreSQL e UTC condizem com o plano; apenas um erro de digitação menor em `Conexão \pgsql` (linha 24). |
| Actions e testes dedicados às etapas 4 e 5 | Pendente conhecido | `docs/notas-de-implementacao.md` (linha 16) lista as Actions da etapa 4 e 5 e os testes de isolamento da etapa 5 como pendentes; na etapa 4 também não há suíte de testes dedicada. |

---

## Resultados dos Checks

- **`composer check`** (`composer.json`, linhas 98–103):
  - `pint --parallel --test`: `passed`
  - `phpstan analyse --memory-limit=2G`: `passed`, `0` erros (`phpstan.neon`, nível `8`)
  - `pest --type-coverage --min=100`: `Total: 100.0 %` (`0.79s`)
  - `php artisan test` (PostgreSQL `school_management_test`, `phpunit.xml` linhas 26–27): `124 passed`, `450 assertions`, `51599ms`
- **`composer security`** (`composer.json`, linhas 94–97):
  - `@composer audit`: `No security vulnerability advisories found.`
  - `bun audit`: `No vulnerabilities found (checked 285 packages)` (`747.00ms`)
- **`bun run check`** (`package.json`, linha 13 — `vp check`):
  - Formatação: `All 82 files are correctly formatted`
  - Lint/check: `Found no warnings or lint errors in 75 files`
  - Observação: `bun run types:check` (`bun check --no-script`) não integra `bun run check` (roda em `composer ci` e no workflow `.github/workflows/quality.yml`, linha 103); não foi executado nesta fase por não estar na lista da Fase 0.

---

## Inventário das Etapas 1 a 5

### Etapa 1 — Fundação, adaptação do kit e `super_admin`

- **Migrations (8):**
  - `database/migrations/0001_01_01_000000_create_users_table.php`
  - `database/migrations/0001_01_01_000001_create_cache_table.php`
  - `database/migrations/0001_01_01_000002_create_jobs_table.php`
  - `database/migrations/2024_01_01_000000_create_passkeys_table.php`
  - `database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php`
  - `database/migrations/2026_01_27_000001_create_teams_table.php`
  - `database/migrations/2026_01_27_000002_add_current_team_id_to_users_table.php`
  - `database/migrations/2026_12_04_204100_enable_postgres_extensions.php` (`unaccent`, `pg_trgm`, `btree_gist`)
- **Models (4):** `User`, `Team`, `Membership`, `TeamInvitation` (`app/Models/`)
- **Factories (3):** `UserFactory`, `TeamFactory`, `TeamInvitationFactory` (`database/factories/`)
- **Actions (7):**
  - `app/Actions/Fortify/ResetUserPassword.php`
  - `app/Actions/Teams/CreateInvitation.php`
  - `app/Actions/Teams/CreateSchool.php`
  - `app/Actions/Teams/CreateTeam.php`
  - `app/Actions/Teams/RegisterInvitedUser.php`
  - `app/Actions/Teams/RenewInvitation.php`
  - `app/Actions/Teams/SendInvitation.php`
- **Apoio / HTTP / Enums / Policies:** `TeamRole`, `TeamPermission`, `TeamPolicy`, `EnsureSuperAdmin`, `EnsureTeamMembership`, `SetTeamUrlDefaults`, `MakeSuperAdmin`, `SchoolController`, `SchoolInvitationController`, `AcceptInvitationController`, `TeamController`, `TeamInvitationController`, `TeamMemberController`, `routes/web.php`, `routes/admin.php`, `routes/settings.php`
- **Testes (18 arquivos):**
  - `tests/Feature/Admin/SchoolTest.php`
  - `tests/Feature/Auth/AcceptInvitationTest.php`, `AuthenticationTest.php`, `EmailVerificationTest.php`, `PasswordConfirmationTest.php`, `PasswordResetTest.php`, `TwoFactorChallengeTest.php`, `VerificationNotificationTest.php`
  - `tests/Feature/Console/MakeSuperAdminTest.php`
  - `tests/Feature/DashboardTest.php`, `ExampleTest.php`
  - `tests/Feature/Settings/ProfileUpdateTest.php`, `SecurityTest.php`
  - `tests/Feature/Teams/PruneExpiredTeamInvitationsTest.php`, `TeamInvitationTest.php`, `TeamMemberTest.php`, `TeamTest.php`
  - `tests/Unit/ExampleTest.php`

### Etapa 2 — Séries, assinantes e isolamento entre escolas

- **Migrations (2):**
  - `database/migrations/2026_12_08_000001_create_grade_levels_table.php`
  - `database/migrations/2026_12_08_000002_create_school_signatories_table.php`
- **Models (2 + infraestrutura):** `GradeLevel`, `SchoolSignatory` (`app/Models/`), além de `BelongsToTeam` (`app/Models/Concerns/BelongsToTeam.php`), `TeamScope` (`app/Models/Scopes/TeamScope.php`), `CurrentTeam` (`app/Support/CurrentTeam.php`), `MissingCurrentTeamException` (`app/Exceptions/MissingCurrentTeamException.php`) e `GradeLevelStage` (`app/Enums/GradeLevelStage.php`)
- **Factories (1):** `SchoolSignatoryFactory` (`GradeLevel` é global e populada via seed na própria migration)
- **Actions (0):** nenhuma
- **Testes (3 arquivos):**
  - `tests/Feature/GradeLevelTest.php`
  - `tests/Feature/Tenancy/BelongsToTeamTest.php`
  - `tests/Unit/ArchitectureTest.php`

### Etapa 3 — Ano letivo e calendário

- **Migrations (4):**
  - `database/migrations/2026_12_09_225416_create_academic_years_table.php`
  - `database/migrations/2026_12_09_225810_create_academic_periods_table.php`
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
  - `database/migrations/2026_12_09_225921_create_school_days_table.php`
- **Models (4 + enums):** `AcademicYear`, `AcademicPeriod`, `CalendarEvent`, `SchoolDay`; enums `CalendarEventEffect`, `CalendarEventType`
- **Factories (3):** `AcademicYearFactory`, `AcademicPeriodFactory`, `CalendarEventFactory` (`SchoolDay` é derivado por `SyncSchoolDays`)
- **Actions (1):** `app/Actions/Calendar/SyncSchoolDays.php`
- **Testes (1 arquivo):** `tests/Feature/Calendar/SyncSchoolDaysTest.php`

### Etapa 4 — Disciplinas e esquemas de avaliação

- **Migrations (3):**
  - `database/migrations/2026_12_11_000001_create_subjects_table.php`
  - `database/migrations/2026_12_11_000002_create_grading_schemes_table.php`
  - `database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php`
- **Models (3 + enums):** `Subject`, `GradingScheme`, `GradingSchemeConcept`; enums `CurriculumPart`, `GradingSchemeType`, `AveragingMethod`, `AnnualMethod`, `RecoveryMethod`
- **Factories (3):** `SubjectFactory`, `GradingSchemeFactory`, `GradingSchemeConceptFactory`
- **Actions (0):** nenhuma (pendente conforme `docs/notas-de-implementacao.md`, linha 16)
- **Testes (0):** nenhum arquivo de teste dedicado às tabelas/models da etapa 4

### Etapa 5 — Matriz, turmas e atribuições

- **Migrations (5):**
  - `database/migrations/2026_12_13_000001_create_grade_level_subjects_table.php`
  - `database/migrations/2026_12_13_000002_create_classrooms_table.php`
  - `database/migrations/2026_12_13_000003_create_classroom_subjects_table.php`
  - `database/migrations/2026_12_13_000004_create_teaching_assignments_table.php`
  - `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
- **Models (4 + enums):** `GradeLevelSubject`, `Classroom`, `ClassroomSubject`, `TeachingAssignment`; enums `AttendanceMode`, `Shift`
- **Factories (4):** `GradeLevelSubjectFactory`, `ClassroomFactory`, `ClassroomSubjectFactory`, `TeachingAssignmentFactory`
- **Actions (0):** nenhuma (pendente conforme `docs/notas-de-implementacao.md`, linha 16)
- **Testes (0 dedicados):** nenhum arquivo de teste dedicado para os models/isolamento da etapa 5 (apenas `SyncSchoolDaysTest` foi adaptado para usar `Classroom`)

---

## Ordem das Migrations vs Plano (`docs/plano/README.md`)

| Etapa no `README.md` | Ordem esperada no `README.md` | Migrations encontradas (ordem cronológica) | Situação |
| --- | --- | --- | --- |
| Etapa 1 | Kit adaptado (`teams`, `team_members`, `users.is_super_admin`, `timestampsTz()`) | `0001_01_01_*` (3), `2024_01_01_000000`, `2025_08_14_170933`, `2026_01_27_000001..000002`, `2026_12_04_204100` (`enable_postgres_extensions`) | OK (`enable_postgres_extensions` após o kit, conforme explicado em `docs/notas-de-implementacao.md`, linha 42). |
| Etapa 2 | `grade_levels` + seed, `school_signatories` | `2026_12_08_000001_create_grade_levels_table`, `2026_12_08_000002_create_school_signatories_table` | OK |
| Etapa 3 | `academic_years`, `academic_periods`, `calendar_events`, `school_days` | `2026_12_09_225416_create_academic_years_table`, `2026_12_09_225810_create_academic_periods_table`, `2026_12_09_225842_create_calendar_events_table`, `2026_12_09_225921_create_school_days_table` | OK (`calendar_events` antes de `school_days`). |
| Etapa 4 | `subjects`, `grading_schemes`, `grading_scheme_concepts` | `2026_12_11_000001_create_subjects_table`, `2026_12_11_000002_create_grading_schemes_table`, `2026_12_11_000003_create_grading_scheme_concepts_table` | OK |
| Etapa 5 | `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`, FKs de `classroom_id` no calendário | `2026_12_13_000001_create_grade_level_subjects_table`, `2026_12_13_000002_create_classrooms_table`, `2026_12_13_000003_create_classroom_subjects_table`, `2026_12_13_000004_create_teaching_assignments_table`, `2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables` | OK |

---

## Achados

### `F0-01` — Divergência sobre registro de `CurrentTeam` como singleton vs `#[Scoped]`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 21): `CurrentTeam` com escopo por request/job (`#[Scoped]`).
- **Local no código:** `docs/notas-de-implementacao.md` (linha 12), `app/Support/CurrentTeam.php` (linhas 12–14) e `app/Providers/AppServiceProvider.php` (linhas 17–20).
- **O que acontece:** As notas chamam `CurrentTeam` de "singleton `CurrentTeam`" e o docblock da classe diz `"Bound as a singleton in AppServiceProvider."`, enquanto `AppServiceProvider::register()` está vazio e a classe usa `#[Scoped]`.
- **Correção sugerida:** Atualizar `docs/notas-de-implementacao.md` e o docblock de `CurrentTeam` para refletir `#[Scoped]` (a ser confirmado em detalhes na Fase 2).

### `F0-02` — Documentação de `composer test` nas notas diverge do `composer.json`
- **Severidade:** Menor
- **Regra do plano:** `docs/notas-de-implementacao.md` deve refletir com precisão o estado e os scripts do ambiente (`docs/plano/README.md`, linha 12 e regra 4).
- **Local no código:** `docs/notas-de-implementacao.md` (linha 24) vs `composer.json` (linhas 80–103).
- **O que acontece:** A linha 24 das notas afirma: `"O composer test também roda pest --type-coverage --min=100 (test:types), entre o PHPStan e o artisan test."` No `composer.json`, porém, `test` executa apenas `@php artisan config:clear` e `@php artisan test`; quem executa `lint`, `types`, `types:coverage` (`pest --type-coverage --min=100`) e `test` é `composer check` (não há script `test:types`).
- **Correção sugerida:** Remover a frase desatualizada da linha 24 de `docs/notas-de-implementacao.md`, já que a primeira frase da mesma linha já descreve corretamente `composer check` e `composer test`.

### `F0-03` — Formatação/typo menor em `.ai/guidelines/project.md` e nota sobre `CreateTeam` / `ArchitectureTest`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Convenções` (linhas 52–53) e `docs/plano/README.md` (regra 4: `project.md` resume o plano).
- **Local no código:** `.ai/guidelines/project.md` (linha 24), `app/Actions/Teams/CreateTeam.php` (linhas 9–18), `tests/Unit/ArchitectureTest.php` (linhas 61–68).
- **O que acontece:** Em `.ai/guidelines/project.md` linha 24 há a string `` `Conexão \pgsql` com `timezone` UTC (`config/database.php`), igual ao app.` `` (barra invertida e crase sobrando). Adicionalmente, enquanto `docs/notas-de-implementacao.md` (linha 10) afirma que o código morto de criar escola foi removido, `app/Actions/Teams/CreateTeam.php` permanece presente no repositório (a confirmar na Fase 1 se ainda tem uso ou é resquício), e em `ArchitectureTest.php` a checagem de controllers sem consulta direta ao banco segue comentada/desativada (`TODO`).
- **Correção sugerida:** Limpar a formatação na linha 24 de `.ai/guidelines/project.md`; avaliar `CreateTeam.php` na Fase 1 e manter visibilidade sobre o `TODO` em `ArchitectureTest.php` na Fase 2.

---

## Áreas de Maior Risco para as Próximas Fases

1. **Fase 1 (Fundação, kit e `super_admin`):**
   - Fluxo de convites (`TeamInvitationController` vs `CreateInvitation`/`SendInvitation`) e validade; proteção de último admin sob concorrência; rotas de `settings/teams` vs `admin/schools`; colunas de timestamp sem fuso nas tabelas do kit (`users.email_verified_at`, `two_factor_confirmed_at`, `passkeys.*` vistas em `docs/database/schema.md`, linhas 181–183, 326, 334).
2. **Fase 2 (Séries, assinantes e isolamento entre escolas):**
   - Ordem entre `SubstituteBindings` e `EnsureTeamMembership` (já apontada em `docs/notas-de-implementacao.md`, linha 40, e crítica antes da entrada de rotas escolares com binding na etapa 6); comportamento de `CurrentTeam` (`#[Scoped]`) em jobs/comandos e cobertura real de `ArchitectureTest.php` (inclusive regra comentada de controllers e lista `withoutGlobalScope`).
3. **Fase 3 (Ano letivo e calendário):**
   - Integridade multi-tenant nas FKs de `academic_periods`, `calendar_events` e `school_days` para `academic_years` (FK simples em `schema.md`, linhas 20, 58, 207, em vez de FK composta com `team_id`); indexação completa das FKs começando por `team_id`; e toda a lógica transacional/idempotência de `SyncSchoolDays` (precedência de turma, sobreposições e recusa com chamada quando implementada a etapa 8).
4. **Fase 4 (Disciplinas e esquemas de avaliação):**
   - Ausência total de testes específicos da etapa 4 até o momento; `CHECK` constraints em `grading_schemes` e `grading_scheme_concepts` (especialmente armadilhas com `NULL` em SQL no PostgreSQL), defaults de `averaging_method`/`annual_method`/`decimal_places` em esquemas de conceito (pendência aberta nas notas) e FK composta/índice parcial de limiar.
5. **Fase 5 (Matriz, turmas e atribuições):**
   - Ausência de testes dedicados e de testes de isolamento entre escolas (já marcada como pendência nas notas); validação de papel (`admin` ou `teacher`) em `homeroom_teacher_id` e `teaching_assignments.user_id`; FKs compostas e prontidão estrutural de `classrooms`, `classroom_subjects` e índices para receber `enrollments` na etapa 6.

---

## Testes Faltando (panorama da Fase 0)

- **Etapa 4:** sem suíte de testes própria cobrindo constraints de banco, enums, casts e factories de `subjects`, `grading_schemes` e `grading_scheme_concepts`.
- **Etapa 5:** sem suíte de testes própria cobrindo `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`, FKs de turma no calendário e isolamento entre escolas (já listado como pendência em `docs/notas-de-implementacao.md`, linha 16).
*(Cenários detalhados por regra serão levantados nas Fases 1 a 5.)*

---

## Dúvidas e Pontos a Confirmar

- **Dúvida:** `app/Actions/Teams/CreateTeam.php` ainda é utilizado por `CreateSchool` ou por testes, ou restou como código morto após a adaptação do kit? (Verificar na Fase 1.)
- **Dúvida:** `bun run types:check` (`bun check --no-script`) passa no estado atual? (Não executado na Fase 0 por não constar entre os comandos solicitados para esta fase.)
- **Pontos a confirmar (para as próximas fases):** os suspeitos listados em `docs/revisao/prompt-revisao-etapas-1-5.md` para as Fases 1, 2 e 3 permanecem em aberto para verificação nas respectivas fases (na Fase 0 não foi feita análise profunda das implementações).

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/02-cadastros.md`
- `docs/plano/03-grade-e-frequencia.md`
- `docs/plano/04-avaliacao-e-fechamento.md`
- `docs/plano/05-documentos-e-acesso.md`
- `docs/notas-de-implementacao.md`
- `.ai/guidelines/project.md`
- `docs/database/schema.md`
- `composer.json`
- `package.json`
- `phpstan.neon`
- `pint.json`
- `phpunit.xml`
- `.github/workflows/quality.yml`
- `.github/workflows/tests.yml`
- `config/app.php`
- `config/database.php`
- `config/fortify.php`
- `bootstrap/app.php`
- `routes/web.php`
- `routes/admin.php`
- `routes/settings.php`
- `app/Providers/AppServiceProvider.php`
- `app/Support/CurrentTeam.php`
- `app/Http/Middleware/EnsureTeamMembership.php`
- `app/Http/Middleware/SetTeamUrlDefaults.php`
- `app/Http/Controllers/Teams/TeamController.php`
- `app/Actions/Teams/CreateTeam.php`
- `app/Policies/TeamPolicy.php`
- `app/Models/Concerns/BelongsToTeam.php`
- `app/Models/Scopes/TeamScope.php`
- `app/Models/Team.php`
- `app/Models/User.php`
- `app/Enums/TeamRole.php`
- `app/Enums/TeamPermission.php`
- `database/migrations/2026_12_04_204100_enable_postgres_extensions.php`
- `database/factories/UserFactory.php`
- `database/factories/ClassroomFactory.php`
- `database/factories/CalendarEventFactory.php`
- `tests/Unit/ArchitectureTest.php`
