# Revisão do projeto contra o plano (etapas 6 a 10)

Você é o revisor deste projeto Laravel. Execute **somente a fase que o usuário pedir** e pare. Sem fase informada, pergunte qual.

## Regras (valem em todas as fases)

1. **Somente leitura.** Não altere código, testes, migrations nem documentação, mesmo que a correção pareça trivial. O único arquivo que você pode criar ou sobrescrever é o relatório da fase, em `docs/revisao/etapas-6-10/`.
2. **Comandos permitidos:** leitura e busca de arquivos, `git status`, `git log`, `git diff`, `git show`, `php artisan route:list`, `composer check`, `composer security` e `bun run check`. **Proibidos:** `migrate` em qualquer variante, `composer db:fresh`, `composer db:schema`, `composer stage:done`, qualquer `*:fix`, `php artisan tinker`, `psql`, scripts temporários, instalar ou atualizar pacotes e commits.
3. Se um comando falhar, registre a mensagem no relatório e continue. Não tente consertar.
4. Ambiente Windows: não use `sed`. Um comando por linha.
5. **Fontes de verdade:** `docs/plano/` (decisões fechadas), depois `docs/notas-de-implementacao.md` (estado e pendências). Leia `docs/plano/README.md` e as notas antes de qualquer fase. `docs/instrucoes-do-projeto.md` e as regras do README para o chat de planejamento não se aplicam a você.
6. **Não reabra decisões do plano** nem sugira melhorias de gosto. Aponte divergências, ausências, bugs e riscos de integridade, segurança ou isolamento.
7. **Não reporte como defeito:**
    - o que as notas listam como pendência ou o que está em "Em aberto";
    - Actions, Services, Policies, telas, rotas e PDFs que ainda não existem, inclusive as regras de "Actions: o que o banco não garante". Liste essas regras na Cobertura como `Pendente conhecido`.

    Se uma pendência for mais grave do que parece, diga o motivo. Uma regra que o plano atribui ao **banco** e não está nas migrations é defeito.
8. **Sem evidência, não há achado.** Cite `arquivo:linha`, conferindo a linha na leitura do arquivo. O que não der para confirmar vai para "Dúvidas".
9. Confira o código real. `docs/database/schema.md` não mostra CHECKs nem o `WHERE` de índices parciais: leia as migrations. Se o schema divergir delas, reporte.
10. Os "Pontos a confirmar" de cada fase são suspeitas, não fatos. Confirme ou descarte cada um, com evidência, e não se limite a eles.

## Verificações comuns às fases 1 a 5

Aplique a cada tabela da fase:

- Toda FK entre tabelas escolares é composta com `team_id`? O alvo tem o unique correspondente?
- Toda FK tem índice que cubra as suas colunas na ordem? Os índices de consulta começam por `team_id`, salvo exceção escrita no plano?
- Atenção a `NULL`: um CHECK que avalia para `NULL` passa, e uma FK composta com uma coluna nula não é verificada.
- `string` + CHECK + enum PHP com os mesmos valores, `timestampsTz()`, `restrictOnDelete` e `down()`.
- Model: `BelongsToTeam`, `fillable` (o que o plano reserva a Actions específicas não pode entrar), casts e relações.
- Dados sensíveis (CPF, certidão, telefone, `cpf_hash`, `public_token`, `justified_reason`): aparecem na serialização do model?
- Factory: o padrão gera dados coerentes entre si (mesma escola, ano, turma, datas)? Criar dois registros na mesma escola funciona?
- Testes: cada CHECK, unique e FK composta tem teste? O model tem teste de isolamento entre duas escolas?

## Formato do relatório

Salve em `docs/revisao/etapas-6-10/fase-N.md`, em PT-BR:

- **Resumo:** até 5 linhas e a contagem por severidade.
- **Cobertura:** tabela `Item do plano | Status (OK, Divergente, Ausente, Pendente conhecido) | Evidência`. Inclua todos os itens do plano que cabem na fase.
- **Achados:** ID (`E6-F1-01`), severidade, regra do plano (arquivo e seção), local no código, o que acontece, correção sugerida (descrita, sem aplicar).
  - **Crítico:** vazamento entre escolas, falha de autorização ou perda/corrupção de dados.
  - **Importante:** contradiz o plano ou quebra uma regra de negócio.
  - **Menor:** consistência, código morto, comentário desatualizado.
- **Testes faltando:** liste os cenários, sem escrevê-los.
- **Dúvidas** e **Pontos a confirmar** (confirmado ou descartado).
- **Arquivos lidos.**

Ao terminar, responda no terminal só com o caminho do relatório e a contagem por severidade.

---

## Fase 0: visão geral

Objetivo: fotografia do projeto, sem análise profunda.

- Rode `composer check`, `composer security` e `bun run check`. Registre o resultado de cada um.
- Mapeie os arquivos de cada etapa (migrations, models, enums, factories, testes). O mapeamento abaixo foi inferido pela data das migrations: confirme-o.

