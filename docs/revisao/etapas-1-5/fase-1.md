# Revisão — Fase 1: Fundação, Adaptação do Kit e `super_admin`

## Resumo

Revisão da Etapa 1 cobrindo papéis, bloqueio de registro, fluxo de convites, slug congelado, resolução do team pela rota, rotas do `super_admin`, proteção do último admin, código morto, autorização de rotas e convenções de banco/fuso. Os três pontos suspeitos da fase foram confirmados, além de lacunas no fluxo de `ProfileController::destroy`, redirecionamentos para `/dashboard` sem `{current_team}`, aceite de convite por `super_admin` e ausência de índice na FK `users.current_team_id`.

**Contagem por severidade:** Crítico: 0 | Importante: 6 | Menor: 3

---

## Cobertura

| Item do plano (`01-fundacao.md`) | Status | Evidência |
| --- | --- | --- |
| Papéis (`super_admin`, `admin`, `teacher`, sem `owner`) | OK | `app/Enums/TeamRole.php` (linhas 7–10), `app/Models/User.php` (linhas 32, 56), `2026_01_27_000001_create_teams_table.php` (linhas 62–63). |
| Registro público desligado | OK | `config/fortify.php` (linhas 165–176) sem `Features::registration()`; `php artisan route:list` sem rota `register`. |
| Convite para usuário com conta | Divergente | Fluxo funcional via `TeamInvitation` notification (`app/Notifications/Teams/TeamInvitation.php`, linhas 52–56) e `DashboardController` (linhas 20–36), porém `TeamInvitationController::store` não usa `CreateInvitation`/`SendInvitation`, usuário sem escola bloqueia no login e `super_admin` não é barrado no aceite (`F1-02`, `F1-04`). |
| Convite para usuário sem conta (link + definição de senha) | OK | `routes/web.php` (linhas 24–29), `AcceptInvitationController` (linhas 21–63), `RegisterInvitedUser` (linhas 15–50) com `lockForUpdate()`, verificação automática de e-mail e validação de senha. |
| Validade do convite (3 dias, reenvio gera novo código) | Divergente | `CreateInvitation::VALID_DAYS = 3` (`app/Actions/Teams/CreateInvitation.php`, linha 14) e `RenewInvitation` gera novo código (`app/Actions/Teams/RenewInvitation.php`, linhas 19–22), mas `TeamInvitationController::store` repete `now()->addDays(3)` direto no controller (`F1-04`). |
| Slug congelado (gerado só na criação) | Divergente | `Team::boot` gera slug único na criação (`app/Models/Team.php`, linhas 112–116) e `TeamController::update` só atualiza `name` (`app/Http/Controllers/Teams/TeamController.php`, linha 84), mas `StoreSchoolRequest` não valida `TeamName` (`F1-07`). |
| Team atual derivado da rota, nunca gravado pelo middleware | OK | `EnsureTeamMembership` (linhas 31–54) atualiza `CurrentTeam`, `$user` em memória (`syncOriginalAttribute`) e `URL::defaults`; `SetTeamUrlDefaults` (linhas 19–29) apenas define defaults de URL. |
| Rotas e fluxo do `super_admin` fora de `{current_team}` | Divergente | `routes/admin.php` (linhas 11–19) e `EnsureSuperAdmin` (linhas 11–19) isolam `admin/schools`; `MakeSuperAdmin` impede promoção de membro (linhas 34–39). Porém, `RedirectIfAuthenticated` / Fortify `'home'` quebram para `super_admin` em rotas `guest` (`F1-03`) e o aceite de convite não barra `super_admin` (`F1-02`). |
| Proteção do último admin (remoção e rebaixamento) | Divergente | `Team::isLastAdmin` (`app/Models/Team.php`, linhas 56–62) e `TeamMemberController` (linhas 27–31, 50) checam sem transação/lock, e `ProfileController::destroy` apaga o usuário com `cascadeOnDelete` em `team_members` (`F1-01`). |
| Remoção de código morto (criar, excluir e sair de escola; `DeleteTeam`) | Divergente | Rotas/telas de criar, excluir e sair removidas (`routes/settings.php`, `TeamController`, `TeamPolicy`, `TeamPermission`). `CreateTeam` permanece em uso por `CreateSchool` (linha 23). Restam apenas `AddMember`/`addMember` sem uso e `'Register'` no tipo de `team-invitation-alert.tsx` (`F1-09`). |
| Autorização de rotas (`route:list` vs Policies e middlewares) | Divergente | Rotas `admin/*` com `EnsureSuperAdmin`; `{current_team}/*` e `settings/teams/{team}/*` com `EnsureTeamMembership` e `Gate::authorize` via `TeamPolicy`; `invitations/*` com `ValidTeamInvitation`. Pequenas brechas em `TeamMemberController::destroy` e `TeamInvitationController::destroy` (`F1-08`), além de `F1-02` e `F1-03`. |
| `timestampsTz()` e fuso `UTC` na conexão `pgsql` | Divergente | `config/database.php` (linha 102) e `config/app.php` (linha 70) em `UTC`; tabelas próprias usam `timestampsTz()`, mas colunas do kit ficaram sem fuso (`F1-05`). |
| Enums `string` + `CHECK` + PHP backed enum | OK | `TeamRole` (`app/Enums/TeamRole.php`) backed em `string`; `team_members_role_check` e `team_invitations_role_check` em `2026_01_27_000001_create_teams_table.php` (linhas 62–63). |
| `down()` em toda migration da Etapa 1 | OK | Todas as 8 migrations da Etapa 1 implementam `down()` na ordem reversa correta. |
| Toda FK tem índice | Divergente | FKs de `passkeys`, `team_members` e `team_invitations` estão indexadas, mas `users.current_team_id` não possui índice (`F1-06`). |
| `Model::shouldBeStrict()`, rótulos PT-BR, auditoria do `super_admin`, bloqueio de remoção com atribuições | Pendente conhecido | Listados em `docs/notas-de-implementacao.md` (linhas 16, 41, 43). |
| Excluir ou arquivar escola (`super_admin`) | Pendente conhecido | Listado em "Em aberto" (`docs/plano/README.md`, linha 52) e `docs/notas-de-implementacao.md` (linha 16). |

