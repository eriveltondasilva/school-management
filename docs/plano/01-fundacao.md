# Fundação: stack, multi-tenancy, papéis e convenções

> Parte do plano do sistema de gestão escolar. Índice, decisões fechadas e regras de manutenção: `README.md`.

## Stack

- Laravel 13 + PostgreSQL 18, Inertia + React/TS, Tailwind + shadcn/ui.
- Base: `laravel/react-starter-kit`, **branch `teams`** (a `main` não tem teams), inspecionada no commit `e3eebe8`. Ver "Adaptação do starter kit".
- Adaptar o kit: papéis `admin`/`teacher`, sem team pessoal e sem registro público.

## Ambiente de desenvolvimento

- Windows, com Windows Terminal e Cmder. Laravel servido pelo Herd (PHP 8.5, Composer 2.11).
- Projeto em `D:\Code\laravel\school-management`.
- PostgreSQL 18 instalado à parte. Dois bancos: `school_management` (desenvolvimento) e `school_management_test` (testes, configurado no `phpunit.xml`). Os testes não rodam em SQLite: o plano usa recursos próprios do PostgreSQL (exclusion constraints, índices parciais, `jsonb`, FKs compostas).
- Testes em Pest. Comandos e saídas esperadas devem ser dados para o Cmder (uma linha por comando, sem `\` para quebrar linha). Edições em lote: ver "Ambiente e ferramentas" em `notas-de-implementacao.md`.

## Adaptação do starter kit

Aplicada na etapa 1, exceto o fluxo de convite e a limpeza do código morto de criar, excluir e sair de escola (ver `notas-de-implementacao.md`). Achados da inspeção (branch `teams`, Laravel 13). Tabelas do kit: `teams` (name, slug, is_personal, soft deletes), `team_members` (team, user, role), `team_invitations` (code, team, email, role, invited_by, expires_at, accepted_at) e `users.current_team_id`. Também vem com Fortify, passkeys e 2FA.

- **Papéis.** `TeamRole` tem `owner`/`admin`/`member`. Trocar por `admin`/`teacher`, remover `owner` e `assignable()`, e reescrever `TeamPermission` (hoje inclui `DeleteTeam`, que não faz sentido para a escola; criar e remover escola é do super\_admin).
- **Team pessoal.** Remover `is_personal`, a criação em `CreateNewUser`, `personalTeam()` e o fallback em `RedirectsToCurrentTeam`. Revisar `fallbackTeam()`.
- **Registro público.** Desligar o registro do Fortify (rota e view `auth/register`).
- **Convites.** `accept` exige usuário autenticado, então convidado sem conta não entra com o registro desligado. Criar o fluxo "aceitar convite e definir senha" **[decidido]**: o convidado recebe o link por e-mail, que valida o `code` e o e-mail do convite, e define a senha ali. Validade padrão do kit: 3 dias.
- **Team atual.** Tirar o `switchTeam()` de `EnsureTeamMembership` (decisão 2). `SetTeamUrlDefaults` pode continuar usando `currentTeam` só como padrão de URL. O middleware resolve o team por `current_team` ou `team`: o `CurrentTeam` singleton deve cobrir os dois parâmetros.
- **Slug.** `Team::boot` regenera o slug quando o nome muda, o que quebra as URLs `/{slug}/...`. Congelar: gerar só na criação; trocar de slug passa a ser ação explícita do admin.
- **Exclusão.** `Team` tem soft delete e `team_members` usa `cascadeOnDelete`. Bloquear a exclusão da escola com dados escolares (`restrictOnDelete`), em linha com as convenções.
- **Super\_admin.** Rotas próprias, fora do prefixo `{current_team}` e sem o middleware de pertença. O `EnsureTeamMembership` não deve deixar o super\_admin passar por membro.

## Multi-tenancy

- Team = escola (sem tabela `schools`). Usa o team do starter kit, sem lib de tenancy (o vínculo usuário-escola e os convites já existem: `team_members` e `team_invitations`); jobs e comandos recebem o team por um CurrentTeam singleton + job middleware. A UI exibe "Escola".
- Todo registro escolar tem `team_id` (global scope). Exceção: `grade_levels` (global).
- Trait `BelongsToTeam`: preenche `team_id` ao criar e lança exceção se não houver team. Nunca consulta sem escopo.
- Global scope exige team explícito em jobs, comandos, seeders e PDFs gerados em fila.
- Todo índice de consulta em tabela escolar começa por `team_id`. Toda FK tem índice (o Postgres não cria sozinho).
- Dados da escola em colunas de `teams`: name, `slug` (já existe; congelado, ver "Adaptação do starter kit"), `inep_code` (unique, nullable), cnpj, maintainer\_name, endereço (street, number, district, city, state, zip\_code), phone, email, authorization\_act (texto livre), logo\_path.
- `school_signatories` (team, position, name, registration\_number, is\_active). Sem coluna `role`, que conflitaria com o papel do team. Os PDFs usam os ativos no momento da emissão; o snapshot fica em `issued_documents`.

## Papéis e permissões

- **super\_admin:** flag global em `users`, fora de qualquer team, com rotas próprias (sem escopo de team). Cria escolas e convida o primeiro admin. Sem acesso a dados escolares na v1 ("entrar como" com `audit_logs`: futuro). Suas ações também são auditadas.
- **Entrada no sistema:** registro público desligado. Usuários entram por convite; escolas são criadas pelo super\_admin.
- **admin / teacher:** papel por team (tabela `team_members`, model `Membership`, enum `TeamRole`); o mesmo usuário pode ter papéis diferentes em escolas diferentes.
- **admin:** tudo na escola (cadastros, matrículas, fechamento de período e ano, reabertura, sobrescrita de resultado, grade de horários e exceções de aula).
- **teacher:** lança notas, chamada e parecer nas suas turmas. Vê os alunos delas sem CPF e documentos, a própria grade e as aulas do dia. Vê nome, parentesco e telefone do responsável como contato de emergência **\[decidido\]**.
- `homeroom_teacher_id` e `teaching_assignments.user_id` aceitam usuário com papel teacher **ou admin** naquele team **\[decidido\]**, para permitir diretor-regente em escola pequena (Action + Rule).
- Remover ou rebaixar um membro com atribuições ativas no ano aberto é bloqueado até reatribuir.
- Sem papéis student/guardian (ver "Acesso público").

## Convenções

- Código e banco em inglês; UI e termos do domínio em PT-BR.
- Autorização: Policies + escopo por team. Regras de negócio em Actions/Services, fora de controllers.
- PK `bigint` + `public_token` onde há exposição externa.
- `timestampsTz()` (o `timestamps()` do Laravel no Postgres é sem fuso).
- Enums: `string` + CHECK, com PHP backed enum, no lugar do `enum()` do Laravel.
- Dados acadêmicos com `restrictOnDelete`; quem sai do team não apaga `recorded_by` nem `written_by`.
- `Model::shouldBeStrict()` em desenvolvimento. `down()` em toda migration.

## Auditoria

- `audit_logs` (team, user\_id nullable, ip, auditable\_type/id com `morphMap`, ação, `before`/`after` em `jsonb`, quando). Tabela append-only (sem UPDATE/DELETE para a role da aplicação, ou trigger).
- Eventos: sobrescrita do resultado, reabrir período, reabrir ano, editar nota em período reaberto, alterar chamada passada, troca de papel ou remoção de membro, alteração de CPF e dados do aluno, regeneração do `public_token`, emissão de documento, mudança de esquema, nova versão da grade, criação, edição e remoção de evento do calendário com efeito letivo, cancelamento ou substituição de aula e ações do super\_admin.

## Privacidade (LGPD)

- Dados de crianças e adolescentes: base legal, finalidade e retenção definidas. O histórico é de guarda permanente, o que limita pedidos de eliminação.
- Cada escola indica o seu encarregado (DPO); um contrato simples liga a escola (controladora) ao sistema (operador). Validar com advogado antes do lançamento.
- Backups cifrados; `APP_KEY` guardada à parte.
