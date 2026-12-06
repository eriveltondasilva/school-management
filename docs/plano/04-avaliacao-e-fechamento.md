# Avaliação, recuperação e fechamento

> Parte do plano do sistema de gestão escolar. Índice, decisões fechadas e regras de manutenção: `README.md`.

## Esquema de avaliação

- `grading_schemes`: catálogo por team. Campos: type (numeric | concept), `scale_min`, `scale_max`, `passing_score`, averaging\_method (arithmetic | weighted), annual\_method (simple\_average | weighted\_average), decimal\_places (0 a 2, padrão 1), minimum\_attendance\_percentage (padrão 75), justified\_absences\_count\_as\_absence, period\_recovery\_enabled, final\_recovery\_enabled, period\_recovery\_method e final\_recovery\_method (replace\_if\_higher | average | replace; enum `RecoveryMethod`).
- `points_sum` fica fora do enum até existir escola que precise.
- `grading_scheme_concepts` (scheme, name, position, `is_passing_threshold`). A aprovação compara a posição do conceito com a do limiar. Sem FK circular.
- CHECKs: numérico exige escala e `passing_score`; conceito exige conceitos.
- Cada turma aponta para um esquema. Mudar o sistema de notas = esquema novo para turmas novas.
- Campos de tipo, escala e conceitos travam na primeira avaliação lançada em qualquer turma que usa o esquema; o restante, no primeiro fechamento. Para mudar: duplicar e ajustar.
- Conceito: o professor escolhe o conceito do período (rascunho em `period_results`, `closed_at` nulo) e do ano. `annual_method` e métodos de recuperação só valem para numérico.

## Avaliações e notas

- `assessments` (team, classroom, subject, academic\_period, date, weight > 0, type regular | period\_recovery | final\_recovery, created\_by). A `date` deve estar dentro do período. Só `regular` entra na média.
- `assessment_results` (team, assessment, enrollment, score OU concept, `excused`, recorded\_by). Unique `(assessment_id, enrollment_id)`. CHECK impede `score` e `concept_id` juntos. Índice em `enrollment_id`.
- `excused` (dispensado, segunda chamada, matrícula tardia) sai da média e da pendência. Substitui o "lança 0" nesses casos.
- Pendência de nota = aluno matriculado na data da avaliação, sem linha ou com `score` nulo, e não `excused`. Linhas não são pré-criadas. O período não fecha com pendência.
- Valores em `decimal(5,2)`, entrada limitada a 2 casas e validada contra a escala do esquema.
- Cálculo exato com `brick/math` (nunca `float`). Arredonda só nos resultados (período e ano), meio para cima (6,95 vira 7,0 com 1 casa). A comparação com a mínima usa o valor arredondado.
- Um único calculador puro (`PeriodAverageCalculator`) serve à prévia, à elegibilidade da recuperação e ao fechamento.

## Recuperação

- Período e final são independentes (pode ter as duas, uma ou nenhuma).
- Unique parcial: uma recuperação de período por `(classroom, subject, period)` e uma final por `(classroom, subject)`. CHECK `(type = 'final_recovery') = (academic_period_id IS NULL)`. Não pode ser criada com a flag desligada.
- Só para quem está abaixo da mínima (validado na Action de lançamento). Pendência de recuperação só vale para alunos elegíveis.
- Se uma nota corrigida deixar o aluno inelegível, a recuperação já lançada é ignorada com aviso, não apagada.
- Cascata: recuperação do período sobre a média do período; média anual usa os períodos já recuperados; recuperação final, por disciplina, sobre a média anual de quem ainda está abaixo da mínima.

## Fechamento e resultado

- Fechamento por turma: `classroom_period_closures` (classroom, academic\_period, closed\_at, closed\_by), unique `(classroom_id, academic_period_id)`. `classrooms.closed_at` e `closed_by` para o ano. Só o admin fecha e reabre.
- Fechar o período roda síncrono, em transação com `lockForUpdate` na turma. As Actions de lançamento checam o fechamento na mesma transação. Antes de confirmar, a tela mostra uma prévia (ex.: "12 aprovados, 3 reprovados, 2 pendentes").
- Bloqueiam o período: nota pendente, chamada pendente (dia letivo ou aula prevista sem chamada) e recuperação pendente de elegível.
- Fechar o período grava `period_results` (média, recuperação, nota final ou conceito) com `source = calculated`.
- O ano só fecha com todos os períodos fechados. Fechar o ano grava `subject_results` (enrollment, subject, annual\_average, final\_recovery\_score, final\_score ou concept\_id) e congela `final_attendance_percentage`, `outcome` e `failure_reason`.
- Só a matrícula `active` entra no fechamento (a última, em caso de troca de turma, consolidando os `carried_over`). dropped, transferred e changed\_classroom ficam com `outcome` nulo.
- **`pending`:** depois do fechamento, é o aluno com algum período sem resultado (calculado, importado, copiado ou dispensado). Não trava a turma, mas o aluno não gera histórico até o admin resolver (importar, dispensar ou recalcular só ele).
- **`exempt`:** `period_results.source = exempt`, para matrícula tardia. Sai da média anual, que usa só os períodos com resultado, mantendo os pesos relativos.
- Aprovado = frequência ≥ mínimo (comparação bruta) E todas as disciplinas que contam para aprovação ≥ mínima. Sem dependência/progressão parcial. `failure_reason` (attendance | grades | both) para o boletim e o histórico.
- Sobrescrita pelo admin: motivo obrigatório (`outcome_override_reason`, `_by`, `_at`, os três juntos ou nenhum). O `calculated_outcome` é preservado; `outcome` é o efetivo. Não há conselho de classe.
- **Reabrir período** (admin, com o ano aberto): descarta os `calculated`, mantém `imported`, `carried_over` e `exempt`, e recalcula ao fechar de novo. Enquanto reaberto, o período some do boletim e da rota pública. Auditado.
- **Reabrir ano:** descarta `subject_results`, `outcome` e a sobrescrita (pede confirmação; snapshot do que foi descartado em `audit_logs`).
- Constraints: unique `(enrollment_id, subject_id, academic_period_id)` em `period_results`; unique `(enrollment_id, subject_id)` em `subject_results`; CHECK de `score` XOR `concept_id`; `origin_school_name` obrigatório quando houver `imported`.
- Painel de pendências por professor e disciplina (notas e chamadas), incluindo disciplinas "sem professor".

## Parecer descritivo

- `enrollment_period_remarks` (enrollment, período, text, written\_by). Unique `(enrollment_id, academic_period_id)`: um parecer geral por aluno e período, escrito pelo regente.
- Opcional, não bloqueia fechamento, não aparece na rota pública. Editável até o fechamento do período; sai no boletim das turmas de anos iniciais (early) **\[decidido\]**.