---

## Achados

### `F1-01` — Proteção do último admin sem lock transacional e contornada por `ProfileController::destroy`
- **Severidade:** Importante
- **Regra do plano:** `docs/notas-de-implementacao.md` (linha 10: último admin protegido) e `docs/plano/01-fundacao.md`, seção `Convenções` (linhas 46, 50: regras de negócio em Actions e integridade de usuários).
- **Local no código:**
  - `app/Models/Team.php` (linhas 56–62)
  - `app/Http/Controllers/Teams/TeamMemberController.php` (linhas 21–63)
  - `app/Http/Controllers/Settings/ProfileController.php` (linhas 53–63)
  - `database/migrations/2026_01_27_000001_create_teams_table.php` (linha 38)
- **O que acontece:**
  1. `TeamMemberController::update` (linhas 27–36) e `destroy` (linhas 50–54) consultam `$team->isLastAdmin($user)` fora de `DB::transaction` e sem `lockForUpdate()`. Se dois admins (A e B) de uma mesma escola forem removidos ou rebaixados em requisições simultâneas, ambas as requisições enxergam 2 admins em `isLastAdmin()` e executam a operação, deixando a escola com 0 admins.
  2. `ProfileController::destroy` (`DELETE /settings/profile`) executa `$user->delete()` diretamente sem verificar se o usuário é o último admin de alguma escola. Como `team_members.user_id` usa `cascadeOnDelete()` (linha 38 da migration), o último admin pode apagar a própria conta e deixar a escola sem nenhum administrador (além de futuramente falhar com erro de FK quando o usuário possuir registros acadêmicos com `restrictOnDelete`).
