# Revisão — Fase 2: Séries, Assinantes e Isolamento entre Escolas

## Resumo

Revisão da Etapa 2 e da infraestrutura de multi-tenancy (`grade_levels`, `school_signatories`, `BelongsToTeam`, `TeamScope`, `CurrentTeam`, jobs/comandos/e-mails em fila, ordem de middlewares e testes de arquitetura). Os 18 testes da fase (`ArchitectureTest`, `GradeLevelTest`, `BelongsToTeamTest`) passaram (38 assertions). `grade_levels`, `school_signatories`, `BelongsToTeam`, `TeamScope` e `CurrentTeam` (`#[Scoped]`) atendem ao plano, mas a ordem `SubstituteBindings` antes de `EnsureTeamMembership` impede route model binding em models escolares, e há divergências menores de documentação/comentários e lacunas pontuais nos testes de arquitetura.

**Contagem por severidade:** Crítico: 0 | Importante: 1 | Menor: 2

---

## Cobertura

| Item do plano (`01-fundacao.md` / `02-cadastros.md`) | Status | Evidência |
| --- | --- | --- |
| `grade_levels` global, `4º` ao `9º`, `stage` (`early`/`final`), `position` 4..9, seed na migration | OK | `2026_12_08_000001_create_grade_levels_table.php` (linhas 14–36, 38–41), `app/Models/GradeLevel.php` (linhas 13–34), `app/Enums/GradeLevelStage.php` (linhas 7–11), `app/Enums/AttendanceMode.php` (linhas 12–18), `tests/Feature/GradeLevelTest.php` (linhas 10–42). |
| `school_signatories` (`team_id`, `position`, `name`, `registration_number` nullable, `is_active`, sem `role`, `restrictOnDelete`, índice por `team_id`) | OK | `2026_12_08_000002_create_school_signatories_table.php` (linhas 13–24, 27–30), `app/Models/SchoolSignatory.php` (linhas 24–39), `database/factories/SchoolSignatoryFactory.php` (linhas 19–35). *(CRUD/UI/Policy ficam para quando houver gestão de escola/documentos.)* |
| Todo registro escolar tem `team_id` + global scope (`BelongsToTeam` + `TeamScope`); exceção `grade_levels` | OK | `app/Models/Concerns/BelongsToTeam.php` (linhas 17–37), `app/Models/Scopes/TeamScope.php` (linhas 15–21), `tests/Unit/ArchitectureTest.php` (linhas 10–25) e todos os 12 models escolares atuais (`SchoolSignatory`, `AcademicYear`, `AcademicPeriod`, `CalendarEvent`, `SchoolDay`, `Subject`, `GradingScheme`, `GradingSchemeConcept`, `GradeLevelSubject`, `Classroom`, `ClassroomSubject`, `TeachingAssignment`). |
| `BelongsToTeam` preenche `team_id` ao criar e lança exceção se não houver team; `TeamScope` exige `CurrentTeam` | OK | `BelongsToTeam.php` (linhas 23–27), `TeamScope.php` (linha 19), `CurrentTeam.php` (linhas 28–31), `MissingCurrentTeamException.php` (linhas 11–14), `tests/Feature/Tenancy/BelongsToTeamTest.php` (linhas 14–57). |
| `CurrentTeam` com escopo por request/job (`#[Scoped]`) | Divergente | `app/Support/CurrentTeam.php` usa `#[Scoped]` (linha 13) e reseta em `app()->forgetScopedInstances()`, mas seu docblock (linha 12) e `docs/notas-de-implementacao.md` (linha 12) citam "singleton" / `AppServiceProvider` (`F2-02`). |
| Job middleware para `CurrentTeam` | Pendente conhecido | Ainda não existem jobs em `app/Jobs/` nem job middleware; o primeiro job previsto com dados escolares é a geração de PDFs em lote na Etapa 10 (`docs/plano/05-documentos-e-acesso.md`, linha 8). |
| Jobs, comandos, seeders e e-mails em fila exigem team explícito ao tocar dado escolar | OK | `MakeSuperAdmin` (`app/Console/Commands/MakeSuperAdmin.php`), tarefa agendada em `routes/console.php` (linhas 8–13), notificação em fila `app/Notifications/Teams/TeamInvitation.php` (linhas 15–84) e `DatabaseSeeder.php` (linhas 18–26) só tocam `User`, `Team` e `TeamInvitation` (nenhum usa `BelongsToTeam`). `SyncSchoolDays` (`app/Actions/Calendar/SyncSchoolDays.php`, linha 26) usa `CurrentTeam::runAs($academicYear->team_id, ...)`. |
| Ordem entre `SubstituteBindings` e `EnsureTeamMembership` / pertença validada no route binding | Divergente | `SubstituteBindings` precede `EnsureTeamMembership` na prioridade de middlewares do Laravel (`bootstrap/app.php` sem `prependToPriorityList` nem `Route::bind('current_team', ...)`), impedindo route binding em models escolares (`F2-01`). Já anotado em `docs/notas-de-implementacao.md` (linha 40). |
| Teste de isolamento entre duas escolas | OK | `tests/Feature/Tenancy/BelongsToTeamTest.php` (linhas 32–86) testa isolamento de consulta, `find()` entre escolas, `runAs()` e `EnsureTeamMembership`. *(Isolamento das tabelas da etapa 5 segue como pendência conhecida nas notas, linha 16.)* |
| Testes de arquitetura (`tests/Unit/ArchitectureTest.php`) cobrindo as 6 regras do plano | Divergente | Todas as 6 regras de `docs/plano/01-fundacao.md` (linha 53) têm teste correspondente, mas há pequenas lacunas de cobertura em `withoutGlobalScope` e dependências HTTP (`F2-03`). |

