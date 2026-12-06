# Sistema de gestão escolar

Ensino Fundamental (4º ao 9º ano), Brasil. Plano completo em `docs/plano/` (índice e regras em `docs/plano/README.md`). Estado do projeto e notas em `docs/notas-de-implementacao.md`.

## Regra de trabalho

- Antes de criar migration, model ou Action, leia o arquivo do plano do domínio (mapa abaixo). Não decida de memória.
- Itens marcados **[decidido]** no plano estão fechados: não reabra sem pedido explícito.
- Siga a "Ordem das migrations" (`docs/plano/README.md`). Ao concluir uma etapa, atualize "Estado atual" em `docs/notas-de-implementacao.md`.
- O starter kit já foi inspecionado e adaptado (etapa 1 concluída). Não repita a inspeção.

## Mapa do plano (`docs/plano/`)

- `01-fundacao.md`: stack, ambiente, adaptação do kit, multi-tenancy, papéis, convenções, auditoria, LGPD.
- `02-cadastros.md`: alunos, calendário, matriz curricular, turmas, matrícula.
- `03-grade-e-frequencia.md`: grade de horários e frequência.
- `04-avaliacao-e-fechamento.md`: esquemas de avaliação, notas, recuperação, fechamento, parecer.
- `05-documentos-e-acesso.md`: boletim, histórico e rota pública.

## Stack

Laravel 13, PostgreSQL 18, Inertia + React/TS, Tailwind + shadcn/ui, Pest. Starter kit React com teams, adaptado: papéis `admin`/`teacher` (enum `TeamRole`, tabela `team_members`), sem team pessoal, sem registro público.

## Ambiente

Windows (Windows Terminal + Cmder) com Herd. `sed` não existe: edições em lote por script PHP. Testes rodam em PostgreSQL (`school_management_test`), nunca em SQLite.

## Convenções

- Código, tabelas e colunas em inglês. UI e termos do domínio em PT-BR.
- Regras de negócio em Actions/Services, nunca em controllers. Autorização com Policies + escopo por team.
- Comentários só para o "porquê". Nomes descritivos, sem abreviações.
- `timestampsTz()` (nunca `timestamps()`). `down()` em toda migration.
- Enums: `string` + CHECK no banco, com PHP backed enum (nunca `enum()` do Laravel).
- Dados acadêmicos com `restrictOnDelete`. `recorded_by`/`written_by` nunca são apagados.
- Toda FK tem índice. Todo índice de consulta em tabela escolar começa por `team_id`.
- `Model::shouldBeStrict()` em desenvolvimento.

## Multi-tenancy (team = escola)

- Todo registro escolar tem `team_id` via trait `BelongsToTeam` (global scope). Exceção: `grade_levels`.
- O team atual vem da **rota**, nunca de estado persistido no usuário. A pertença é validada no route binding. `users.current_team_id` só serve para redirecionar após o login e para a troca explícita.
- Jobs, comandos, seeders e PDFs em fila recebem o team explicitamente.
- Tabelas sensíveis (`enrollments`, `attendances`, `assessment_results`): unique `(team_id, id)` + FK composta. Todo recurso novo exige teste de isolamento entre duas escolas.

## Invariantes de negócio

- Matrícula nunca é apagada: encerra-se por status. Tabelas por turma usam `enrollment_id`, não `student_id`.
- Cálculo de notas com `brick/math`, nunca `float`. Arredonda só nos resultados (período e ano), meio para cima.
- Frequência: compara sobre o valor bruto (`presentes * 100 >= mínimo * total`). Arredonda só na exibição, para baixo.
- Período ou ano fechado é imutável, exceto o admin com registro em `audit_logs`. Fechamento síncrono, em transação com `lockForUpdate` na turma.
- Chamada pendente, nota pendente e recuperação pendente bloqueiam o fechamento do período.
- Grade de horários só para turmas `per_lesson`. Aulas previstas são calculadas na hora (`ExpectedLessonsResolver`), nunca materializadas.
- Dados sensíveis (CPF, documentos, telefone, `justified_reason`) com cast `encrypted`. Nenhum dado criptografado vai para a rota pública.
- Ações críticas (sobrescrita de resultado, reabertura, mudança de dados do aluno, ações do super_admin) gravam em `audit_logs`.

## Papéis

- `super_admin`: flag global, fora de qualquer team, sem acesso a dados escolares na v1.
- `admin`: tudo na escola. `teacher`: notas, chamada e parecer nas suas turmas; não vê CPF nem documentos.
- `homeroom_teacher_id` e `teaching_assignments.user_id` aceitam teacher **ou** admin do team.
- Usuário sem conta entra por convite: recebe um link por e-mail e define a senha ali.
