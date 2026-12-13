# Notas de implementação

Registro vivo do que muda entre chats: estado do projeto, ambiente e descobertas. As decisões de negócio e de arquitetura ficam em `docs/plano/`. Regras de manutenção: `docs/plano/README.md`.

**Entra aqui** só o que mudaria o próximo passo ou custaria uma rodada para redescobrir, com um fato e o impacto. **Não entra** o que já está no código, histórico do que foi feito nem especulação. Nota que vira regra sobe para o plano e sai daqui; nota obsoleta é apagada.

## Estado atual

- Laravel 13.44, PHP 8.5, PostgreSQL 18. Banco `pgsql` (também nos testes, em banco separado). Extensões `unaccent`, `pg_trgm` e `btree_gist` habilitadas por migration. Suíte Pest verde (124 testes), `composer check` (Pint, PHPStan nível 8, cobertura de tipos e Pest) verde.
- **Etapa 1 das migrations concluída** e kit adaptado: papéis `admin`/`teacher`, sem team pessoal, registro público desligado, team atual resolvido pela rota (nunca gravado pelo middleware), slug congelado, último admin protegido, código morto de criar, excluir e sair de escola removido.
- **Fluxo do super_admin concluído (primeira fatia):** área `admin/schools` (listar e criar escola, convidar o primeiro admin, reenviar convite com código novo), convite por link com definição de senha, comando `app:make-super-admin` e redirecionamento do super_admin após o login.
- **Etapa 2 das migrations concluída:** `grade_levels` (seed do 4º ao 9º ano na própria migration) e `school_signatories`. Infraestrutura de isolamento: trait `BelongsToTeam`, `TeamScope` e singleton `CurrentTeam` (definido pelo `EnsureTeamMembership`). Testes de isolamento e de arquitetura criados.
- **Etapa 3 das migrations concluída:** calendário (migrations, models, factories, `SyncSchoolDays` e teste de reconstrução de `school_days`).
- **Etapa 4 das migrations concluída:** `subjects`, `grading_schemes` e `grading_scheme_concepts`, com enums, models e factories.
- **Etapa 5 das migrations concluída:** `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments` e FKs de `classroom_id` no calendário.
- **Pendências:** rótulos em PT-BR (hoje "Admin"/"Teacher" e a UI do kit em inglês); auditoria das ações do super_admin, à espera de `audit_logs` (etapa 10); excluir ou arquivar escola (em aberto no plano); Actions de criar, editar e apagar evento do calendário, com as validações do plano; Actions de esquema de avaliação (criar, editar, duplicar), exigindo conceitos e um limiar nos esquemas de conceito, com as travas do plano; decidir se `averaging_method`, `annual_method` e `decimal_places` ficam nulos no conceito; Actions de turma (copiar a matriz, modo padrão por `AttendanceMode::defaultFor`, Rule de papel do professor, travas do plano); bloquear remoção ou rebaixamento de membro com atribuições no ano aberto; testes de isolamento das tabelas da etapa 5; na etapa 8, recusa da `SyncSchoolDays` para dia com chamada.
- **Próximo passo:** etapa 6 das migrations (`students`, `guardians`, `enrollments`).

## Ambiente e ferramentas

