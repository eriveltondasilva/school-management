# Fundação: stack, multi-tenancy, papéis e convenções

## Stack

- Laravel 13 + PostgreSQL 18, Inertia + React/TS, Tailwind + shadcn/ui.
- Base: `laravel/react-starter-kit`, branch `teams` (a `main` não tem teams), commit `e3eebe8`. Vem com Fortify, passkeys e 2FA.
- Testes em Pest, só em PostgreSQL (o plano usa exclusion constraints, índices parciais, `jsonb`, FKs compostas; não rodam em SQLite).
- **UI:** shadcn/ui com estilo `base-vega` (ver `components.json`), sobre **Base UI** (`@base-ui/react`), não Radix. Componente do shadcn entra por CLI em `@/components/ui`. Componente próprio, quando o shadcn não cobrir, é criado sobre primitivos do Base UI, com `cva` + `cn`, seguindo o padrão dos de `ui/`. Sem Radix nem outra lib de componentes. A API do Base UI difere da do Radix (ex.: prop `render` no lugar de `asChild`): conferir a documentação do Base UI antes de escrever. Documentação de referência: https://ui.shadcn.com/llms.txt e https://base-ui.com/llms.txt (índices; abrir a página do componente em questão). Antes de criar ou alterar componente, consultar a doc atual e o padrão dos arquivos existentes em `@/components/ui`; não escrever a API de memória.

## Multi-tenancy

- Team = escola (sem tabela `schools`), sem lib de tenancy. Jobs e comandos recebem o team por um `CurrentTeam` com escopo por request/job (`#[Scoped]`) + job middleware. A UI exibe "Escola".
- **Isolamento:** validação por team em toda Action/Rule; unique `(team_id, id)` e FK composta nas tabelas sensíveis (`enrollments`, `attendances`, `assessment_results`); teste de isolamento entre duas escolas.
- **Team atual:** derivado da rota, nunca de estado persistido (duas abas em escolas diferentes gravariam no team errado). `users.current_team_id` serve só para redirecionar após o login e muda no login e em `teams.switch`. A pertença é validada no route binding. O `EnsureTeamMembership` não grava nada e tem prioridade sobre o `SubstituteBindings`, para que o `CurrentTeam` já esteja definido quando um model escolar for resolvido pela rota.
- Todo registro escolar tem `team_id` (global scope). Exceção: `grade_levels` (global).
- Trait `BelongsToTeam`: preenche `team_id` ao criar e lança exceção se não houver team. Nunca consulta sem escopo. Jobs, comandos, seeders e PDFs em fila exigem team explícito.
- Todo índice de consulta em tabela escolar começa por `team_id`. Toda FK tem índice.
- **Slug** congelado: gerado só na criação; trocar é ação explícita do admin.
- **Exclusão:** `Team` tem soft delete e `team_members` usa `cascadeOnDelete`. Bloquear a exclusão da escola com dados escolares (`restrictOnDelete`).
- Dados da escola em colunas de `teams`: name, `slug`, `inep_code` (unique, nullable), cnpj, maintainer_name, endereço (street, number, district, city, state, zip_code), phone, email, authorization_act (texto livre), logo_path.
- `school_signatories` (team, position, name, registration_number opcional, is_active). Sem coluna `role` (conflitaria com o papel do team). Os PDFs usam os ativos na emissão; o snapshot fica em `issued_documents`.

## Papéis e permissões

- **super_admin:** flag global em `users`, fora de qualquer team, com rotas próprias. Cria escolas e convida o primeiro admin. Sem acesso a dados escolares na v1 ("entrar como": futuro). Ações auditadas. O e-mail de um super_admin não pode ser convidado para uma escola e ele não aceita convite.
- **Entrada no sistema:** registro público desligado; usuários entram por convite.
- **Conta:** o usuário não exclui a própria conta (o histórico acadêmico referencia `users` com `restrictOnDelete`). Para tirar o acesso, o admin remove o membro da escola.
- **Usuário sem escola:** é um estado, não um papel (quem não é super_admin e não tem participação em nenhuma escola). Em `/dashboard` vê os convites pendentes e pode aceitá-los ou recusá-los.
- **admin / teacher:** papel por team (`team_members`, model `Membership`, enum `TeamRole`); o mesmo usuário pode ter papéis diferentes em escolas diferentes.
- **admin:** tudo na escola (cadastros, matrículas, fechamento de período e ano, reabertura, sobrescrita de resultado, grade de horários e exceções de aula).
- **teacher:** lança notas, chamada e parecer nas suas turmas. Vê os alunos delas sem CPF e documentos, a própria grade e as aulas do dia. Vê nome, parentesco e telefone do responsável como contato de emergência.
- `homeroom_teacher_id` e `teaching_assignments.user_id` aceitam usuário com papel teacher **ou admin** no team (diretor-regente em escola pequena), via Action + Rule.
- Remover ou rebaixar membro com atribuições ativas no ano aberto é bloqueado até reatribuir.
- Sem papéis student/guardian.

## Convenções

- Código e banco em inglês; UI e termos do domínio em PT-BR.
- Autorização: Policies + escopo por team. Regras de negócio em Actions/Services, fora de controllers.
- PK `bigint` + `public_token` onde há exposição externa.
- `timestampsTz()` (o `timestamps()` do Laravel no Postgres é sem fuso).
- Enums: `string` + CHECK, com PHP backed enum, no lugar do `enum()` do Laravel.
- Dados acadêmicos com `restrictOnDelete`; quem sai do team não apaga `recorded_by` nem `written_by`.
- `Model::shouldBeStrict()` em desenvolvimento. `down()` em toda migration.
- Conexão `pgsql` com `'timezone' => 'UTC'` em `config/database.php`, igual ao fuso do app. Sem isso o PostgreSQL interpreta as datas gravadas no fuso do servidor e o `timestamptz` fica deslocado.
- Testes de arquitetura (Pest arch(), em `tests/Unit/ArchitectureTest.php`) garantem: models escolares usam `BelongsToTeam`; Actions e Models não dependem da camada HTTP nem do Inertia; enums backed por string; sem env() fora de config/; sem `floatval/round/floor/ceil` em `App\Services`; `withoutGlobalScope(s)` e `newQueryWithoutScope` só em arquivos de uma lista explícita (varre `app/`, `bootstrap/`, `database/` e `routes/`).

## Auditoria

- `audit_logs` (team, user_id nullable, ip, auditable_type/id com `morphMap`, ação, `before`/`after` em `jsonb`, quando). Append-only (sem UPDATE/DELETE para a role da aplicação, ou trigger).
- Eventos: sobrescrita do resultado, reabrir período, reabrir ano, editar nota em período reaberto, alterar chamada de período ou ano fechado, troca de papel ou remoção de membro, alteração de CPF e dados do aluno, regeneração do `public_token`, emissão de documento, mudança de esquema, nova versão da grade, criação, edição e remoção de evento do calendário com efeito letivo, cancelamento ou substituição de aula, ações do super_admin.

## Privacidade (LGPD)

- Dados de crianças e adolescentes: base legal, finalidade e retenção definidas. O histórico é de guarda permanente, o que limita pedidos de eliminação.
- A escola é a controladora e o sistema, o operador: contrato simples (finalidades, segurança, devolução dos dados), encarregado (DPO) indicado por cada escola e coleta mínima. Validar com advogado antes do lançamento.
- Backups cifrados. `APP_KEY` em backup separado: perdê-la significa perder os campos criptografados.
