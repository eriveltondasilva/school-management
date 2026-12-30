# Revisão Consolidada — Etapas 1 a 5

## Resumo

Consolidação dos relatórios das Fases 0 a 5, com todos os achados **Importantes** reverificados diretamente no código (nenhum falso positivo descartado; apenas a suspeita sobre `CreateTeam.php` em `F0-03` foi descartada já na Fase 1, pois `CreateSchool` a utiliza). Não há achados **Críticos**. Foram consolidados **9 achados Importantes** (após unificar sobreposições) e **11 achados Menores**, além de problemas que só emergem na interseção entre etapas.

**Contagem por severidade (sem duplicatas):** Crítico: 0 | Importante: 9 | Menor: 11

> **Nota de reverificação:** Todos os 9 achados originalmente classificados como *Importante* (`F1-01`, `F1-02`, `F1-03`, `F1-04`, `F1-05`, `F1-06`, `F2-01`, `F3-01`, `F3-02`) foram reconferidos nos arquivos-fonte nesta Fase 6 e **confirmados**. `F3-02` e `F5-01` foram consolidados em um único item (`C-08`) por tratarem dos índices faltantes nas mesmas tabelas (`school_days` e `calendar_events`).

---

## Cobertura Consolidada

| Fase / Domínio | Relatório | Status geral | Achados consolidados |
| --- | --- | --- | --- |
| Fase 0 — Visão geral e checks | [fase-0.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-0.md) | `composer check`, `composer security` e `bun run check` verdes (124 testes Pest) | `C-09`, `C-15`, `C-16` (`F0-01` mesclado em `C-09`) |
| Fase 1 — Fundação, kit e `super_admin` | [fase-1.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-1.md) | 3 pontos suspeitos confirmados; lacunas em redirects, convites, último admin e fuso | `C-01` a `C-06`, `C-10`, `C-11`, `C-12` |
| Fase 2 — Séries, assinantes e isolamento | [fase-2.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-2.md) | `grade_levels`, `school_signatories`, `BelongsToTeam`, `TeamScope` e `CurrentTeam` OK; ordem de middleware pendente | `C-07`, `C-09`, `C-13` |
| Fase 3 — Ano letivo e calendário | [fase-3.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-3.md) | `SyncSchoolDays` e teste obrigatório OK; falha de FK composta e índices em `school_days` | `C-08`, `C-08b` (consolida `F3-02` + `F5-01`), `C-17` |
| Fase 4 — Disciplinas e esquemas de avaliação | [fase-4.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-4.md) | Schema, enums, CHECKs e factories aderentes ao plano; sem suíte de testes dedicada | `C-14` |
| Fase 5 — Matriz, turmas e atribuições | [fase-5.md](file:///D:/Code/laravel/school-management/docs/revisao/fase-5.md) | Schema pronto para etapa 6 (`enrollments`); índice da FK composta de turma no calendário | `C-08` (`F5-01`), `C-18`, `C-19` |

*(Pendentes já registrados em `docs/notas-de-implementacao.md` e itens de "Em aberto" / etapas 6–10 não foram contabilizados como achados.)*

---

## Achados (ordenados por severidade, sem duplicatas)

### Importantes

| ID | Origem | Reverificado | Resumo e evidência | Regra do plano |
| --- | --- | --- | --- | --- |
| **C-01** | `F1-01` | Confirmado | **Proteção do último admin sem lock e contornada por `ProfileController::destroy`.** `Team::isLastAdmin()` (`app/Models/Team.php`, L56–62) é consultado por `TeamMemberController::update` e `destroy` (`app/Http/Controllers/Teams/TeamMemberController.php`, L27–36, L50–54) fora de transação/lock. Em paralelo, `ProfileController::destroy` (`app/Http/Controllers/Settings/ProfileController.php`, L53–63) apaga o usuário direto, e `team_members.user_id` tem `cascadeOnDelete()` (`2026_01_27_000001_create_teams_table.php`, L38). | `01-fundacao.md` (Convenções, L46, L50); `notas-de-implementacao.md` (L10) |
| **C-02** | `F1-02` | Confirmado | **Aceite de convite permite vincular `super_admin` a uma escola e login após remoção total falha com 403.** `UniqueTeamInvitation` (`app/Rules/UniqueTeamInvitation.php`, L26–52) e `ValidTeamInvitation` (`app/Rules/ValidTeamInvitation.php`, L25–48) não verificam `is_super_admin`. Além disso, usuário sem escola redirecionado para login (`RedirectsToCurrentTeam::currentTeam()`, `app/Http/Responses/Concerns/RedirectsToCurrentTeam.php`, L27–38) recebe `abort_if(! $team, 403)`, e `invitations.decline` (`TeamInvitationController.php`, L94) redireciona para `dashboard` sem `{current_team}`. | `01-fundacao.md` (Papéis, L34; Convites, L13) |
| **C-03** | `F1-03` | Confirmado | **`config/fortify.php` (`home => '/dashboard'`) e `RedirectIfAuthenticated` incompatíveis com `{current_team}` e `super_admin`.** Não existe rota `/dashboard` (`config/fortify.php`, L78). `bootstrap/app.php` (L20–29) não configura `redirectUsersTo(...)`, levando `RedirectIfAuthenticated` a chamar `route('dashboard')` sem `{current_team}` (HTTP 500 para `super_admin` em rotas `guest`). | `01-fundacao.md` (Multi-tenancy, L23; Papéis, L34) |
| **C-04** | `F1-04` | Confirmado | **`TeamInvitationController::store` duplica `CreateInvitation` e `SendInvitation`.** O controller (`app/Http/Controllers/Teams/TeamInvitationController.php`, L27–44) cria o convite direto com `now()->addDays(3)` e envia a notificação sem usar as Actions existentes. `CreateTeamInvitationRequest` (`app/Http/Requests/Teams/CreateTeamInvitationRequest.php`, L21–31) não normaliza `email`. | `01-fundacao.md` (Convenções, L46) |
| **C-05** | `F1-05` | Confirmado | **Colunas de timestamp do starter kit sem fuso horário no PostgreSQL.** `users.email_verified_at` e `password_reset_tokens.created_at` (`0001_01_01_000000_create_users_table.php`, L20, L30), `failed_jobs.failed_at` (`0001_01_01_000002_create_jobs_table.php`, L46), `passkeys.last_used_at`/`timestamps()` (`2024_01_01_000000_create_passkeys_table.php`, L22–23) e `users.two_factor_confirmed_at` (`2025_08_14_170933_add_two_factor_columns_to_users_table.php`, L19) usam `timestamp`/`timestamps` em vez de `timestampTz`/`timestampsTz`. | `01-fundacao.md` (Convenções, L48) |
| **C-06** | `F1-06` | Confirmado | **FK `users.current_team_id` sem índice.** `2026_01_27_000002_add_current_team_id_to_users_table.php` (L16–22) cria a foreign key sem `->index()`. | `01-fundacao.md` (Multi-tenancy, L26) |
| **C-07** | `F2-01` | Confirmado | **`SubstituteBindings` roda antes de `EnsureTeamMembership`.** `bootstrap/app.php` (L20–29) não altera a prioridade de middlewares nem registra binding de `current_team`. Qualquer rota `{current_team}/.../{model}` com model que usa `BelongsToTeam` disparará `MissingCurrentTeamException` (HTTP 500) antes de `EnsureTeamMembership` definir `CurrentTeam`. | `01-fundacao.md` (Multi-tenancy, L23) |
| **C-08** | `F3-01` | Confirmado | **FK simples para `academic_years` em `academic_periods`, `calendar_events` e `school_days` permite vincular ano letivo de outra escola.** As três migrations (`2026_12_09_225810`, L17; `2026_12_09_225842`, L17; `2026_12_09_225921`, L17) usam `foreignId('academic_year_id')->constrained()` em vez de FK composta `(['team_id', 'academic_year_id'])` -> `academic_years(['team_id', 'id'])`. A FK composta da etapa 5 (`2026_12_13_000005`, L20–25) só atua quando `classroom_id IS NOT NULL` (`MATCH SIMPLE`). | `01-fundacao.md` (Multi-tenancy, L22, L24) |
| **C-08b** | `F3-02`, `F5-01` | Confirmado | **Índices faltantes em `school_days` e `calendar_events` para `team_id` e para a FK composta de turma.** Em `school_days` (`2026_12_09_225921`, L27–33), os únicos índices com `team_id` ou `classroom_id` são parciais e disjuntos — logo a FK `team_id` não tem índice completo e linhas de turma não têm índice começando por `team_id`. Além disso, a FK composta `(team_id, academic_year_id, classroom_id)` adicionada em `2026_12_13_000005` não recebeu índice composto correspondente em nenhuma das duas tabelas (`calendar_events` tem apenas `index('classroom_id')`, L31). | `01-fundacao.md` (Multi-tenancy, L26); `02-cadastros.md` (L24) |

### Menores

| ID | Origem | Resumo e evidência |
| --- | --- | --- |
| **C-09** | `F2-02`, `F0-01` | Docblock de `CurrentTeam` (`app/Support/CurrentTeam.php`, L12) diz `"Bound as a singleton in AppServiceProvider"` e `docs/notas-de-implementacao.md` (L12) chama de `"singleton CurrentTeam"`, mas a classe usa `#[Scoped]` e `AppServiceProvider::register()` está vazio. |
| **C-10** | `F1-07` | `StoreSchoolRequest` (`app/Http/Requests/Admin/StoreSchoolRequest.php`, L19) não aplica `new TeamName`, permitindo criar escola com nome/slug reservado (ex.: `admin`, `settings`), congelado na criação. |
| **C-11** | `F1-08` | `TeamMemberController::destroy` (`TeamMemberController.php`, L52–54) não usa `firstOrFail()` (retorna sucesso mesmo para usuário de outra escola) e `TeamInvitationController::destroy` (`TeamInvitationController.php`, L49–60) não impede excluir convite já aceito. |
| **C-12** | `F1-09` | Código morto residual do kit: `TeamPermission::AddMember`, `TeamPolicy::addMember`, `canAddMember` (`app/Enums/TeamPermission.php` L11, `TeamRole.php` L43, `TeamPolicy.php` L48–51, `TeamPermissions.php` L11, `HasTeams.php` L137, `teams.ts` L45) e `'Register'` em `resources/js/components/team-invitation-alert.tsx` (L9). |
| **C-13** | `F2-03` | Lacunas em `tests/Unit/ArchitectureTest.php`: busca case-sensitive por `'withoutGlobalScope'` apenas em `app/` (não cobre `routes/`/`database/` nem `newQueryWithoutScope`); `Actions`/`Models` não bloqueiam `'Illuminate\Http'`/`'Inertia'`; regra de controllers com `TODO` comentado. |
| **C-14** | `F4-01` | `grading_schemes_recovery_required_check` (`2026_12_11_000002_create_grading_schemes_table.php`, L49–51) permite `*_recovery_enabled = false` com `*_recovery_method` preenchido em esquema `numeric`. |
| **C-15** | `F0-02` | `docs/notas-de-implementacao.md` (L24) afirma erroneamente que `composer test` roda `pest --type-coverage --min=100 (test:types)`; quem roda isso é `composer check` (`composer.json`, L80–103). |
| **C-16** | `F0-03` | Typo de formatação em `.ai/guidelines/project.md` (L24): `` `Conexão \pgsql` com `timezone` UTC (`config/database.php`), igual ao app.` `` (barra invertida e crase extras). |
| **C-17** | `F3-03` | Ausência de Actions de `AcademicYear` e `AcademicPeriod` (disparo de `SyncSchoolDays` ao mudar datas de período e travas de `weight`/datas) não está listada nas pendências de `docs/notas-de-implementacao.md` (L16). |
| **C-18** | `F5-02` | `CalendarEvent` (`app/Models/CalendarEvent.php`) e `SchoolDay` (`app/Models/SchoolDay.php`) não expõem a relação `classroom()` (`SchoolDay` também não expõe `academicYear()` nem `calendarEvent()`). |
| **C-19** | `F5-03` | `TeachingAssignmentFactory` (`database/factories/TeachingAssignmentFactory.php`, L24–35) lê `$attributes['classroom_id']` diretamente no closure de `subject_id` (frágil se sobrescrito com factory/instância). |

---

## Falsos Positivos / Itens Descartados

- **`app/Actions/Teams/CreateTeam.php` como código morto (suspeita da Fase 0 em `F0-03`):** **Descartado** na Fase 1. `CreateTeam` é chamado por `CreateSchool::handle()`.

---

## Problemas que só aparecem entre etapas

1. **Etapa 1 × Etapa 2 (`C-07` — `SubstituteBindings` vs `EnsureTeamMembership`):** nas rotas da Etapa 1 não há erro porque `Team`, `User` e `TeamInvitation` não usam `BelongsToTeam`. O problema explode com HTTP 500 (`MissingCurrentTeamException`) assim que surgir o primeiro route model binding de qualquer tabela das Etapas 2–6 (`SchoolSignatory`, `Classroom`, `Student`, `Enrollment`).
2. **Etapa 1 × Etapas 3 e 5 (`C-01` — `ProfileController::destroy` vs `restrictOnDelete`):** na Etapa 1, apagar a própria conta burla a proteção do último admin via `cascadeOnDelete()` em `team_members`. A partir das Etapas 3 e 5 (`calendar_events.created_by`, `classrooms.homeroom_teacher_id`, `classrooms.closed_by`, `teaching_assignments.user_id`), todas com `restrictOnDelete()`, a mesma ação passa a quebrar com erro de FK no PostgreSQL (HTTP 500) sempre que um membro tiver histórico acadêmico.
3. **Etapa 3 × Etapa 5 (`C-08` e `C-08b` — FK composta de turma no calendário):** a migration `2026_12_13_000005` protege apenas linhas com `classroom_id IS NOT NULL` (`MATCH SIMPLE`), deixando a brecha cross-tenant de `academic_year_id` aberta nos períodos letivos, eventos gerais e `school_days` gerais — e adicionou a FK composta sem índice `(team_id, academic_year_id, classroom_id)`.
4. **Etapa 1 × Etapa 6+ (`C-10` — slug reservado no `super_admin`):** `StoreSchoolRequest` não bloqueia nomes reservados; como o slug é congelado na criação e vira o primeiro segmento da URL (`{current_team}/...`), uma escola chamada `"Admin"` ou `"Settings"` pode colidir com prefixos fixos conforme novas rotas entrarem.
5. **Etapa 1 × Autenticação / `super_admin` (`C-02` e `C-03`):** testes existentes validam apenas headers de redirect (`assertRedirect('/dashboard')`) sem seguir a rota; no uso real, `super_admin` em rota `guest` dá HTTP 500 e usuário verificado em `/email/verify` cai em 404.
6. **Etapa 4 × Etapa 5 (cobertura de testes):** nenhuma das duas etapas tem suíte de testes dedicada para CHECKs, uniques e FKs compostas; apenas a Etapa 5 constava como pendência em `docs/notas-de-implementacao.md`.

---

## Plano de Ação

### 1. Corrigir antes da etapa 6 (`students`, `guardians`, `enrollments`)

Prioridade alta porque afeta rotas com binding escolar, migrations base (mais fáceis de ajustar antes de haver dados/produção) e invariantes de multi-tenancy:

1. **`C-07` (`F2-01`)** — Garantir `EnsureTeamMembership` antes de `SubstituteBindings` em `bootstrap/app.php` (ou binding explícito de `current_team`), com cuidado para não afetar `admin/schools/{team}`.
2. **`C-08` (`F3-01`)** — Trocar a FK simples de `academic_year_id` por FK composta `(['team_id', 'academic_year_id'])` -> `academic_years(['team_id', 'id'])` em `academic_periods`, `calendar_events` e `school_days`.
3. **`C-08b` (`F3-02`, `F5-01`)** — Adicionar índices começando por `team_id` em `school_days` (cobrindo todas as linhas, inclusive `classroom_id IS NOT NULL`) e índice `(team_id, academic_year_id, classroom_id)` em `calendar_events` e `school_days`.
4. **`C-06` (`F1-06`)** — Adicionar índice em `users.current_team_id`.
5. **`C-05` (`F1-05`)** — Converter as colunas de timestamp do starter kit (`users.email_verified_at`, `users.two_factor_confirmed_at`, `password_reset_tokens.created_at`, `failed_jobs.failed_at`, `passkeys.last_used_at` / `timestamps()`) para `timestampTz()` / `timestampsTz()`.
6. **`C-01` (`F1-01`)** — Extrair remoção/rebaixamento de membro para Actions com `DB::transaction` + `lockForUpdate()` antes de `isLastAdmin()`, e bloquear exclusão em `ProfileController::destroy` quando o usuário for último admin ou tiver registros acadêmicos vinculados.
7. **`C-02` (`F1-02`)** — Barrar `is_super_admin` em `UniqueTeamInvitation` e `ValidTeamInvitation`; tratar login/redirect de usuário autenticado sem escola.
8. **`C-03` (`F1-03`)** — Configurar `redirectUsersTo(...)` em `bootstrap/app.php` e ajustar `config/fortify.php` (`'home'`) / redirects de verificação de e-mail para respeitar `{current_team}` e `super_admin`.
9. **`C-10` (`F1-07`)** — Aplicar `new TeamName` em `StoreSchoolRequest`.

### 2. Corrigir depois (junto às Actions, UI ou testes de cada domínio)

1. **`C-04` (`F1-04`)** — Refatorar `TeamInvitationController::store` para usar `CreateInvitation` e `SendInvitation`, e normalizar `email` em `CreateTeamInvitationRequest`.
2. **`C-11` (`F1-08`)** — Usar `firstOrFail()` em `TeamMemberController::destroy` e bloquear exclusão de convite já aceito em `TeamInvitationController::destroy`.
3. **`C-12` (`F1-09`)** — Limpar `AddMember` / `addMember` / `canAddMember` e `'Register'` em `team-invitation-alert.tsx`.
4. **`C-13` (`F2-03`)** — Ampliar `ArchitectureTest.php` (`routes/`, `database/`, `newQueryWithoutScope`, namespaces HTTP/Inertia) e resolver o `TODO` de controllers.
5. **`C-14` (`F4-01`)** — Decidir entre CHECK simétrico `(enabled = (method IS NOT NULL))` em `grading_schemes` ou limpeza do método na Action ao desligar a flag.
6. **`C-18` (`F5-02`)** — Adicionar relações `classroom()` (e `academicYear()`/`calendarEvent()` em `SchoolDay`) quando usadas em Actions/UI.
7. **`C-19` (`F5-03`)** — Adicionar helper/state `forClassroomSubject()` em `TeachingAssignmentFactory` ao escrever testes da Etapa 5.
8. **Testes faltando consolidados:**
   - **Etapa 1:** concorrência de último admin e `ProfileController::destroy`; bloqueio de `super_admin` em convites; usuário sem escola com `?invitation=`; `super_admin` em rota `guest` e verificação de e-mail; `admin.schools.invitations.resend` por admin/guest; escopo 404 em `TeamMemberController::destroy` e convite já aceito; nome reservado em `StoreSchoolRequest`.
   - **Etapa 2:** route model binding de model escolar com `EnsureTeamMembership`; isolamento de `CurrentTeam` entre requisições/jobs e restauração sob exceção em `runAs()`; `TeamScope` em `update`/`delete` e mass assignment de `team_id`; constraints de `school_signatories` e `grade_levels`.
   - **Etapa 3:** idempotência/preservação de IDs em `SyncSchoolDays`; alteração de datas de `AcademicPeriod`; eventos sem efeito/fora de período/fins de semana; sobreposição e precedência escola × turma; todos os CHECKs/uniques/exclusion/`restrictOnDelete`; isolamento cross-tenant (incluindo `academic_year_id` após `C-08`).
   - **Etapa 4:** suíte dedicada para CHECKs de `subjects` e `grading_schemes`, FK composta e índice parcial de limiar de `grading_scheme_concepts`.
   - **Etapa 5:** isolamento via `BelongsToTeam`, FKs compostas cross-team/cross-year, CHECKs de `classrooms`/`grade_level_subjects`/`classroom_subjects`, `restrictOnDelete` e `AttendanceMode::defaultFor()`.

### 3. Atualizar o plano ou as notas

- **`C-09` (`F2-02`, `F0-01`)** — Em `docs/notas-de-implementacao.md` (L12) e no docblock de `app/Support/CurrentTeam.php` (L12): trocar `"singleton"` / referência ao `AppServiceProvider` por `#[Scoped]`.
- **`C-15` (`F0-02`)** — Em `docs/notas-de-implementacao.md` (L24): remover a frase desatualizada que diz que `composer test` roda `pest --type-coverage --min=100 (test:types)`.
- **`C-16` (`F0-03`)** — Em `.ai/guidelines/project.md` (L24): corrigir formatação de `` `Conexão \pgsql` com `timezone` UTC (`config/database.php`), igual ao app.` ``.
- **`C-17` (`F3-03`)** — Em `docs/notas-de-implementacao.md` (L16): incluir nas pendências as Actions de `AcademicYear`/`AcademicPeriod` (com disparo de `SyncSchoolDays` e travas de `weight`/datas) e a suíte de testes dedicada da Etapa 4.
- **Dúvidas para registrar/decidir quando as respectivas Actions forem criadas:**
  - `calendar_events`: se `effect = 'instructional'` com `follows_weekday IS NULL` deve exigir `start_date = end_date` e se precisa cair dentro de um `AcademicPeriod` (Fase 3).
  - `TeamPolicy::view`: confirmar se professores devem continuar vendo e-mails de membros e convites pendentes em `settings/teams/{team}` (Fase 1).
  - `grading_scheme_concepts`: confirmar se basta validar na Action para impedir vincular conceito a esquema `numeric` (Fase 4).
  - `classrooms.homeroom_teacher_id` / `closed_by`: confirmar que a validação de pertença ao `team` permanece apenas em `Action + Rule` (Fase 5).

---

## Arquivos Lidos na Fase 6

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/plano/README.md`
- `docs/notas-de-implementacao.md`
- `docs/revisao/fase-0.md`
- `docs/revisao/fase-1.md`
- `docs/revisao/fase-2.md`
- `docs/revisao/fase-3.md`
- `docs/revisao/fase-4.md`
- `docs/revisao/fase-5.md`
- **Reverificação no código (todos os Importantes):**
  - `app/Models/Team.php`
  - `app/Http/Controllers/Teams/TeamMemberController.php`
  - `app/Http/Controllers/Settings/ProfileController.php`
  - `app/Http/Controllers/Teams/TeamInvitationController.php`
  - `app/Http/Requests/Teams/CreateTeamInvitationRequest.php`
  - `app/Http/Responses/Concerns/RedirectsToCurrentTeam.php`
  - `app/Rules/ValidTeamInvitation.php`
  - `app/Rules/UniqueTeamInvitation.php`
  - `config/fortify.php`
  - `bootstrap/app.php`
  - `database/migrations/0001_01_01_000000_create_users_table.php`
  - `database/migrations/0001_01_01_000002_create_jobs_table.php`
  - `database/migrations/2024_01_01_000000_create_passkeys_table.php`
  - `database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php`
  - `database/migrations/2026_01_27_000001_create_teams_table.php`
  - `database/migrations/2026_01_27_000002_add_current_team_id_to_users_table.php`
  - `database/migrations/2026_12_09_225810_create_academic_periods_table.php`
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
  - `database/migrations/2026_12_09_225921_create_school_days_table.php`
  - `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