- **Correção sugerida:** Extrair remoção e troca de papel para Actions que executem dentro de `DB::transaction` travando o registro do `Team` (ou as linhas de `team_members` com `role = 'admin'`) via `lockForUpdate()` antes de validar `isLastAdmin`; em `ProfileController::destroy`, bloquear a exclusão da conta (ou exigir transferência prévia) caso o usuário seja o último admin de qualquer escola ou tenha vínculos acadêmicos.

### `F1-02` — Aceite de convite permite vincular `super_admin` a uma escola e login após remoção total falha com 403
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seções `Papéis e permissões` (linha 34: `super_admin` fora de qualquer team) e `Pendências da adaptação do kit` (linha 13: entrada de convidados).
- **Local no código:**
  - `app/Rules/ValidTeamInvitation.php` (linhas 25–48)
  - `app/Rules/UniqueTeamInvitation.php` (linhas 26–52)
  - `app/Http/Controllers/Teams/TeamInvitationController.php` (linhas 65–95)
  - `app/Http/Responses/Concerns/RedirectsToCurrentTeam.php` (linhas 27–38)
- **O que acontece:**
  1. Nem `UniqueTeamInvitation` nem `ValidTeamInvitation` verificam `is_super_admin`. Se o e-mail de um `super_admin` for convidado (por outro admin ou ao criar escola) e o `super_admin` chamar `POST /invitations/{invitation}/accept`, `TeamInvitationController::accept` cria a linha em `team_members` e grava `current_team_id`, violando o invariante de que `super_admin` vive fora de qualquer escola (invariante inclusive aplicado em `MakeSuperAdmin::promote`).
  2. Se um usuário comum já existente for removido de todas as escolas (`TeamMemberController::destroy` define `current_team_id = null` quando `fallbackTeam()` é `null`) e depois receber um novo convite, o e-mail o envia para `login?invitation=...` (`recipientHasAccount()` é `true`). Ao fazer login, `RedirectsToCurrentTeam::currentTeam()` executa `abort_if(! $team, 403)` e bloqueia o acesso antes que ele possa aceitar o convite pendente. Caso um usuário autenticado sem `current_team` dispare `invitations.decline` (linha 94), `to_route('dashboard')` também falha por falta do parâmetro `{current_team}`.
- **Correção sugerida:** Impedir que usuários com `is_super_admin === true` sejam convidados ou aceitem convites em `UniqueTeamInvitation` e `ValidTeamInvitation`; e tratar o redirecionamento pós-login (e pós-recusa) de usuário autenticado sem escola (ex.: página neutra para aceitar convites pendentes ou aceite direto quando o parâmetro `invitation` vier no login).

### `F1-03` — `config/fortify.php` (`home => '/dashboard'`) e `RedirectIfAuthenticated` incompatíveis com `{current_team}` e `super_admin`
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 23) e seção `Papéis e permissões` (linha 34).
- **Local no código:**
  - `config/fortify.php` (linha 78)
  - `bootstrap/app.php` (linhas 20–29)
  - `vendor/laravel/framework/src/Illuminate/Auth/Middleware/RedirectIfAuthenticated.php` (linhas 63–69)
  - `tests/Feature/Auth/EmailVerificationTest.php` (linha 87) e `tests/Feature/Auth/VerificationNotificationTest.php` (linha 28)
- **O que acontece:**
  1. `config/fortify.php` define `'home' => '/dashboard'`, mas não existe rota `/dashboard` (a rota é `{current_team}/dashboard`). Usuários já verificados que acessam `GET /email/verify` ou `POST /email/verification-notification` são redirecionados pelo Fortify para `/dashboard`, que resulta em `404` (os dois testes existentes validam apenas o header de redirect `assertRedirect('/dashboard')` sem seguir a rota).
  2. `bootstrap/app.php` não configura `redirectUsersTo(...)`, fazendo o middleware `guest` (`RedirectIfAuthenticated::defaultRedirectUri()`) chamar `route('dashboard')` sem parâmetros. Quando um `super_admin` autenticado (que não possui `currentTeam`, logo `SetTeamUrlDefaults` não define `current_team`) acessa qualquer rota `guest` (`login`, `invitations.join.show`, `forgot-password`), o Laravel lança `UrlGenerationException` (HTTP 500) por ausência do parâmetro `current_team`.
