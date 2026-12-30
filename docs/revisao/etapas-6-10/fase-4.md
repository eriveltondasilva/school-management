# Revisão — Fase 4: fechamento, resultados e parecer (etapa 9)

## Resumo

As tabelas `period_results`, `classroom_period_closures`, `subject_results` e `enrollment_period_remarks`, seus models, enums e CHECKs no PostgreSQL estão alinhados ao plano (`04-avaliacao-e-fechamento.md` e `02-cadastros.md`). Todas as FKs escolares são compostas com `team_id`, possuem índices na ordem correta, `restrictOnDelete`, `timestampsTz()` e `down()`. Os problemas encontrados restringem-se à coerência das factories (`concept()` em esquema diferente do da turma e autores em outra escola) e à ausência de testes de isolamento multi-tenant para os 4 models.

**Contagem por severidade:** Crítico: 0 | Importante: 0 | Menor: 3

---

## Cobertura

| Item do plano | Status | Evidência |
|---|---|---|
| `period_results`: colunas, `decimal(5,2)`, `timestampsTz()`, `down()` | OK | `database/migrations/2026_12_17_000001_create_period_results_table.php:14-31`, `80-83` |
| `period_results`: FKs compostas com `team_id`, `restrictOnDelete`, índices | OK | `database/migrations/2026_12_17_000001_create_period_results_table.php:33-60` |
| `period_results`: CHECKs (`source`, `original_source`, `carried_over`, `result`, `calculated_average`, `imported_values`, `imported_by`, `recovery`, `concept_author`, `draft`) | OK | `database/migrations/2026_12_17_000001_create_period_results_table.php:62-77` |
| `classroom_period_closures`: unique `(team_id, classroom_id, academic_period_id)`, FKs, índices, `down()` | OK | `database/migrations/2026_12_17_000002_create_classroom_period_closures_table.php:14-42` |
| `subject_results`: unique `(team_id, enrollment_id, subject_id)`, `decimal(5,2)`, FKs, CHECKs, `down()` | OK | `database/migrations/2026_12_17_000003_create_subject_results_table.php:14-63` |
| `enrollment_period_remarks`: unique `(team_id, enrollment_id, academic_period_id)`, FKs, índices, `down()` | OK | `database/migrations/2026_12_17_000004_create_enrollment_period_remarks_table.php:14-42` |
| Enums (`PeriodResultSource`, `EnrollmentOutcome`, `FailureReason`) | OK | `app/Enums/PeriodResultSource.php:7-12`, `app/Enums/EnrollmentOutcome.php:7-11`, `app/Enums/FailureReason.php:7-11` |
| Models: `BelongsToTeam`, `fillable` (sem `closed_at` em resultados), casts e relações | OK | `app/Models/PeriodResult.php:31-105`, `app/Models/ClassroomPeriodClosure.php:22-63`, `app/Models/SubjectResult.php:27-80`, `app/Models/EnrollmentPeriodRemark.php:21-61` |
| `docs/database/schema.md` sincronizado com as migrations da etapa 9 | OK | `docs/database/schema.md:140-156`, `213-229`, `430-454`, `516-536` |
| Representação de `pending`, `exempt`, `imported`, `carried_over`, rascunho de conceito e reabertura | OK | Ver seção específica abaixo |
| `PeriodResultFactory::concept()` / `SubjectResultFactory::concept()` coerentes com esquema da turma | Divergente | `database/factories/PeriodResultFactory.php:51-59`, `database/factories/SubjectResultFactory.php:42-50` (**E9-F4-01**) |
| Testes de isolamento entre escolas para os 4 models | Ausente | `tests/Feature/Tenancy/AcademicModelsIsolationTest.php:40,54` (**E9-F4-02**) |
| Actions de fechamento, reabertura, parecer, troca de turma, cálculo (`brick/math`) e validações não garantidas pelo banco (período do ano da turma, conceito do esquema da turma, `subject_results` só em `active`, `origin_school_name` obrigatório com `imported`) | Pendente conhecido | `docs/plano/04-avaliacao-e-fechamento.md:83-91`, `docs/notas-de-implementacao.md:11-16` |

---

## Tabela de combinações (`period_results` e `subject_results`)

### `period_results`

