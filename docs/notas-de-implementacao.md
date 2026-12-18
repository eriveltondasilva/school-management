# Notas de implementação

Registro vivo do que muda entre chats: estado do projeto, ambiente e descobertas. As decisões de negócio e de arquitetura ficam em `docs/plano/`. Regras de manutenção: `docs/plano/README.md`.

**Entra aqui** só o que mudaria o próximo passo ou custaria uma rodada para redescobrir, com um fato e o impacto. **Não entra** o que já está no código, histórico do que foi feito nem especulação. Nota que vira regra sobe para o plano e sai daqui; nota obsoleta é apagada.

## Estado atual

- Laravel 13.44, PHP 8.5, PostgreSQL 18. Banco `pgsql` (também nos testes, em banco separado). Extensões `unaccent`, `pg_trgm` e `btree_gist` habilitadas por migration. Suíte Pest verde e `composer check` (Pint, PHPStan nível 8, cobertura de tipos e Pest) verde.
- **Etapa 1 das migrations concluída** e kit adaptado: papéis `admin`/`teacher`, sem team pessoal, registro público desligado, team atual resolvido pela rota (nunca gravado pelo middleware), slug congelado, último admin protegido (Actions `RemoveMember` e `UpdateMemberRole`, com lock na escola), código morto de criar, excluir e sair de escola removido, sem exclusão de conta.
- **Fluxo do super_admin concluído (primeira fatia):** área `admin/schools` (listar e criar escola, convidar o primeiro admin, reenviar convite com código novo), convite por link com definição de senha, comando `app:make-super-admin` e redirecionamento do super_admin após o login.
- **Etapa 2 das migrations concluída:** `grade_levels` (seed do 4º ao 9º ano na própria migration) e `school_signatories`. Infraestrutura de isolamento: trait `BelongsToTeam`, `TeamScope` e `CurrentTeam` (`#[Scoped]`, definido pelo `EnsureTeamMembership`). Testes de isolamento e de arquitetura criados.
- **Etapa 3 das migrations concluída:** calendário (migrations, models, factories, `SyncSchoolDays` e teste de reconstrução de `school_days`).
- **Etapa 4 das migrations concluída:** `subjects`, `grading_schemes` e `grading_scheme_concepts`, com enums, models e factories.
- **Etapa 5 das migrations concluída:** `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments` e FKs de `classroom_id` no calendário.
- **Revisão das etapas 1 a 5 concluída** (relatórios e prompt reutilizável em `docs/revisao/`). Correções aplicadas: FK composta do ano letivo em `academic_periods`, `calendar_events` e `school_days`; índices e colunas com fuso; `EnsureTeamMembership` antes do `SubstituteBindings`; rota `/dashboard` e tela para usuário sem escola; super_admin fora dos convites; convites pelas Actions; nome reservado na criação de escola.
- **Pendências:** rótulos em PT-BR (hoje "Admin"/"Teacher" e a UI do kit em inglês); auditoria das ações do super_admin, à espera de `audit_logs` (etapa 10); excluir ou arquivar escola (em aberto no plano); Actions de criar, editar e apagar evento do calendário, com as validações do plano; Actions de ano letivo e período (com `SyncSchoolDays` e travas de peso e datas); Actions de esquema de avaliação (criar, editar, duplicar), exigindo conceitos e um limiar nos esquemas de conceito, limpando o método de recuperação ao desligar a flag e com as travas do plano; decidir se `averaging_method`, `annual_method` e `decimal_places` ficam nulos no conceito; Actions de turma (copiar a matriz, modo padrão por `AttendanceMode::defaultFor`, Rule de papel do professor, travas do plano); bloquear remoção ou rebaixamento de membro com atribuições no ano aberto; suíte de testes dedicada das etapas 4 e 5 (CHECKs, FKs compostas, isolamento); remover o valor `'Register'` de `team-invitation-alert.tsx`; relações `classroom()` em `CalendarEvent` e `SchoolDay` e state `forClassroomSubject()` na `TeachingAssignmentFactory`, quando forem usados; na etapa 8, recusa da `SyncSchoolDays` para dia com chamada.
- **A decidir ao criar as Actions:** `calendar_events` com `effect = instructional` e `follows_weekday` nulo (exige `start_date = end_date`? precisa cair dentro de um período?); se professor continua vendo e-mails de membros e convites em `settings/teams/{team}`; validar na Action que conceito não é ligado a esquema numérico; validar pertença ao team de `homeroom_teacher_id` e `closed_by` só por Action + Rule.
- **Próximo passo:** etapa 6 das migrations (`students`, `guardians`, `enrollments`).

## Ambiente e ferramentas