- **Correção sugerida:** Configurar `RedirectIfAuthenticated::redirectUsing(...)` (via `$middleware->redirectUsersTo(...)` em `bootstrap/app.php`) redirecionando `super_admin` para `admin.schools.index`, usuário com `currentTeam` para `route('dashboard', ['current_team' => ...])` e usuário sem team para `/`; e alinhar o redirecionamento de verificação do Fortify (ex.: sobrescrevendo os redirects/controllers ou tratando `/dashboard` para redirecionar ao destino correto do usuário).

### `F1-04` — `TeamInvitationController::store` duplica lógica de `CreateInvitation` e `SendInvitation`
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Convenções` (linha 46: regras de negócio em Actions/Services, fora de controllers) e `docs/revisao/prompt-revisao-etapas-1-5.md` (linha 52).
- **Local no código:**
  - `app/Http/Controllers/Teams/TeamInvitationController.php` (linhas 27–44)
  - `app/Http/Requests/Teams/CreateTeamInvitationRequest.php` (linhas 21–31)
  - `app/Actions/Teams/CreateInvitation.php` (linhas 12–25)
  - `app/Actions/Teams/SendInvitation.php` (linhas 11–18)
- **O que acontece:** `TeamInvitationController::store` cria o `TeamInvitation` diretamente via `$team->invitations()->create(...)` com `'expires_at' => now()->addDays(3)` hardcoded e dispara `Notification::route(...)` diretamente, ignorando `CreateInvitation` (`VALID_DAYS = 3`) e `SendInvitation` já existentes e usados por `CreateSchool` e `RenewInvitation`. Além disso, `CreateTeamInvitationRequest` não normaliza (`Str::lower(mb_trim(...))`) o campo `email` antes de validar e gravar, ao contrário de `StoreSchoolRequest` (linhas 24–29).
- **Correção sugerida:** Injetar e chamar `CreateInvitation` e `SendInvitation` em `TeamInvitationController::store` (preferencialmente dentro de uma Action dedicada ou com envio após commit, como em `CreateSchool`), e normalizar `email` em `CreateTeamInvitationRequest::prepareForValidation()` (e/ou dentro de `CreateInvitation`).

### `F1-05` — Colunas de timestamp do starter kit sem fuso horário no PostgreSQL
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Convenções` (linha 48: "`timestampsTz()` (o `timestamps()` do Laravel no Postgres é sem fuso)") e `docs/revisao/prompt-revisao-etapas-1-5.md` (linha 53).
- **Local no código:**
  - `database/migrations/0001_01_01_000000_create_users_table.php` (linhas 20 e 30: `users.email_verified_at` e `password_reset_tokens.created_at`)
  - `database/migrations/0001_01_01_000002_create_jobs_table.php` (linha 46: `failed_jobs.failed_at`)
  - `database/migrations/2024_01_01_000000_create_passkeys_table.php` (linhas 22–23: `passkeys.last_used_at`, `created_at`, `updated_at`)
  - `database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php` (linha 19: `users.two_factor_confirmed_at`)
  - `docs/database/schema.md` (linhas 181–183, 326, 334: todas como `timestamp(0) without time zone`)