---

## Achados

### `F2-01` — `SubstituteBindings` roda antes de `EnsureTeamMembership`, impedindo route model binding em models escolares
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 23: "A pertença é validada no route binding") e `docs/notas-de-implementacao.md` (linha 40).
- **Local no código:**
  - `bootstrap/app.php` (linhas 20–29)
  - `app/Http/Middleware/EnsureTeamMembership.php` (linhas 23–39, 80–89)
  - `routes/web.php` (linhas 13–17) e `routes/settings.php` (linhas 40–50)
- **O que acontece:**
  1. Na lista de prioridade de middlewares do `Illuminate\Contracts\Http\Kernel` (verificada em runtime), `SubstituteBindings` aparece antes de `Authorize` e não há registro de `EnsureTeamMembership` antes de `SubstituteBindings` em `bootstrap/app.php`.
  2. Como resultado, em `settings/teams/{team}/members/{user}` e `settings/teams/{team}/invitations/{invitation}`, o `SubstituteBindings` resolve `{team}`, `{user}` e `{invitation}` antes de `EnsureTeamMembership` validar se o usuário pertence à escola (hoje não quebra porque `Team`, `User` e `TeamInvitation` não usam `BelongsToTeam`).
  3. Embora `docs/notas-de-implementacao.md` (linha 40) já registre essa descoberta para "quando criar o primeiro recurso escolar com route binding", o impacto é imediato para qualquer model criado a partir da Etapa 2 (`SchoolSignatory`) em diante: qualquer rota `{current_team}/.../{model}` com model que usa `BelongsToTeam` fará `SubstituteBindings` disparar `TeamScope::apply()` antes de `CurrentTeam` ser definido, resultando em `MissingCurrentTeamException` (HTTP 500). O próprio teste em `BelongsToTeamTest.php` (linhas 72–86) usa uma rota sem binding de model escolar (`{current_team}/tenancy-probe`), não exercitando esse cenário.
- **Correção sugerida:** Registrar `$middleware->prependToPriorityList(SubstituteBindings::class, EnsureTeamMembership::class);` em `bootstrap/app.php` (o método `EnsureTeamMembership::team()` nas linhas 84–86 já trata `$team` quando ainda chega como `string`) e/ou definir um binding explícito de `current_team` que valide a pertença e popule `CurrentTeam` antes do binding dos parâmetros seguintes (cuidando para não afetar `admin/schools/{team}` em `routes/admin.php`, que não usa `EnsureTeamMembership`).

### `F2-02` — Comentário de `CurrentTeam` e notas de implementação divergem do uso de `#[Scoped]`
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 21: `CurrentTeam` com escopo por request/job `#[Scoped]`) e `docs/revisao/prompt-revisao-etapas-1-5.md` (linha 66).
- **Local no código:**
  - `app/Support/CurrentTeam.php` (linhas 12–14)
  - `app/Providers/AppServiceProvider.php` (linhas 17–20)
  - `docs/notas-de-implementacao.md` (linha 12)
