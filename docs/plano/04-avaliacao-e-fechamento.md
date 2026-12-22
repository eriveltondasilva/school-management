# Avaliação, recuperação e fechamento

## Esquema de avaliação

- `grading_schemes`: catálogo por team. Campos: name (unique por team), type (numeric | concept), `scale_min`, `scale_max`, `passing_score`, averaging_method (arithmetic | weighted), annual_method (simple_average | weighted_average), decimal_places (0 a 2, padrão 1), minimum_attendance_percentage (padrão 75), justified_absences_count_as_absence (padrão true), period_recovery_enabled, final_recovery_enabled, period_recovery_method e final_recovery_method (replace_if_higher | average | replace; enum `RecoveryMethod`).
- Padrões do esquema numérico: `averaging_method` arithmetic, `annual_method` simple_average, `decimal_places` 1, recuperações desligadas. No conceito, `averaging_method`, `annual_method` e `decimal_places` ficam nulos. `minimum_attendance_percentage` é inteiro de 0 a 100.
- `points_sum` fica fora do enum até existir escola que precise.
- `grading_scheme_concepts` (team, scheme, name, position, `is_passing_threshold`), com FK composta `(team_id, grading_scheme_id)`; nome e posição únicos por esquema; no máximo um limiar (índice único parcial). A aprovação compara a posição do conceito com a do limiar. Sem FK circular.
- CHECKs: numérico exige escala (`scale_min < scale_max`) e `passing_score` dentro dela; conceito exige os três nulos. Numérico com recuperação ligada exige o método. A Action exige que esquema de conceito tenha conceitos e exatamente um limiar, conceito exige também `averaging_method`, `annual_method` e `decimal_places` nulos, e numérico exige os três preenchidos.
- Cada turma aponta para um esquema. Mudar o sistema de notas = esquema novo para turmas novas.
- Tipo, escala e conceitos travam na primeira avaliação lançada em qualquer turma que usa o esquema; o restante, no primeiro fechamento. Para mudar: duplicar e ajustar.
- Conceito: o professor escolhe o conceito do período (rascunho em `period_results`) e do ano (rascunho em `subject_results`), ambos com `closed_at` nulo, que o fechamento trava. `recorded_by` guarda quem escolheu. `annual_method` e recuperação só valem para numérico. No conceito, as flags de recuperação ficam desligadas e os métodos, nulos.
- `decimal_places` é só a escala de arredondamento das notas numéricas. A frequência não o usa (comparação bruta, exibição truncada).

## Avaliações e notas

- `assessments` (team, classroom, subject, academic_period nullable, date, weight > 0, type regular | period_recovery | final_recovery, created_by). `academic_period_id` é nulo só na recuperação final. A `date` deve estar dentro do período (na recuperação final, dentro do ano letivo), e o período deve ser do ano da turma (Action). Só `regular` entra na média.
- `assessment_results` (team, classroom, assessment, enrollment, score OU concept, `excused`, recorded_by). FKs compostas com `classroom_id` para `assessments` e `enrollments` (mesma turma). Unique `(assessment_id, enrollment_id)`. CHECK impede `score` e `concept_id` juntos. Índice `(team_id, enrollment_id)`.
- `excused` (dispensado, segunda chamada, matrícula tardia) sai da média e da pendência; substitui o "lança 0".
- Pendência de nota = aluno matriculado na data da avaliação, sem linha ou com `score` nulo, e não `excused`. Linhas não são pré-criadas.
- Valores em `decimal(5,2)`, entrada limitada a 2 casas e validada contra a escala do esquema.
- Cálculo exato com `brick/math` (nunca `float`). Arredonda só nos resultados (período e ano), meio para cima (6,95 vira 7,0 com 1 casa). A comparação com a mínima usa o valor arredondado.
- Um único calculador puro (`PeriodAverageCalculator`) serve à prévia, à elegibilidade da recuperação e ao fechamento.
- **Prévia:** na tela de lançamento, o professor vê por aluno a média parcial, a elegibilidade para recuperação e a nota com recuperação. Nada disso é gravado. Em esquema de conceito não há cálculo: o professor escolhe o conceito.
- A média anual usa as notas de período já arredondadas (as mesmas do boletim).

## Recuperação