- **O que acontece:** Apesar de `users` e as tabelas de teams usarem `timestampsTz()` e `timestampTz()`, as colunas citadas herdadas do starter kit permanecem como `timestamp(...)` / `timestamps()`, gerando `timestamp(0) without time zone` no PostgreSQL em desacordo com a convenção do projeto.
- **Correção sugerida:** Converter `email_verified_at`, `two_factor_confirmed_at`, `password_reset_tokens.created_at`, `failed_jobs.failed_at` e `passkeys.last_used_at` / `timestamps()` para `timestampTz()` / `timestampsTz()` nas migrations (como ainda não há produção, segundo `docs/notas-de-implementacao.md` linha 26, ou via migration específica se preferir não reescrever histórico).

### `F1-06` — Chave estrangeira `users.current_team_id` sem índice
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 26: "Toda FK tem índice") e `.ai/guidelines/project.md` (linha 21).
- **Local no código:**
  - `database/migrations/2026_01_27_000002_add_current_team_id_to_users_table.php` (linhas 16–22)
  - `docs/database/schema.md` (linhas 335–339)
- **O que acontece:** A migration adiciona `$table->foreignId('current_team_id')->nullable()->constrained('teams')->nullOnDelete()`, sem `->index()`. O PostgreSQL não cria índice automaticamente em chaves estrangeiras, e `docs/database/schema.md` confirma que `users` possui apenas `users_email_unique`.
- **Correção sugerida:** Adicionar `$table->index('current_team_id');` (ou `->index()` na definição da coluna) na migration `2026_01_27_000002_add_current_team_id_to_users_table.php`.

### `F1-07` — `StoreSchoolRequest` não valida nomes reservados com a regra `TeamName`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 23 e 27: `current_team` na raiz da URL `{current_team}/...` e slug congelado na criação).
- **Local no código:**
  - `app/Http/Requests/Admin/StoreSchoolRequest.php` (linha 19)
  - `app/Http/Requests/Teams/SaveTeamRequest.php` (linha 21)
  - `app/Rules/TeamName.php` (linhas 13–390)
- **O que acontece:** `SaveTeamRequest` aplica `new TeamName` (que bloqueia prefixos de rotas e palavras reservadas como `admin`, `settings`, `login`, `invitations`, `up`, etc.), mas `StoreSchoolRequest` valida apenas `['required', 'string', 'max:255']`. Se o `super_admin` criar uma escola chamada `"Admin"` ou `"Settings"`, o slug gerado será `'admin'` ou `'settings'` (e ficará congelado), podendo colidir com prefixos fixos de rotas fora de `{current_team}` quando novas rotas escolares forem adicionadas.
- **Correção sugerida:** Aplicar `new TeamName` também em `StoreSchoolRequest::rules()` para o campo `name` (e garantir que `GeneratesUniqueTeamSlugs` ou a validação de slug impeça colisões com prefixos reservados mesmo se o nome tiver acentos ou pontuação que resultem num slug reservado).

### `F1-08` — `TeamMemberController::destroy` e `TeamInvitationController::destroy` sem checagem de estado antes da remoção
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Convenções` (linha 46) e `docs/revisao/prompt-revisao-etapas-1-5.md` (linha 48: autorização/consistência das rotas).
- **Local no código:**
  - `app/Http/Controllers/Teams/TeamMemberController.php` (linhas 46–63)
  - `app/Http/Controllers/Teams/TeamInvitationController.php` (linhas 49–60)
- **O que acontece:**
  1. Em `TeamMemberController::destroy`, ao contrário de `update` (que usa `firstOrFail()` na linha 35), `delete()` é chamado direto na query `$team->memberships()->where('user_id', $user->id)->delete()` sem verificar se `{user}` é membro da escola `$team`. Se um admin passar o ID de um usuário de outra escola, a rota retorna redirect de sucesso `"Member removed."` sem deletar nada (sem vazamento de dados, mas inconsistente com REST/404).
  2. Em `TeamInvitationController::destroy`, há checagem `abort_unless($invitation->team_id === $team->id, 404)`, mas não há checagem de `$invitation->isAccepted()`, permitindo excluir um registro de convite já aceito (embora a UI em `TeamController::edit` liste apenas `whereNull('accepted_at')`).
- **Correção sugerida:** Em `TeamMemberController::destroy`, localizar o `Membership` com `firstOrFail()` antes de deletar; em `TeamInvitationController::destroy`, abortar com `404` se `$invitation->isAccepted()`.

### `F1-09` — Resquícios menores de código morto do starter kit
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Pendências da adaptação do kit` (linhas 15 e 17: remoção de código morto).
- **Local no código:**
  - `app/Enums/TeamPermission.php` (linha 11: `AddMember`)
  - `app/Enums/TeamRole.php` (linha 43)
  - `app/Policies/TeamPolicy.php` (linhas 48–51)
  - `app/Data/TeamPermissions.php` (linha 11)
  - `app/Concerns/HasTeams.php` (linha 137)
  - `resources/js/types/teams.ts` (linha 45)
  - `resources/js/components/team-invitation-alert.tsx` (linha 9: `action: 'Log in' | 'Register'`)