- **O que acontece:** A classe `CurrentTeam` usa o atributo `#[Scoped]` (comportamento confirmado em runtime: mesma instância dentro do ciclo e resetada por `app()->forgetScopedInstances()`), atendendo exatamente ao plano. Porém, o docblock na linha 12 afirma `"Bound as a singleton in AppServiceProvider."` enquanto `AppServiceProvider::register()` está vazio, e `docs/notas-de-implementacao.md` (linha 12) também a chama de `"singleton CurrentTeam"`. *(Achado correspondente ao `F0-01` da Fase 0, confirmado aqui em detalhes.)*
- **Correção sugerida:** Corrigir o docblock de `CurrentTeam` para refletir o escopo `#[Scoped]` por request/job e atualizar a menção em `docs/notas-de-implementacao.md`.

### `F2-03` — Lacunas pontuais nos testes de arquitetura para detecção de bypass de escopo e dependências HTTP
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Convenções` (linha 53: garantias de `tests/Unit/ArchitectureTest.php`).
- **Local no código:** `tests/Unit/ArchitectureTest.php` (linhas 27–36, 61–68, 71–87)
- **O que acontece:**
  1. O teste `withoutGlobalScopes só aparece em arquivos autorizados` (linhas 71–87) lê apenas arquivos em `app/` (não inspeciona `routes/` nem `database/`) e procura somente a substring case-sensitive `'withoutGlobalScope'` (linha 81). Chamadas como `newQueryWithoutScopes()` / `newQueryWithoutScope()` (onde `Without` tem `W` maiúsculo) ou consultas diretas via `DB::table(...)` em tabelas escolares passariam sem falhar o teste.
  2. As regras para `App\Actions` e `App\Models` (linhas 27–36) verificam `[Request::class, 'App\Http']` (em `Actions`) e `['App\Actions', 'App\Http']` (em `Models`), não incluindo `'Illuminate\Http'` (ex.: `UploadedFile`, `Response`) nem `'Inertia'` (e `App\Models` também não lista `Request::class`).
  3. A regra comentada `controllers não consultam o banco direto` (linhas 61–68) permanece desativada com `TODO` (não é exigência de `01-fundacao.md` linha 53, mas indica pendência deixada no próprio arquivo).
- **Correção sugerida:** Ampliar a busca do teste de escopo em `ArchitectureTest.php` para cobrir `routes/` (e `database/seeders`) e incluir `newQueryWithoutScope` na verificação; opcionalmente ampliar os namespaces proibidos em `Actions` e `Models` para `'Illuminate\Http'` e `'Inertia'`.

---

## Testes Faltando

1. **Route model binding de model escolar com `EnsureTeamMembership`:** rota de teste `{current_team}/.../{schoolSignatory}` validando que `CurrentTeam` já está definido durante o `SubstituteBindings`, que registros da própria escola resolvem e que IDs de outra escola retornam 404 (não 500 `MissingCurrentTeamException`).
2. **Isolamento de `CurrentTeam` (`#[Scoped]`) entre requisições/jobs:** validar que após `app()->forgetScopedInstances()` (ou entre duas requisições seguidas, a segunda sem `EnsureTeamMembership`) o `teamId` não vaza de uma requisição para outra.
3. **`CurrentTeam::runAs` sob exceção:** garantir que o team anterior (ou `null`) é restaurado no bloco `finally` quando a closure lança exceção.
4. **`TeamScope` em operações de escrita (`update`/`delete`) e proteção de `team_id` contra mass assignment:** confirmar que `SchoolSignatory::whereKey($foreign->id)->update(...)` / `delete()` não afeta registros de outra escola e que `SchoolSignatory::create(['team_id' => $other->id, ...])` ignora o `team_id` não fillable e preenche com `CurrentTeam`.
5. **Constraints de banco em `school_signatories` e `grade_levels`:** `restrictOnDelete()` impedindo exclusão física de `Team` com assinantes, default `is_active = true` em `school_signatories`, e unicidade de `name` e `position` em `grade_levels`.

---

## Pontos a Confirmar e Dúvidas