| `source` | `original_source` | Valores (`average`, `recovery_score`, `score`, `concept_id`) | `closed_at` | Autores (`recorded_by`, `imported_by`) | Plano permite? | Banco aceita? (CHECK) |
|---|---|---|---|---|---|---|
| `calculated` | `NULL` | `average` + `score` (+ `recovery_score` opcional), `concept_id = NULL` | Preenchido | `recorded_by = NULL` (ou preenchido), `imported_by = NULL` | Sim (fechamento numérico) | Sim |
| `calculated` | `NULL` | `average` + `score`, `concept_id = NULL` | `NULL` | `imported_by = NULL` | Não (só rascunho de conceito tem `closed_at` nulo) | Não (`period_results_draft_check`) |
| `calculated` | `NULL` | `concept_id` preenchido, numéricos `NULL` | `NULL` | `recorded_by` preenchido, `imported_by = NULL` | Sim (rascunho de conceito do período) | Sim |
| `calculated` | `NULL` | `concept_id` preenchido, numéricos `NULL` | Preenchido | `recorded_by` preenchido, `imported_by = NULL` | Sim (conceito fechado) | Sim |
| `calculated` | `NULL` | `concept_id` preenchido, numéricos `NULL` | Qualquer | `recorded_by = NULL` | Não (`recorded_by` guarda quem escolheu) | Não (`period_results_concept_author_check`) |
| `calculated` | `NULL` | `score = NULL`, `concept_id = NULL` (ex.: `pending`) | Qualquer | Qualquer | Não (`pending` não gera linha) | Não (`period_results_result_check`) |
| `calculated` | `NULL` | `score` e `concept_id` preenchidos | Preenchido | `recorded_by` preenchido | Não | Não (`period_results_result_check`) |
| `calculated` | `NULL` | `recovery_score` preenchido, `average = NULL` | Preenchido | `recorded_by` preenchido | Não (conceito não tem recuperação; recuperação exige média) | Não (`period_results_recovery_check`) |
| `imported` | `NULL` | `score` preenchido, `average = NULL`, `recovery_score = NULL`, `concept_id = NULL` | Preenchido | `imported_by` preenchido | Sim (nota de escola anterior) | Sim |
| `imported` | `NULL` | `concept_id` preenchido, numéricos `NULL` | Preenchido | `imported_by` preenchido, `recorded_by = NULL` | Sim (conceito equivalente importado) | Sim |
| `imported` | `NULL` | Qualquer valor válido | `NULL` | `imported_by` preenchido | Não (`imported` já entra fechado) | Não (`period_results_draft_check`) |
| `imported` | `NULL` | `average` ou `recovery_score` preenchido | Preenchido | `imported_by` preenchido | Não (importado não tem média nem recuperação de período) | Não (`period_results_imported_values_check`) |
| `imported` | `NULL` | `score` ou `concept_id` preenchido | Preenchido | `imported_by = NULL` | Não (`imported_by` obrigatório) | Não (`period_results_imported_by_check`) |
| `exempt` | `NULL` | Todos nulos | Preenchido | `recorded_by = NULL`, `imported_by = NULL` | Sim (dispensa por matrícula tardia) | Sim |
| `exempt` | `NULL` | Todos nulos | `NULL` | `NULL` | Não | Não (`period_results_draft_check`) |
| `exempt` | `NULL` | Algum valor preenchido | Preenchido | `NULL` | Não (em `exempt`, todos os valores nulos) | Não (`period_results_result_check`) |
| `carried_over` | `calculated` | Mesmas regras do `calculated` fechado | Preenchido | Mesmas regras do `calculated` | Sim (cópia fechada na troca de turma) | Sim |
| `carried_over` | `calculated` | `concept_id` preenchido | `NULL` | `recorded_by` preenchido | Não (período aberto não migra) | Não (`period_results_draft_check`) |
| `carried_over` | `imported` | Mesmas regras do `imported` fechado | Preenchido | `imported_by` preenchido | Sim (cópia de importado) | Sim |
| `carried_over` | `exempt` | Todos nulos | Preenchido | `NULL` | Sim (cópia de dispensado) | Sim |
| `carried_over` | `NULL` ou `carried_over` | Qualquer | Preenchido | Qualquer | Não | Não (`period_results_carried_over_check` / `period_results_original_source_check`) |

### `subject_results`