- **O que acontece:** O sistema só permite entrada de membros por convite (`CreateInvitation`), não havendo rota, controller nem UI para adicionar membro diretamente (`addMember`), tornando `TeamPermission::AddMember`, `TeamPolicy::addMember` e `canAddMember` sem uso. Além disso, `team-invitation-alert.tsx` mantém `'Register'` na união de tipos de `action`, resquício da tela de registro removida. (Nota: `app/Actions/Teams/CreateTeam.php` **não** é código morto — é usado por `CreateSchool::handle`.)
- **Correção sugerida:** Remover `AddMember` / `addMember` / `canAddMember` caso não haja previsão de adição direta de usuários, e restringir a prop `action` de `TeamInvitationAlert` a `'Log in'` (ou adaptá-la na etapa de tradução para PT-BR).

---

## Testes Faltando

1. **Concorrência na proteção do último admin:** garantia de que duas operações simultâneas (ou exclusão de conta própria via `ProfileController::destroy`) não deixam uma escola sem administradores.
2. **Bloqueio de `super_admin` no fluxo de convites:** impedir convite e/ou aceite (`invitations.accept`) por usuário com `is_super_admin = true`, garantindo que permaneça fora de qualquer escola.
3. **Usuário autenticado sem escola (`current_team_id = null`):** login com `?invitation=...` quando o usuário já tem conta, mas foi removido de todas as escolas, e recusa de convite (`invitations.decline`) sem `current_team`.
4. **Redirecionamento de usuário autenticado em rotas `guest` e verificação de e-mail:** `super_admin` autenticado acessando `/login` ou `/invitations/{code}/join` sem erro 500, e usuário verificado acessando `/email/verify` sem cair em `/dashboard` (404).
5. **Escopo de `TeamMemberController::destroy` e `TeamInvitationController::destroy`:** tentativa de remover membro que pertence a outra escola (deve retornar 404) e tentativa de cancelar convite já aceito ou de outra escola (`teams.invitations.destroy` entre escolas).
6. **Admin da escola não pode acessar rotas `admin/schools/*` (POST `store` e `resend`):** `SchoolTest.php` testa `regular users` no `index` e `store`, mas não cobre `admin.schools.invitations.resend` por usuário comum/admin de escola nem por convidado (`guest`).
7. **Criação de escola pelo `super_admin` com nome reservado (`StoreSchoolRequest`):** validar rejeição de nomes reservados como `"Admin"` ou `"Settings"`.

---

## Pontos a Confirmar e Dúvidas

