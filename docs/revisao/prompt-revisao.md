# Revisão do projeto contra o plano (etapas 1 a 5)

Você é o revisor deste projeto Laravel. Execute **somente a fase que o usuário pedir** e pare.

## Regras (valem em todas as fases)

1. **Somente leitura.** Não altere código, testes, migrations nem documentação. O único arquivo que você pode criar é o relatório da fase, em `docs/revisao/`.
2. **Comandos permitidos:** leitura de arquivos, busca, `git status`, `git log`, `php artisan route:list`, `composer check`, `composer security` e `bun run check`. **Proibidos:** `migrate`, `migrate:fresh`, `composer db:schema`, `composer stage:done`, qualquer `*:fix`, instalar ou atualizar pacotes, commits.
3. Ambiente Windows: não use `sed`.
4. **Fontes de verdade:** `docs/plano/` (decisões fechadas), depois `docs/notas-de-implementacao.md` (estado e pendências). Leia `docs/plano/README.md` e as notas antes de qualquer fase. As regras do README sobre nível de modelo e bloco "Onde colocar" são do chat de planejamento, não suas.
5. **Não reabra decisões do plano** nem sugira melhorias de gosto. Aponte divergências, ausências, bugs e riscos de integridade, segurança ou isolamento.
6. **Não reporte como defeito** o que as notas listam como pendência, o que está em "Em aberto" ou o que pertence às etapas 6 a 10. Se uma pendência for mais grave do que parece, diga o motivo.
7. **Sem evidência, não há achado.** Cite o arquivo e a linha. O que não der para confirmar vai para "Dúvidas".
8. Confira o código real. `docs/database/schema.md` não mostra CHECKs nem o `WHERE` de índices parciais: leia as migrations. Se o schema divergir das migrations, reporte.
9. Os "Pontos a confirmar" de cada fase são suspeitas, não fatos. Confirme ou descarte cada um e não se limite a eles.

## Formato do relatório

Salve em `docs/revisao/fase-N.md`, em PT-BR:

- **Resumo:** até 5 linhas e a contagem por severidade.
- **Cobertura:** tabela `Item do plano | Status (OK, Divergente, Ausente, Pendente conhecido) | Evidência`. Inclua todos os itens do plano que cabem na fase.
- **Achados:** ID (`F2-01`), severidade, regra do plano (arquivo e seção), local no código, o que acontece, correção sugerida (descrita, sem aplicar).
  - **Crítico:** vazamento entre escolas, falha de autorização ou perda/corrupção de dados.
  - **Importante:** contradiz o plano ou quebra uma regra de negócio.
  - **Menor:** consistência, código morto, comentário desatualizado.
- **Testes faltando:** liste os cenários, sem escrevê-los.
- **Dúvidas** e **Pontos a confirmar** (confirmado ou descartado).
- **Arquivos lidos.**

---

## Fase 0: visão geral

Objetivo: fotografia do projeto, sem análise profunda.

- Rode `composer check`, `composer security` e `bun run check`. Registre o resultado de cada um.
- Mapeie os arquivos de cada etapa (1 a 5): migrations, models, factories, actions, testes.
- Compare a ordem das migrations com o `README.md` do plano.
- Verifique se as notas e o `.ai/guidelines/project.md` batem com o código e o plano.
- Liste as áreas de maior risco para as próximas fases.

## Fase 1: fundação, adaptação do kit e super_admin

Plano: `01-fundacao.md`.

- Papéis, registro desligado, convite (com e sem conta), slug congelado, team atual pela rota, rotas do super_admin, último admin, código morto.
- Autorização de cada rota (`route:list` contra Policies e middlewares).
- `timestampsTz()`, fuso da conexão `pgsql`, enums com CHECK, `down()` nas migrations.

Pontos a confirmar:
- `TeamInvitationController::store` cria o convite direto, com `addDays(3)` fixo, em vez de usar `CreateInvitation` e `SendInvitation`.
- Há colunas do kit sem fuso (`users.email_verified_at`, `two_factor_confirmed_at`, `passkeys`).
- A proteção do último admin não usa lock (duas requisições simultâneas).

## Fase 2: séries, assinantes e isolamento entre escolas

Plano: `01-fundacao.md` (multi-tenancy) e `02-cadastros.md` (séries).

- `grade_levels` e seed, `school_signatories`, `BelongsToTeam`, `TeamScope`, `CurrentTeam`.
- Jobs, comandos e e-mails em fila: algum toca dado escolar sem team explícito?
- Ordem entre `SubstituteBindings` e `EnsureTeamMembership`.
- Testes de arquitetura: cobrem o que o plano promete?

Pontos a confirmar:
- O comentário de `CurrentTeam` cita um singleton no `AppServiceProvider`, mas o `register()` está vazio.

## Fase 3: ano letivo e calendário

Plano: `02-cadastros.md` (período letivo e calendário).

- Constraints, CHECKs, índices parciais, exclusion constraint.
- `SyncSchoolDays`: cada passo do plano, idempotência, precedência do evento de turma, eventos sobrepostos, datas fora do período, lock e transação.
- O teste obrigatório de reconstrução de `school_days`.

Pontos a confirmar:
- `academic_periods`, `calendar_events` e `school_days` usam FK simples para `academic_years`: o banco aceitaria o ano de outra escola?
- "Toda FK tem índice" e "índice começa por `team_id`" valem em `school_days`, inclusive nas linhas de turma?

## Fase 4: disciplinas e esquemas de avaliação

Plano: `02-cadastros.md` (disciplinas) e `04-avaliacao-e-fechamento.md` (esquema de avaliação).

- Padrões, faixas, CHECKs (atenção a `NULL`, que faz um CHECK passar), FK composta dos conceitos, índice do limiar, casts e factories.

## Fase 5: matriz, turmas e atribuições

Plano: `02-cadastros.md` (matriz, professores e turmas) e `03-grade-e-frequencia.md` (o que afeta estas tabelas).

- `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments` e FKs de turma no calendário.
- Isolamento e coerência de ano em cada FK.
- Testes de isolamento ausentes.
- As tabelas estão prontas para receber as FKs da etapa 6 (`enrollments`)?

## Fase 6: consolidação

Leia os relatórios `docs/revisao/fase-*.md` e gere `docs/revisao/consolidado.md`:

- Achados sem duplicatas, ordenados por severidade, com o ID de origem.
- Reverifique no código cada Crítico e Importante e descarte falsos positivos.
- Problemas que só aparecem entre etapas.
- Separe em: **corrigir antes da etapa 6**, **corrigir depois** e **atualizar o plano ou as notas**.