| Valores (`annual_average`, `final_recovery_score`, `final_score`, `concept_id`) | `closed_at` | `recorded_by` | Plano permite? | Banco aceita? (CHECK) |
|---|---|---|---|---|
| `annual_average` + `final_score` (+ `final_recovery_score` opcional), `concept_id = NULL` | Preenchido | `NULL` (ou preenchido) | Sim (fechamento anual numérico) | Sim |
| `annual_average` + `final_score`, `concept_id = NULL` | `NULL` | `NULL` | Não | Não (`subject_results_draft_check`) |
| `concept_id` preenchido, numéricos `NULL` | `NULL` | Preenchido | Sim (rascunho do conceito anual) | Sim |
| `concept_id` preenchido, numéricos `NULL` | Preenchido | Preenchido | Sim (conceito anual fechado) | Sim |
| `concept_id` preenchido, numéricos `NULL` | Qualquer | `NULL` | Não (`recorded_by` obrigatório) | Não (`subject_results_concept_author_check`) |
| `final_score` e `concept_id` ambos nulos ou ambos preenchidos | Preenchido | Qualquer | Não | Não (`subject_results_result_check`) |
| `final_score` preenchido e `annual_average = NULL` (ou inverso) | Preenchido | Qualquer | Não | Não (`subject_results_average_check`) |
| `final_recovery_score` preenchido e `annual_average = NULL` | Preenchido | Preenchido | Não | Não (`subject_results_recovery_check`) |

### Representação dos estados exigidos

- **`pending`:** no período, ausência de linha em `period_results` (ex.: tudo `excused` não gera linha); no ano, `EnrollmentOutcome::Pending` (`'pending'`) em `enrollments.outcome` e `calculated_outcome` (`app/Enums/EnrollmentOutcome.php:10`).
- **`exempt`:** `period_results.source = 'exempt'` (ou `original_source = 'exempt'` quando `carried_over`), com `average`, `recovery_score`, `score` e `concept_id` nulos e `closed_at` preenchido.
- **`imported`:** `period_results.source = 'imported'` (ou `original_source = 'imported'`), com `imported_by` preenchido, `average` e `recovery_score` nulos, `score` ou `concept_id` preenchido, `closed_at` preenchido e `enrollments.origin_school_name` na matrícula.
- **`carried_over`:** `period_results.source = 'carried_over'` com `original_source` em `('calculated', 'imported', 'exempt')`, preservando as regras da origem via `COALESCE(original_source, source)`.
- **Rascunho de conceito:** `period_results` (`source = 'calculated'`, `concept_id` e `recorded_by` preenchidos, `closed_at = NULL`) e `subject_results` (`concept_id` e `recorded_by` preenchidos, `closed_at = NULL`).
- **Reabertura:** no período, remove `classroom_period_closures`, exclui `period_results` numéricos com `source = 'calculated'`, redefine `closed_at = NULL` nos de conceito e mantém `imported`, `carried_over` e `exempt`. No ano, limpa `classrooms.closed_at`/`closed_by`, exclui `subject_results` e limpa `outcome`, `calculated_outcome`, `failure_reason`, `final_attendance_percentage` e `outcome_override_*` em `enrollments`. (A alternativa em "Em aberto" de manter o conceito anual como rascunho com `closed_at = NULL` também é suportada pelo schema.)

---

## Achados

### E9-F4-01 — Factories `PeriodResultFactory` e `SubjectResultFactory` no estado `concept()` criam conceito em outro esquema
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/04-avaliacao-e-fechamento.md` (seções "Esquema de avaliação" e "Actions: o que o banco não garante" — conceito pertence ao esquema da turma).
- **Local:** `database/factories/PeriodResultFactory.php:51-59` e `database/factories/SubjectResultFactory.php:42-50`.
- **O que acontece:** A `definition()` cria uma `Enrollment` cuja `Classroom` usa `GradingScheme::factory()` (esquema `numeric`), enquanto o estado `concept()` (e `conceptDraft()`, que o reutiliza) chama `GradingSchemeConcept::factory()->create(['team_id' => $attributes['team_id']])`, criando um novo `GradingScheme` do tipo `concept`. O registro resultante aponta para um conceito de um esquema diferente do da turma.
- **Correção sugerida:** Reaproveitar ou criar um `GradingScheme` de conceito na turma da matrícula (ou ajustar o `grading_scheme_id` da turma quando aplicável, ou aceitar `GradingScheme` / usar `forScheme` com esquema de conceito vinculado à turma).

### E9-F4-02 — Ausência de testes de isolamento multi-tenant para os models da etapa 9
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/01-fundacao.md` (multi-tenancy / `BelongsToTeam`) e verificação comum de testes entre duas escolas.
- **Local:** `tests/Feature/Tenancy/AcademicModelsIsolationTest.php:40,54`.
- **O que acontece:** `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult` e `EnrollmentPeriodRemark` usam `BelongsToTeam`, mas não estão incluídos em `AcademicModelsIsolationTest` nem possuem outro teste verificando isolamento de leitura/exclusão entre duas escolas.
- **Correção sugerida:** Adicionar os 4 models ao conjunto testado em `AcademicModelsIsolationTest` (ou em teste equivalente de isolamento por `CurrentTeam`).