- **Máquina:** Windows com Windows Terminal + Cmder, Laravel servido pelo Herd (Composer 2.11). Projeto em `D:\Code\laravel\school-management`. Gerenciador de pacotes do front: `bun` (`bun run build`).
- **Terminal:** `sed` não existe (dá "O sistema não pode encontrar o caminho especificado"); `grep` e `cat` funcionam. Para edições em lote, usar um script PHP temporário (`php arquivo.php`, apagar depois) ou editar à mão. Apagar arquivo: `del caminho\arquivo`. Um comando por linha: `\` não quebra linha.
- **Testes:** Pest, estilo `test('descrição', function () { ... })`. A saída do `php artisan test` pode vir em JSON (pacote `laravel/pao`) ou no formato padrão do Pest. Para diagnóstico bastam o resumo, os nomes dos testes que falharam e as mensagens distintas.
- **Qualidade:** `composer check` roda `lint`, `types`, `types:coverage` e `test`; `composer test` roda só o Pest; `composer lint:fix` corrige o estilo. O `pint.json` exige `strict_types`, `final class` e ordem de membros. O hook de pre-commit roda `vp staged` (Pint nos PHP). O composer test também roda pest --type-coverage --min=100 (test:types), entre o PHPStan e o artisan test.
- **Bancos:** `school_management` (dev) e `school_management_test` (via `phpunit.xml`). O `RefreshDatabase` apaga tudo: nunca apontar os testes para o banco de dev.
- **Migrations:** sem produção ainda, as antigas podem ser editadas, seguidas de `php artisan migrate:fresh` no dev (apaga os dados).
- **Super_admin:** `php artisan app:make-super-admin <email>`.
- **Fuso do PostgreSQL:** o servidor local está em `America/Sao_Paulo`, não em UTC. Sem `'timezone' => 'UTC'` na conexão `pgsql` (`config/database.php`), o `timestamptz` grava as datas deslocadas em 3 horas. Foi o que fez falhar o teste de convite expirado há 1 minuto.
- **Patches:** `git apply` só funciona se o arquivo do projeto for idêntico ao de referência, e os testes e alguns arquivos diferem do kit (o installer gera Pest e remove o registro). Preferir arquivos completos por arquivo, ou comandos.
- **Arquivos do projeto no Claude:** somente leitura para a IA; o que ela altera só vale depois de aplicado no repositório e atualizado no projeto.
- **Schema para o chat:** `composer db:schema` roda as migrations no banco de dev e regenera docs/database/schema.md, que é o arquivo anexado ao projeto no Claude. O schema não mostra CHECKs nem o WHERE dos índices parciais (valem os arquivos do plano). `composer stage:done` fecha a etapa (`db:schema`, `lint:fix` e `check`).
- **CI no GitHub Actions:** `tests.yml` (Pest com PostgreSQL 18 e build do front) e `quality.yml` (jobs `backend`, `frontend` e `security`, em paralelo). Os workflows chamam os scripts granulares do Composer e do Bun, e não o `composer ci`.

## Descobertas do starter kit

- O installer removeu `CreateNewUser` e o `RegistrationTest`. A versão gerada (Laravel 13.44.1) coincide com a branch `teams` nos arquivos de teams.
- `UserFactory` cria uma escola para cada usuário (`afterCreating`, usuário como admin) e define o team atual; muitos testes dependem disso. O estado `User::factory()->superAdmin()` não cria escola.
- `ClassroomFactory` reaproveita o ano letivo 2026 da escola; `CalendarEventFactory` cria outro, então passar `academic_year_id` se o ano já existir.
- `EnsureTeamMembership` resolve o team pela rota só em memória (`setRelation`, `syncOriginalAttribute`, `URL::defaults`) e define o `CurrentTeam`, sem gravar `users.current_team_id`. O campo só muda no login e na troca explícita (`teams.switch`).
- O `SubstituteBindings` roda antes do `EnsureTeamMembership`. Ao criar o primeiro recurso escolar com route binding, definir o `CurrentTeam` antes dele (por exemplo, no binding de `current_team` ou por prioridade de middleware).
- `Model::shouldBeStrict()` ainda não está ativado no `AppServiceProvider` (o plano prevê). Ativar em etapa própria, porque o código do kit pode violá-lo.
- A migration das extensões (`2026_12_04_204100_enable_postgres_extensions`) tem data posterior às migrations do kit: correta enquanto nenhuma migration anterior usar as extensões.
- Rótulos dos papéis vêm de `TeamRole::label()` em inglês ("Admin", "Teacher"). Traduzir na etapa da UI. As páginas novas (`admin/schools`, `auth/accept-invitation`) já estão em PT-BR.
