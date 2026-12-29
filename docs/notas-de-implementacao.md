# Notas de implementação

Registro vivo do que muda entre chats: estado do projeto, ambiente e descobertas. As decisões de negócio e de arquitetura ficam em `docs/plano/`. Regras de manutenção: `docs/plano/README.md`.

**Entra aqui** só o que mudaria o próximo passo ou custaria uma rodada para redescobrir, com um fato e o impacto. **Não entra** o que já está no código, histórico do que foi feito nem especulação. Nota que vira regra sobe para o plano e sai daqui; nota obsoleta é apagada.

## Estado atual

- Laravel 13.49, PHP 8.5, PostgreSQL 18. Concluídos: kit adaptado, área `admin/schools`, etapas 1 a 10 das migrations e revisão das etapas 1 a 5.
- **Próximo passo:** revisar as etapas 6 a 10 (`docs/revisao/prompt-revisao-etapas-6-10.md`) e corrigir o que o consolidado apontar. Depois, Actions e telas do calendário.
- **Pendências** (as validações das Actions estão no fim de cada arquivo de domínio):
    - Rótulos em PT-BR: `TeamRole::label()` devolve "Admin"/"Teacher", e a UI do kit e as mensagens `__()` estão em inglês. As páginas novas (`admin/schools`, `auth/accept-invitation`, `auth/no-school`) já estão em PT-BR.
    - Gravar a auditoria: a tabela existe, falta a Action que escreve (inclusive nas ações do super_admin já prontas).
    - `#[Hidden]` nos campos cifrados de `Student` e `Guardian`.
    - `Model::shouldBeStrict()` não está ativado. Ativar em etapa própria, porque o código do kit pode violá-lo.
    - Criar quando usados: `classroom()` em `CalendarEvent` e `SchoolDay`, `enrollments()` em `Classroom`, state `forClassroomSubject()` na `TeachingAssignmentFactory`.

## Ambiente e ferramentas

- **Máquina:** Windows com Windows Terminal + Cmder, Laravel servido pelo Herd (Composer 2.11). Projeto em `D:\Code\laravel\school-management`. Gerenciador de pacotes do front: `bun` (`bun run build`).
- **Terminal:** `sed` não existe (dá "O sistema não pode encontrar o caminho especificado"); `grep` e `cat` funcionam. Para edições em lote, usar um script PHP temporário (`php arquivo.php`, apagar depois) ou editar à mão. Apagar arquivo: `del caminho\arquivo`. Um comando por linha: `\` não quebra linha.
- **Testes:**
    - Pest, estilo `test('descrição', function () { ... })`. A saída do `php artisan test` pode vir em JSON (`laravel/pao`). Para diagnóstico bastam o resumo, os nomes dos testes que falharam e as mensagens distintas.
    - `RefreshDatabase` só vale em `tests/Feature`. Página Inertia nova só passa depois de `bun run build`, porque o teste lê o manifest do Vite (o CI já faz o build).
    - Helpers em `tests/Helpers/Constraints.php` (asserts) e `tests/Helpers/Inserts.php` (inserts), carregados pelo `tests/Pest.php`; helper novo vai em um deles. Os das tabelas de resultado estão em `ResultConstraintsTest`. Nome de helper não pode repetir função de arquivo de teste: o Pest carrega tudo e dá erro fatal.
    - Falha de SQL aborta a transação do `RefreshDatabase`, por isso os helpers rodam o insert num savepoint.
    - `restrictOnDelete` dá SQLSTATE 23001 (`expectRestrictViolation`), não o 23503 de `expectForeignKeyViolation`. Exclusion constraint dá 23P01: `expectDatabaseRejection('23P01', ..., 'nome_da_constraint')`.
    - Isolamento de model por escola: rota de sonda com `EnsureTeamMembership`, como no `TenancyHardeningTest`.
- **Qualidade:** `composer check` roda `lint`, `types`, `types:coverage` e `test`; `composer test` roda só o Pest; `composer lint:fix` corrige o estilo. O `pint.json` exige `strict_types`, `final class` e ordem de membros. O hook de pre-commit roda `vp staged` (Pint nos PHP).
- **Factories:**
    - O `ArchitectureTest` varre `database/` atrás de `withoutGlobalScope(s)`, então a factory que precisa ler outra tabela usa `DB::table`.
    - O PHPStan não conhece métodos de provider do Faker (ex.: `stateAbbr()`); usar `randomElement` ou métodos documentados do `Generator`.
    - `UserFactory` cria uma escola para cada usuário (`afterCreating`, como admin) e define o team atual; muitos testes dependem disso. `User::factory()->superAdmin()` não cria escola.
    - `ClassroomFactory` reaproveita o ano letivo 2026 da escola; `CalendarEventFactory` cria outro, então passar `academic_year_id` se o ano já existir. `team_id` e `academic_year_id` passados à mão devem ser da mesma escola.
- **Bancos:** `school_management` (dev) e `school_management_test` (via `phpunit.xml`). O `RefreshDatabase` apaga tudo: nunca apontar os testes para o banco de dev.
- **Migrations:** sem produção ainda, as antigas podem ser editadas, seguidas de `php artisan migrate:fresh` no dev (apaga os dados, inclusive o super_admin). Uma migration nova que repete uma coluna já criada falha no `migrate:fresh`. A migration das extensões tem data posterior às do kit: ok enquanto nenhuma anterior usar as extensões.
- **Super_admin:** `php artisan app:make-super-admin <email>` (interativo; aceita `--name` e `--password`, este último recusado em produção). Em dev, `composer dev:admin` cria o `admin@example.com`, e `composer db:fresh` faz `migrate:fresh` e já recria o super_admin.
- **Patches:** `git apply` só funciona se o arquivo do projeto for idêntico ao de referência, e os testes e alguns arquivos diferem do kit (o installer gera Pest e remove o registro). Preferir arquivos completos, ou comandos.
- **CI no GitHub Actions:** `tests.yml` (Pest com PostgreSQL 18 e build do front) e `quality.yml` (jobs `backend`, `frontend` e `security`). Os workflows chamam os scripts granulares do Composer e do Bun, não o `composer ci`.
- **Revisão com agente de CLI:** um prompt por grupo de etapas em `docs/revisao/` (`prompt-revisao-etapas-1-5.md`: 1 a 5; `prompt-revisao-etapas-6-10.md`: 6 a 10). Roda em fases (0 a 6), uma sessão por fase (`/clear` entre elas), somente leitura, e termina em um `consolidado.md`.

## Descobertas do starter kit

- `EnsureTeamMembership` roda antes do binding, então nele o parâmetro `team` ainda é o slug: escola inexistente na URL responde 403, não 404.
- `fortify.home` (`/dashboard`) é usado como sufixo de `/{slug}` nas respostas de login. O `/dashboard` sem escola é atendido pelo `HomeRedirectController`: super_admin vai para `admin/schools`, membro para `/{slug}/dashboard` e usuário sem escola vê `auth/no-school`. `redirectUsersTo('/dashboard')` cobre as rotas de visitante.