- Período e final são independentes (pode ter as duas, uma ou nenhuma).
- Unique parcial: uma de período por `(classroom, subject, period)` e uma final por `(classroom, subject)`. CHECK `(type = 'final_recovery') = (academic_period_id IS NULL)`. Não pode ser criada com a flag desligada.
- Só para quem está abaixo da mínima (validado na Action de lançamento). Pendência de recuperação só vale para elegíveis.
- Se uma nota corrigida deixar o aluno inelegível, a recuperação já lançada nunca é apagada. Com `replace_if_higher`, continua valendo se for maior que a média corrigida. Com `average` ou `replace`, é ignorada com aviso. Vale para a recuperação de período e a final.
- Cascata: recuperação do período sobre a média do período; média anual usa os períodos já recuperados; recuperação final, por disciplina, sobre a média anual de quem ainda está abaixo da mínima.
- Esquema de conceito não tem avaliação de recuperação no sistema: a escola a faz conforme o regimento, e o professor revê o conceito do período ou do ano antes do fechamento. O conceito anterior não é guardado.
- Período com resultado `imported` não tem recuperação de período. A recuperação final continua valendo.

## Fechamento e resultado

- Fechamento por turma: `classroom_period_closures` (classroom, academic_period, closed_at, closed_by), unique `(classroom_id, academic_period_id)`. `classrooms.closed_at` e `closed_by` para o ano. Só o admin fecha e reabre.
- Fechar o período roda síncrono, em transação com `lockForUpdate` na turma. As Actions de lançamento checam o fechamento na mesma transação. Antes de confirmar, a tela mostra uma prévia (ex.: "12 aprovados, 3 reprovados, 2 pendentes").
- **Bloqueiam o período:** nota pendente, chamada pendente (ver 03) e recuperação pendente de elegível.
- Fechar o período grava `period_results` (média, recuperação, nota final ou conceito) com `source = calculated`.
- Colunas: `period_results` usa `average`, `recovery_score`, `score` ou `concept_id`; `subject_results` usa `annual_average`, `final_recovery_score`, `final_score` ou `concept_id`. Só rascunho de conceito tem `closed_at` nulo. Em `carried_over`, as regras de preenchimento seguem o `original_source`.
- O ano só fecha com todos os períodos fechados. Fechar o ano grava `subject_results` (enrollment, subject, annual_average, final_recovery_score, final_score ou concept_id) e congela `final_attendance_percentage`, `outcome` e `failure_reason`.
- Só a matrícula `active` entra no fechamento (a última, em caso de troca de turma, consolidando os `carried_over`). dropped, transferred e changed_classroom ficam com `outcome` nulo.
- **`pending`:** após o fechamento, aluno com algum período sem resultado (calculado, importado, copiado ou dispensado). Não trava a turma, mas o aluno não gera histórico até o admin resolver (importar, dispensar ou recalcular só ele).
- **`exempt`:** `period_results.source = exempt`, para matrícula tardia. Sai da média anual, que usa só os períodos com resultado, mantendo os pesos relativos.
- Aprovado = frequência ≥ mínimo (comparação bruta, ver 03) E todas as disciplinas que contam para aprovação ≥ mínima. Sem dependência/progressão parcial. `failure_reason` (attendance | grades | both) para boletim e histórico.
- Valores: `outcome` e `calculated_outcome` ∈ `approved | failed | pending` (enum `EnrollmentOutcome`); `failure_reason` ∈ `attendance | grades | both` (enum `FailureReason`).
- **Sobrescrita pelo admin:** motivo obrigatório (`outcome_override_reason`, `_by`, `_at`, os três juntos ou nenhum). `calculated_outcome` é preservado; `outcome` é o efetivo. Não há conselho de classe.
- **Reabrir período** (admin, ano aberto): descarta os `calculated`, mantém `imported`, `carried_over` e `exempt`, recalcula ao fechar de novo. Conceito volta a rascunho, mantendo o valor. Ao fechar de novo, as cópias `carried_over` são atualizadas na mesma transação (a cópia nunca é editada direto). Enquanto reaberto, o período some do boletim e da rota pública.
- **Reabrir ano:** descarta `subject_results`, `outcome` e a sobrescrita (pede confirmação; snapshot do descartado em `audit_logs`).
- Constraints: unique `(enrollment_id, subject_id, academic_period_id)` em `period_results`; unique `(enrollment_id, subject_id)` em `subject_results`; CHECK de `score` XOR `concept_id`; `origin_school_name` obrigatório quando houver `imported`.
- Painel de pendências por professor e disciplina (notas e chamadas), incluindo disciplinas "sem professor".
- **Período fechado:** avaliações e notas do período não podem ser criadas, editadas nem apagadas, por professor ou admin. Para corrigir, o admin reabre o período.

## Parecer descritivo

- `enrollment_period_remarks` (enrollment, período, text, written_by). Unique `(enrollment_id, academic_period_id)`: um parecer geral por aluno e período, escrito pelo regente.
- Opcional, não bloqueia fechamento, não aparece na rota pública. Editável até o fechamento do período; sai no boletim das turmas de anos iniciais (early).
