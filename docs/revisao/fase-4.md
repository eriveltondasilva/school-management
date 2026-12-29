# Revisão — Fase 4: disciplinas e esquemas de avaliação

## Resumo

A etapa 4 (`subjects`, `grading_schemes` e `grading_scheme_concepts`) está aderente ao plano: migrations, enums, models, casts, FKs compostas, índice parcial do limiar, factories e `docs/database/schema.md` conferem com `02-cadastros.md` e `04-avaliacao-e-fechamento.md`. Não há bypass por `NULL` nos CHECKs obrigatórios de `scale`, `recovery_required` ou `concept_without_recovery`. O principal ponto de atenção é a ausência de testes automatizados específicos para os CHECKs, uniques e FK composta dessa etapa.

- **Crítico:** 0
- **Importante:** 0
- **Menor:** 1

## Cobertura

| Item do plano | Status | Evidência |
| --- | --- | --- |
| `subjects`: `team_id`, `name`, `is_active`, `counts_for_approval` (padrão `true`), `curriculum_part` (`base_nacional` \| `diversificada`) | OK | [2026_12_11_000001_create_subjects_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000001_create_subjects_table.php#L14-L28), [CurriculumPart.php](file:///D:/Code/laravel/school-management/app/Enums/CurriculumPart.php#L7-L11), [Subject.php](file:///D:/Code/laravel/school-management/app/Models/Subject.php#L22-L38) |
| `subjects`: unique `(team_id, name)` e `unique(['team_id', 'id'])` para FK composta | OK | [2026_12_11_000001_create_subjects_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000001_create_subjects_table.php#L23-L25) |
| `grading_schemes`: colunas, padrões (`arithmetic`, `simple_average`, `decimal_places = 1`, `minimum_attendance_percentage = 75`, `justified_absences_count_as_absence = true`, recuperações desligadas) | OK | [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L14-L36) |
| `grading_schemes`: `points_sum` fora do enum `AveragingMethod` | OK | [AveragingMethod.php](file:///D:/Code/laravel/school-management/app/Enums/AveragingMethod.php#L7-L11) |
| `grading_schemes`: enums `GradingSchemeType`, `AnnualMethod` e `RecoveryMethod` | OK | [GradingSchemeType.php](file:///D:/Code/laravel/school-management/app/Enums/GradingSchemeType.php#L7-L11), [AnnualMethod.php](file:///D:/Code/laravel/school-management/app/Enums/AnnualMethod.php#L7-L11), [RecoveryMethod.php](file:///D:/Code/laravel/school-management/app/Enums/RecoveryMethod.php#L7-L12) |
| `grading_schemes`: CHECKs de enums e faixas (`decimal_places` 0–2, `minimum_attendance_percentage` 0–100) | OK | [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L38-L45) (`*_recovery_method` é nullable; `NULL IN (...)` passa como esperado e strings inválidas falham) |
| `grading_schemes`: CHECK de escala (`numeric` exige os 3 não nulos, `scale_min < scale_max` e `passing_score` dentro da escala; `concept` exige os 3 nulos) | OK | [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L46-L48) (sem bypass por `NULL`) |
| `grading_schemes`: CHECK de recuperação exigindo método quando ligada no `numeric` e flags desligadas/métodos nulos no `concept` | OK | [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L49-L54) (ver `F4-01` para caso inverso no `numeric`) |
| `grading_schemes`: unique `(team_id, name)` e `unique(['team_id', 'id'])` | OK | [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L33-L35) |
| `grading_scheme_concepts`: FK composta `(team_id, grading_scheme_id)` com `restrictOnDelete`, sem FK circular | OK | [2026_12_11_000003_create_grading_scheme_concepts_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php#L23-L26) |
| `grading_scheme_concepts`: nome e posição únicos por escola e esquema | OK | [2026_12_11_000003_create_grading_scheme_concepts_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php#L28-L29) |
| `grading_scheme_concepts`: no máximo um limiar (`is_passing_threshold`) por esquema | OK | [2026_12_11_000003_create_grading_scheme_concepts_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php#L32) (`CREATE UNIQUE INDEX ... WHERE is_passing_threshold`) |
| Models: `BelongsToTeam`, `#[Fillable]` sem `team_id`, casts, relação `concepts()` ordenada por `position` e `gradingScheme()` | OK | [Subject.php](file:///D:/Code/laravel/school-management/app/Models/Subject.php#L22-L38), [GradingScheme.php](file:///D:/Code/laravel/school-management/app/Models/GradingScheme.php#L36-L85), [GradingSchemeConcept.php](file:///D:/Code/laravel/school-management/app/Models/GradingSchemeConcept.php#L22-L46) |
| Factories coerentes com CHECKs e FK composta | OK | [SubjectFactory.php](file:///D:/Code/laravel/school-management/database/factories/SubjectFactory.php#L20-L29), [GradingSchemeFactory.php](file:///D:/Code/laravel/school-management/database/factories/GradingSchemeFactory.php#L22-L51), [GradingSchemeConceptFactory.php](file:///D:/Code/laravel/school-management/database/factories/GradingSchemeConceptFactory.php#L20-L42) (`forScheme()` define `team_id` e `grading_scheme_id` juntos) |
| Convenções: `timestampsTz()`, `restrictOnDelete`, `down()` nas migrations e aderência a `docs/database/schema.md` | OK | As 3 migrations e [schema.md](file:///D:/Code/laravel/school-management/docs/database/schema.md#L128-L171), [schema.md](file:///D:/Code/laravel/school-management/docs/database/schema.md#L226-L241) (`schema.md` omite `WHERE` do índice parcial como esperado) |
| Actions de esquema de avaliação (criar, editar, duplicar), exigindo conceitos e exatamente um limiar no esquema de conceito, e travas de alteração | Pendente conhecido | Listado em [notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md#L16) |
| `averaging_method`, `annual_method` e `decimal_places` nulos no esquema `concept` | Pendente conhecido | Listado em [notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md#L16) |

## Achados

### F4-01 — Menor: método de recuperação pode ficar preenchido com a flag desligada em esquema numérico

- **Regra do plano:** [04-avaliacao-e-fechamento.md](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md#L9) ("Numérico com recuperação ligada exige o método") e linha 12 (no conceito, flags desligadas e métodos nulos).
- **Local:** [2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php#L49-L51).
- **O que acontece:** A constraint `grading_schemes_recovery_required_check` usa `(NOT period_recovery_enabled OR period_recovery_method IS NOT NULL)` (e o equivalente para `final_recovery_*`). Isso garante que flag ligada tenha método, mas permite gravar `period_recovery_enabled = false` com `period_recovery_method = 'average'` (ou `final_recovery_enabled = false` com `final_recovery_method` preenchido). Não há risco de cálculo errado se o código checar a flag primeiro, mas deixa um estado inconsistente possível no banco.
- **Correção sugerida:** Trocar cada ramo para `(period_recovery_enabled = (period_recovery_method IS NOT NULL))` e `(final_recovery_enabled = (final_recovery_method IS NOT NULL))` caso se deseje simetria estrita no banco; caso contrário, garantir a limpeza do método na Action ao desligar a flag.

## Testes faltando

Não há arquivo de teste dedicado para `subjects`, `grading_schemes` ou `grading_scheme_concepts`. Os modelos são cobertos apenas pela regra genérica de `BelongsToTeam` em [ArchitectureTest.php](file:///D:/Code/laravel/school-management/tests/Unit/ArchitectureTest.php#L21-L25). Cenários recomendados (quando as Actions da etapa forem implementadas ou em teste de schema):

- `subjects`: rejeitar `curriculum_part` inválido; rejeitar `(team_id, name)` duplicado e permitir mesmo nome em escolas distintas.
- `grading_schemes`:
  - rejeitar `(team_id, name)` duplicado e permitir mesmo nome em escolas distintas;
  - rejeitar `type`, `averaging_method`, `annual_method`, `period_recovery_method` e `final_recovery_method` inválidos;
  - rejeitar `decimal_places` fora de `0..2` e `minimum_attendance_percentage` fora de `0..100`;
  - esquema `numeric`: rejeitar `scale_min`, `scale_max` ou `passing_score` nulos, `scale_min >= scale_max`, `passing_score` fora de `[scale_min, scale_max]` e recuperação ligada sem método;
  - esquema `concept`: rejeitar qualquer valor de escala preenchido, qualquer flag de recuperação `true` ou qualquer método não nulo.
- `grading_scheme_concepts`:
  - rejeitar pela FK composta um conceito com `team_id` diferente do `grading_scheme_id`;
  - rejeitar `name` ou `position` duplicados no mesmo esquema;
  - permitir múltiplos conceitos com `is_passing_threshold = false` no mesmo esquema;
  - rejeitar dois conceitos com `is_passing_threshold = true` no mesmo esquema (índice parcial) e permitir um limiar em esquemas distintos.

## Dúvidas

- **Conceito vinculado a esquema `numeric` no banco:** nada no schema impede inserir uma linha em `grading_scheme_concepts` apontando para um `grading_schemes` com `type = 'numeric'`. O plano delega a validação de conceitos e limiar à Action (pendente conhecida) e não pede trigger no banco; vale apenas confirmar se a validação na Action basta.

## Pontos a confirmar

Não foram listados "Pontos a confirmar" específicos para a Fase 4 em `docs/revisao/prompt-revisao-etapas-1-5.md`.

## Arquivos lidos

- [docs/revisao/prompt-revisao-etapas-1-5.md](file:///D:/Code/laravel/school-management/docs/revisao/prompt-revisao-etapas-1-5.md)
- [docs/plano/README.md](file:///D:/Code/laravel/school-management/docs/plano/README.md)
- [docs/notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md)
- [docs/plano/02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md)
- [docs/plano/04-avaliacao-e-fechamento.md](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md)
- [docs/database/schema.md](file:///D:/Code/laravel/school-management/docs/database/schema.md) (linhas 1–250)
- [database/migrations/2026_12_11_000001_create_subjects_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000001_create_subjects_table.php)
- [database/migrations/2026_12_11_000002_create_grading_schemes_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000002_create_grading_schemes_table.php)
- [database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_11_000003_create_grading_scheme_concepts_table.php)
- [app/Enums/AnnualMethod.php](file:///D:/Code/laravel/school-management/app/Enums/AnnualMethod.php)
- [app/Enums/AveragingMethod.php](file:///D:/Code/laravel/school-management/app/Enums/AveragingMethod.php)
- [app/Enums/CurriculumPart.php](file:///D:/Code/laravel/school-management/app/Enums/CurriculumPart.php)
- [app/Enums/GradingSchemeType.php](file:///D:/Code/laravel/school-management/app/Enums/GradingSchemeType.php)
- [app/Enums/RecoveryMethod.php](file:///D:/Code/laravel/school-management/app/Enums/RecoveryMethod.php)
- [app/Models/Subject.php](file:///D:/Code/laravel/school-management/app/Models/Subject.php)
- [app/Models/GradingScheme.php](file:///D:/Code/laravel/school-management/app/Models/GradingScheme.php)
- [app/Models/GradingSchemeConcept.php](file:///D:/Code/laravel/school-management/app/Models/GradingSchemeConcept.php)
- [database/factories/SubjectFactory.php](file:///D:/Code/laravel/school-management/database/factories/SubjectFactory.php)
- [database/factories/GradingSchemeFactory.php](file:///D:/Code/laravel/school-management/database/factories/GradingSchemeFactory.php)
- [database/factories/GradingSchemeConceptFactory.php](file:///D:/Code/laravel/school-management/database/factories/GradingSchemeConceptFactory.php)
- [tests/Feature/Tenancy/BelongsToTeamTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Tenancy/BelongsToTeamTest.php)
- [tests/Unit/ArchitectureTest.php](file:///D:/Code/laravel/school-management/tests/Unit/ArchitectureTest.php)