### Pontos a confirmar (de `docs/revisao/prompt-revisao-etapas-1-5.md`)
- **O comentário de `CurrentTeam` cita um singleton no `AppServiceProvider`, mas o `register()` está vazio:** **Confirmado** (`F2-02`). `AppServiceProvider::register()` está vazio (`app/Providers/AppServiceProvider.php`, linhas 17–20) e `CurrentTeam` usa `#[Scoped]` (`app/Support/CurrentTeam.php`, linha 13), tornando o docblock na linha 12 e a palavra `"singleton"` em `docs/notas-de-implementacao.md` (linha 12) desatualizados.

### Dúvidas / Observações
- **Nenhuma dúvida aberta.** Observação: `App\Services` (verificado em `tests/Unit/ArchitectureTest.php`, linhas 56–59) ainda não existe no repositório até a Etapa 5 (será criado nas etapas de cálculo de frequência e notas), portanto a regra passa sem classes-alvo no momento. Também não existem jobs ou job middlewares ainda porque o primeiro processamento em fila previsto com dados escolares é o de boletins/históricos em lote na Etapa 10 (`docs/plano/05-documentos-e-acesso.md`, linha 8).

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/revisao/fase-0.md`
- `docs/revisao/fase-1.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/02-cadastros.md`
- `docs/plano/05-documentos-e-acesso.md`
- `docs/notas-de-implementacao.md`
- `docs/database/schema.md`
- `database/migrations/2026_01_27_000001_create_teams_table.php`
- `database/migrations/2026_12_08_000001_create_grade_levels_table.php`
- `database/migrations/2026_12_08_000002_create_school_signatories_table.php`
- `database/factories/SchoolSignatoryFactory.php`
- `database/factories/TeamFactory.php`
- `database/factories/UserFactory.php`
- `database/seeders/DatabaseSeeder.php`
- `app/Enums/GradeLevelStage.php`
- `app/Enums/AttendanceMode.php`
- `app/Models/GradeLevel.php`
- `app/Models/SchoolSignatory.php`
- `app/Models/Concerns/BelongsToTeam.php`
- `app/Models/Scopes/TeamScope.php`
- `app/Models/Team.php`
- `app/Models/User.php`
- `app/Models/Membership.php`
- `app/Models/TeamInvitation.php`
- `app/Models/AcademicPeriod.php`
- `app/Models/AcademicYear.php`
- `app/Models/CalendarEvent.php`
- `app/Models/Classroom.php`
- `app/Models/ClassroomSubject.php`
- `app/Models/GradeLevelSubject.php`
- `app/Models/GradingScheme.php`
- `app/Models/GradingSchemeConcept.php`
- `app/Models/SchoolDay.php`
- `app/Models/Subject.php`
- `app/Models/TeachingAssignment.php`
- `app/Support/CurrentTeam.php`
- `app/Exceptions/MissingCurrentTeamException.php`
- `app/Providers/AppServiceProvider.php`
- `app/Providers/FortifyServiceProvider.php`
- `app/Concerns/HasTeams.php`
- `app/Http/Middleware/EnsureTeamMembership.php`
- `app/Http/Middleware/SetTeamUrlDefaults.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/Teams/TeamController.php`
- `app/Http/Controllers/Admin/SchoolInvitationController.php`
- `app/Actions/Calendar/SyncSchoolDays.php`
- `app/Actions/Fortify/ResetUserPassword.php`
- `app/Actions/Teams/CreateInvitation.php`
- `app/Actions/Teams/CreateSchool.php`
- `app/Actions/Teams/RegisterInvitedUser.php`
- `app/Actions/Teams/RenewInvitation.php`
- `app/Actions/Teams/SendInvitation.php`
- `app/Console/Commands/MakeSuperAdmin.php`
- `app/Notifications/Teams/TeamInvitation.php`
- `bootstrap/app.php`
- `routes/web.php`
- `routes/admin.php`
- `routes/settings.php`
- `routes/console.php`
- `tests/Pest.php`
- `tests/TestCase.php`
- `tests/Unit/ArchitectureTest.php`
- `tests/Feature/GradeLevelTest.php`
- `tests/Feature/Tenancy/BelongsToTeamTest.php`
- `vendor/pestphp/pest-plugin-arch/src/Expectations/ToBeUsedInNothing.php`
- `vendor/pestphp/pest-plugin-arch/src/Expectations/ToOnlyBeUsedIn.php`
- `vendor/pestphp/pest-plugin-arch/src/Expectations/ToBeUsedIn.php`