### Pontos a confirmar (de `docs/revisao/prompt-revisao-etapas-1-5.md`)
- **`TeamInvitationController::store` cria o convite direto, com `addDays(3)` fixo, em vez de usar `CreateInvitation` e `SendInvitation`:** **Confirmado** (`F1-04`). Em `app/Http/Controllers/Teams/TeamInvitationController.php` (linhas 31–39), o controller cria o registro e envia a notificação diretamente, duplicando `CreateInvitation` e `SendInvitation`.
- **Há colunas do kit sem fuso (`users.email_verified_at`, `two_factor_confirmed_at`, `passkeys`):** **Confirmado** (`F1-05`). Além dessas três, também estão sem fuso `password_reset_tokens.created_at` (`0001_01_01_000000_create_users_table.php`, linha 30) e `failed_jobs.failed_at` (`0001_01_01_000002_create_jobs_table.php`, linha 46).
- **A proteção do último admin não usa lock (duas requisições simultâneas):** **Confirmado** (`F1-01`). `TeamMemberController::update` e `destroy` consultam `Team::isLastAdmin()` sem `DB::transaction` nem `lockForUpdate()`, e `ProfileController::destroy` sequer verifica `isLastAdmin()` antes de apagar o usuário com `cascadeOnDelete()`.

### Dúvidas / Observações
- **`docs/database/schema.md` vs migrations da Etapa 1:** as tabelas de infraestrutura do Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) não aparecem em `docs/database/schema.md`, provavelmente por filtro intencional do gerador (`composer db:schema`). As tabelas de negócio da Etapa 1 (`users`, `teams`, `team_members`, `team_invitations`, `passkeys`) conferem com as migrations, exceto pelas `CHECK` constraints (`team_members_role_check`, `team_invitations_role_check`), que `schema.md` não exibe conforme já observado nas regras.
- **`TeamController::edit` para `teacher`:** o plano (`01-fundacao.md`) delega à `TeamPolicy` do kit; hoje `TeamPolicy::view` permite que professores vejam `settings/teams/{team}` (incluindo e-mails de membros e convites pendentes, sem botões de edição/cancelamento). Vale confirmar na etapa de UI se professores devem continuar vendo os convites pendentes da escola.

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/revisao/fase-0.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/notas-de-implementacao.md`
- `docs/database/schema.md`
- `config/app.php`
- `config/database.php`
- `config/fortify.php`
- `phpunit.xml`
- `bootstrap/app.php`
- `routes/web.php`
- `routes/admin.php`
- `routes/settings.php`
- `routes/console.php`
- `app/Providers/AppServiceProvider.php`
- `app/Providers/FortifyServiceProvider.php`
- `app/Enums/TeamRole.php`
- `app/Enums/TeamPermission.php`
- `app/Data/TeamPermissions.php`
- `app/Data/UserTeam.php`
- `app/Concerns/HasTeams.php`
- `app/Concerns/GeneratesUniqueTeamSlugs.php`
- `app/Concerns/PasswordValidationRules.php`
- `app/Concerns/ProfileValidationRules.php`
- `app/Models/User.php`
- `app/Models/Team.php`
- `app/Models/Membership.php`
- `app/Models/TeamInvitation.php`
- `app/Policies/TeamPolicy.php`
- `app/Http/Middleware/EnsureSuperAdmin.php`
- `app/Http/Middleware/EnsureTeamMembership.php`
- `app/Http/Middleware/SetTeamUrlDefaults.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/Admin/SchoolController.php`
- `app/Http/Controllers/Admin/SchoolInvitationController.php`
- `app/Http/Controllers/Auth/AcceptInvitationController.php`
- `app/Http/Controllers/Teams/TeamController.php`
- `app/Http/Controllers/Teams/TeamInvitationController.php`
- `app/Http/Controllers/Teams/TeamMemberController.php`
- `app/Http/Controllers/Settings/ProfileController.php`
- `app/Http/Controllers/Settings/SecurityController.php`
- `app/Http/Requests/Admin/StoreSchoolRequest.php`
- `app/Http/Requests/Auth/AcceptInvitationRequest.php`
- `app/Http/Requests/Teams/CreateTeamInvitationRequest.php`
- `app/Http/Requests/Teams/RespondToTeamInvitationRequest.php`
- `app/Http/Requests/Teams/SaveTeamRequest.php`
- `app/Http/Requests/Teams/UpdateTeamMemberRequest.php`
- `app/Http/Requests/Settings/ProfileDeleteRequest.php`
- `app/Http/Requests/Settings/ProfileUpdateRequest.php`
- `app/Http/Responses/LoginResponse.php`
- `app/Http/Responses/PasskeyLoginResponse.php`
- `app/Http/Responses/TwoFactorLoginResponse.php`
- `app/Http/Responses/VerifyEmailResponse.php`
- `app/Http/Responses/Concerns/RedirectsToCurrentTeam.php`
- `app/Actions/Fortify/ResetUserPassword.php`
- `app/Actions/Teams/CreateInvitation.php`
- `app/Actions/Teams/CreateSchool.php`
- `app/Actions/Teams/CreateTeam.php`
- `app/Actions/Teams/RegisterInvitedUser.php`
- `app/Actions/Teams/RenewInvitation.php`
- `app/Actions/Teams/SendInvitation.php`
- `app/Notifications/Teams/TeamInvitation.php`
- `app/Console/Commands/MakeSuperAdmin.php`
- `app/Rules/TeamName.php`
- `app/Rules/UniqueTeamInvitation.php`
- `app/Rules/ValidTeamInvitation.php`
- `vendor/laravel/framework/src/Illuminate/Auth/Middleware/RedirectIfAuthenticated.php`
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/0001_01_01_000001_create_cache_table.php`
- `database/migrations/0001_01_01_000002_create_jobs_table.php`
- `database/migrations/2024_01_01_000000_create_passkeys_table.php`
- `database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php`
- `database/migrations/2026_01_27_000001_create_teams_table.php`
- `database/migrations/2026_01_27_000002_add_current_team_id_to_users_table.php`
- `database/migrations/2026_12_04_204100_enable_postgres_extensions.php`
- `database/factories/UserFactory.php`
- `database/factories/TeamFactory.php`
- `database/factories/TeamInvitationFactory.php`
- `resources/js/pages/teams/index.tsx`
- `resources/js/pages/teams/edit.tsx`
- `resources/js/pages/admin/schools/index.tsx`
- `resources/js/pages/auth/accept-invitation.tsx`
- `resources/js/pages/auth/login.tsx`
- `resources/js/pages/dashboard.tsx`
- `resources/js/pages/welcome.tsx`
- `resources/js/pages/settings/profile.tsx`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/components/app-header.tsx`
- `resources/js/components/team-switcher.tsx`
- `resources/js/components/team-invitation-alert.tsx`
- `resources/js/components/pending-invitations-modal.tsx`
- `resources/js/components/invite-member-modal.tsx`
- `resources/js/components/remove-member-modal.tsx`
- `resources/js/components/cancel-invitation-modal.tsx`
- `resources/js/components/user-menu-content.tsx`
- `resources/js/components/delete-user.tsx`
- `resources/js/layouts/settings/layout.tsx`
- `resources/js/types/teams.ts`
- `resources/js/types/auth.ts`
- `resources/js/types/index.ts`
- `resources/js/types/global.d.ts`
- `tests/Unit/ArchitectureTest.php`
- `tests/Feature/Admin/SchoolTest.php`
- `tests/Feature/Auth/AcceptInvitationTest.php`
- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/EmailVerificationTest.php`
- `tests/Feature/Auth/PasswordConfirmationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/TwoFactorChallengeTest.php`
- `tests/Feature/Auth/VerificationNotificationTest.php`
- `tests/Feature/Console/MakeSuperAdminTest.php`
- `tests/Feature/DashboardTest.php`
- `tests/Feature/Settings/ProfileUpdateTest.php`
- `tests/Feature/Settings/SecurityTest.php`
- `tests/Feature/Teams/PruneExpiredTeamInvitationsTest.php`
- `tests/Feature/Teams/TeamTest.php`
- `tests/Feature/Teams/TeamInvitationTest.php`
- `tests/Feature/Teams/TeamMemberTest.php`