### E9-F4-03 — Factories da etapa 9 criam usuários autores fora da escola do registro
- **Severidade:** Menor
- **Regra do plano:** Coerência de factory (dados coerentes entre si na mesma escola).
- **Local:** `database/factories/PeriodResultFactory.php:57,71`, `database/factories/SubjectResultFactory.php:48`, `database/factories/ClassroomPeriodClosureFactory.php:34`, `database/factories/EnrollmentPeriodRemarkFactory.php:35`.
- **O que acontece:** `recorded_by`, `imported_by`, `closed_by` e `written_by` usam `User::factory()`, que por padrão (`UserFactory::afterCreating`) cria o usuário como admin de uma nova escola, e não como membro de `$attributes['team_id']`.
- **Correção sugerida:** Associar o usuário criado à escola `$attributes['team_id']` (ex.: `User::factory()->adminIn(...)` ou `teacherIn(...)`, conforme o papel esperado).

---

## Testes faltando

- Isolamento multi-tenant (`CurrentTeam`) para `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult` e `EnrollmentPeriodRemark`.
- FKs compostas com `team_id` de outra escola em `ResultConstraintsTest`:
  - `period_results`: `subject_id`, `academic_period_id` e `concept_id` de outra escola;
  - `subject_results`: `subject_id` e `concept_id` de outra escola;
  - `classroom_period_closures`: `academic_period_id` de outra escola;
  - `enrollment_period_remarks`: `academic_period_id` de outra escola.
- `restrictOnDelete` para `enrollments`, `subjects`, `grading_scheme_concepts`, `classrooms` e `users` (`recorded_by`, `imported_by`, `closed_by`, `written_by`) nas 4 tabelas.
- CHECK `period_results_draft_check` recusando `closed_at = NULL` quando `source` é `imported`, `exempt` ou `carried_over` (mesmo com `concept_id` preenchido).
- Estados de factory ainda não exercitados em `ResultConstraintsTest`: `PeriodResultFactory::concept()` (fechado), `PeriodResultFactory::carriedOver()` (sobre `calculated`) e `SubjectResultFactory::concept()` (fechado).

---

## Dúvidas

Nenhuma.

---

## Pontos a confirmar

- **`PeriodResultFactory` e `SubjectResultFactory`, no estado `concept()`, criam o conceito em um esquema diferente do da turma:** **Confirmado** (`database/factories/PeriodResultFactory.php:51-59` e `database/factories/SubjectResultFactory.php:42-50`; registrado em **E9-F4-01**).

---

## Arquivos lidos

- `docs/revisao/prompt-revisao-etapas-6-10.md`
- `docs/plano/README.md`
- `docs/notas-de-implementacao.md`
- `docs/plano/04-avaliacao-e-fechamento.md`
- `docs/plano/02-cadastros.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_17_000001_create_period_results_table.php`
- `database/migrations/2026_12_17_000002_create_classroom_period_closures_table.php`
- `database/migrations/2026_12_17_000003_create_subject_results_table.php`
- `database/migrations/2026_12_17_000004_create_enrollment_period_remarks_table.php`
- `app/Models/PeriodResult.php`
- `app/Models/ClassroomPeriodClosure.php`
- `app/Models/SubjectResult.php`
- `app/Models/EnrollmentPeriodRemark.php`
- `app/Models/Enrollment.php`
- `app/Models/Classroom.php`
- `app/Enums/PeriodResultSource.php`
- `app/Enums/EnrollmentOutcome.php`
- `app/Enums/FailureReason.php`
- `database/factories/PeriodResultFactory.php`
- `database/factories/ClassroomPeriodClosureFactory.php`
- `database/factories/SubjectResultFactory.php`
- `database/factories/EnrollmentPeriodRemarkFactory.php`
- `database/factories/Concerns/ResolvesAcademicPeriod.php`
- `database/factories/GradingSchemeConceptFactory.php`
- `database/factories/ClassroomFactory.php`
- `tests/Feature/Database/ResultConstraintsTest.php`
- `tests/Feature/Tenancy/AcademicModelsIsolationTest.php`