- **Máquina:** Windows com Windows Terminal + Cmder, Laravel servido pelo Herd (Composer 2.11). Projeto em `D:\Code\laravel\school-management`. Gerenciador de pacotes do front: `bun` (`bun run build`).
- **Terminal:** `sed` não existe (dá "O sistema não pode encontrar o caminho especificado"); `grep` e `cat` funcionam. Para edições em lote, usar um script PHP temporário (`php arquivo.php`, apagar depois) ou editar à mão. Apagar arquivo: `del caminho\arquivo`. Um comando por linha: `\` não quebra linha.
- **Testes:** Pest, estilo `test('descrição', function () { ... })`. A saída do `php artisan test` pode vir em JSON (pacote `laravel/pao`) ou no formato padrão do Pest. Para diagnóstico bastam o resumo, os nomes dos testes que falharam e as mensagens distintas. O `RefreshDatabase` só vale dentro de `tests/Feature`.
- **Qualidade:** `composer check` roda `lint`, `types`, `types:coverage` e `test`; `composer test` roda só o Pest; `composer lint:fix` corrige o estilo. O `pint.json` exige `strict_types`, `final class` e ordem de membros. O hook de pre-commit roda `vp staged` (Pint nos PHP).
- **Bancos:** `school_management` (dev) e `school_management_test` (via `phpunit.xml`). O `RefreshDatabase` apaga tudo: nunca apontar os testes para o banco de dev.
- **Migrations:** sem produção ainda, as antigas podem ser editadas, seguidas de `php artisan migrate:fresh` no dev (apaga os dados, inclusive o super_admin: recriar com `app:make-super-admin`). Uma migration nova que repete uma coluna já criada falha no `migrate:fresh`.
- **Super_admin:** `php artisan app:make-super-admin <email>`.
- **Fuso do PostgreSQL:** o servidor local está em `America/Sao_Paulo`, não em UTC. Sem `'timezone' => 'UTC'` na conexão `pgsql` (`config/database.php`), o `timestamptz` grava as datas deslocadas em 3 horas. Foi o que fez falhar o teste de convite expirado há 1 minuto.
- **Patches:** `git apply` só funciona se o arquivo do projeto for idêntico ao de referência, e os testes e alguns arquivos diferem do kit (o installer gera Pest e remove o registro). Preferir arquivos completos por arquivo, ou comandos.
- **Arquivos do projeto no Claude:** somente leitura para a IA; o que ela altera só vale depois de aplicado no repositório e atualizado no projeto.
- **Schema para o chat:** `composer db:schema` roda as migrations no banco de dev e regenera docs/database/schema.md, que é o arquivo anexado ao projeto no Claude. O schema não mostra CHECKs nem o WHERE dos índices parciais (valem os arquivos do plano). `composer stage:done` fecha a etapa (`db:schema`, `lint:fix` e `check`).
- **CI no GitHub Actions:** `tests.yml` (Pest com PostgreSQL 18 e build do front) e `quality.yml` (jobs `backend`, `frontend` e `security`, em paralelo). Os workflows chamam os scripts granulares do Composer e do Bun, e não o `composer ci`.
- **Revisão com agente de CLI:** `docs/revisao/prompt-revisao.md` roda em fases (0 a 6), uma sessão por fase (`/clear` entre elas), somente leitura, e termina em `docs/revisao/consolidado.md`. Reaproveitável a cada grupo de etapas.

## Descobertas do starter kit

- O installer removeu `CreateNewUser` e o `RegistrationTest`. A versão gerada (Laravel 13.44.1) coincide com a branch `teams` nos arquivos de teams.
- `UserFactory` cria uma escola para cada usuário (`afterCreating`, usuário como admin) e define o team atual; muitos testes dependem disso. O estado `User::factory()->superAdmin()` não cria escola.
- `ClassroomFactory` reaproveita o ano letivo 2026 da escola; `CalendarEventFactory` cria outro, então passar `academic_year_id` se o ano já existir. Com a FK composta, `team_id` e `academic_year_id` passados à mão devem ser da mesma escola.
- `EnsureTeamMembership` resolve o team pela rota só em memória (`setRelation`, `syncOriginalAttribute`, `URL::defaults`) e define o `CurrentTeam`, sem gravar `users.current_team_id`. O campo só muda no login e na troca explícita (`teams.switch`).
- `EnsureTeamMembership` tem prioridade sobre o `SubstituteBindings` (`bootstrap/app.php`). Por isso, nele o parâmetro de rota `team` ainda é o slug, e uma escola inexistente na URL responde 403 em vez de 404.
- `fortify.home` (`/dashboard`) é usado como sufixo de `/{slug}` nas respostas de login. O `/dashboard` sem escola é atendido pelo `HomeRedirectController`: super_admin vai para `admin/schools`, membro para `/{slug}/dashboard` e usuário sem escola vê a tela `auth/no-school`. `redirectUsersTo('/dashboard')` cobre as rotas de visitante.
- `Model::shouldBeStrict()` ainda não está ativado no `AppServiceProvider` (o plano prevê). Ativar em etapa própria, porque o código do kit pode violá-lo.
- A migration das extensões (`2026_12_04_204100_enable_postgres_extensions`) tem data posterior às migrations do kit: correta enquanto nenhuma migration anterior usar as extensões.
- Rótulos dos papéis vêm de `TeamRole::label()` em inglês ("Admin", "Teacher"). Traduzir na etapa da UI. As páginas novas (`admin/schools`, `auth/accept-invitation`, `auth/no-school`) já estão em PT-BR.