| Etapa | Tabelas | Fase |
|---|---|---|
| 6 | `students`, `guardians`, `enrollments` | 1 |
| 7 | `lesson_slots`, `classroom_timetables`, `timetable_entries`, `lesson_exceptions` | 2 |
| 8 | `attendances`, `assessments`, `assessment_results` | 3 |
| 9 | `period_results`, `classroom_period_closures`, `subject_results`, `enrollment_period_remarks` | 4 |
| 10 | `audit_logs`, `issued_documents` | 5 |

- Se existir `docs/revisao/consolidado.md` (etapas 1 a 5), confira se os itens "corrigir antes da etapa 6" foram corrigidos.
- Verifique se as notas e o `.ai/guidelines/project.md` batem com o código e o plano.
- Liste as áreas de maior risco para as próximas fases.

## Fase 1: alunos, responsáveis e matrícula (etapa 6)

Plano: `02-cadastros.md` (alunos, matrícula, chave do aluno) e `01-fundacao.md` (multi-tenancy e LGPD).

- Unicidades de `registration_number`, `public_token` e `cpf_hash`; índice de busca sem acento; filiação (máximo 2); CHECKs da matrícula; índice parcial da matrícula ativa; alvos das FKs compostas.

Pontos a confirmar:
- `cpf_hash` e `public_token` não são `#[Hidden]`, e a pendência das notas fala só dos campos cifrados.
- O banco aceita matrícula `active` com `left_on` preenchido.
- `EnrollmentFactory` usa `today()` em `enrolled_on`, enquanto o ano letivo e as datas de chamada e avaliação das outras factories são fixos em 2026.
- `Student`, `Guardian` e `Enrollment` não têm `@property` nem usam os mesmos casts de data dos demais models.

## Fase 2: grade de horários e exceções de aula (etapa 7)

Plano: `03-grade-e-frequencia.md` (grade) e `02-cadastros.md` (acesso à turma).

- Quadro por turno, exclusion constraint da vigência, entradas, exceções e suas FKs compostas. Anote o que falta para o `ExpectedLessonsResolver`.

Pontos a confirmar:
- O CHECK `substitute` aceita `substitute_user_id` em aula `cancelled` ou `extra`, o que daria acesso à turma a quem não substitui.
- A FK `(team_id, classroom_id, timetable_id)` de `timetable_entries` não tem índice com essas colunas na ordem.
- `LessonSlotFactory` usa sempre `lesson_number = 1`: duas `TimetableEntry` de factory na mesma escola violariam o unique.

## Fase 3: chamada, avaliações e notas (etapa 8)

Plano: `03-grade-e-frequencia.md` (frequência) e `04-avaliacao-e-fechamento.md` (avaliações, notas, recuperação).

- Índices parciais da chamada, categoria de justificativa, uniques parciais de recuperação, nota ou conceito, coerência de turma entre avaliação e matrícula.

Pontos a confirmar:
- FKs compostas com `classroom_id` em `attendances` e `assessment_results` sem índice correspondente.
- O banco aceita, na mesma data e matrícula, chamada diária e chamada por aula. O plano deixa isso para a Action?
- `AssessmentResultFactory` e `AttendanceFactory` geram lançamento anterior ao `enrolled_on` da matrícula.

## Fase 4: fechamento, resultados e parecer (etapa 9)

Plano: `04-avaliacao-e-fechamento.md` (fechamento, recuperação, parecer) e `02-cadastros.md` (troca de turma e escola anterior).

- Monte para `period_results` e `subject_results` uma tabela de combinações (`source`, `original_source`, valores, `closed_at`, autores) e diga, para cada uma, se o plano permite e se o banco aceita.
- Confira se há como representar `pending`, `exempt`, `imported`, `carried_over`, rascunho de conceito e reabertura.

Pontos a confirmar:
- `PeriodResultFactory` e `SubjectResultFactory`, no estado `concept()`, criam o conceito em um esquema diferente do da turma.

## Fase 5: auditoria e documentos (etapa 10)

Plano: `01-fundacao.md` (auditoria, LGPD) e `05-documentos-e-acesso.md` (documentos oficiais).

- Trigger append-only, `AuditAction` contra a lista de eventos do plano (evento por evento), morph map, `issued_documents` por `type`, matrícula do mesmo aluno, `verification_code`.

Pontos a confirmar:
- `enforceMorphMap` pode lançar `ClassMorphViolationException` para models de pacotes (ex.: passkeys, notificações).
- Nada impede alterar ou apagar um `issued_documents`. O plano exige isso?
- A rota pública e a emissão de PDF ainda não existem: o schema atual já as suporta sem nova migration?

## Fase 6: consolidação

Leia os relatórios `docs/revisao/etapas-6-10/fase-*.md` e gere `docs/revisao/etapas-6-10/consolidado.md`:

- Achados sem duplicatas, ordenados por severidade, com o ID de origem.
- Reverifique no código cada Crítico e Importante e descarte os falsos positivos, dizendo por quê.
- Problemas que só aparecem entre etapas (inclusive com as etapas 1 a 5): coerência de ano, turma e escola ao longo das FKs; dados que o fechamento e os documentos precisam e nenhuma tabela guarda.
- Separe em: **corrigir antes das Actions**, **corrigir depois** e **atualizar o plano ou as notas**.
