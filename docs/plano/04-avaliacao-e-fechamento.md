# Avaliação, recuperação e fechamento

As seções trazem o modelo e o que o banco garante; a última lista o que só a Action garante.

## Esquema de avaliação

- `grading_schemes`: catálogo por team. Cada turma aponta para um esquema; mudar o sistema de notas = esquema novo para turmas novas.
- Para os dois tipos: `minimum_attendance_percentage` (inteiro de 0 a 100, padrão 75) e `justified_absences_count_as_absence` (padrão true).

| Campo | `numeric` | `concept` |
|---|---|---|
| `scale_min`, `scale_max`, `passing_score` | obrigatórios, `scale_min < scale_max`, mínima dentro da escala | nulos |
| `averaging_method` | `arithmetic` (padrão) ou `weighted` | nulo |
| `annual_method` | `simple_average` (padrão) ou `weighted_average` | nulo |
| `decimal_places` | 0 a 2, padrão 1 | nulo |
| Recuperação (`period_*` e `final_*`) | desligada por padrão; ligada exige o método | desligada, método nulo |
| `grading_scheme_concepts` | não tem | exatamente um limiar |

- As regras da tabela são CHECKs, exceto as de conceitos.
- `weighted` usa `assessments.weight` (`arithmetic` o ignora); `weighted_average` usa `academic_periods.weight`.
- `decimal_places` é só a escala de arredondamento das notas. A frequência não o usa.
- `grading_scheme_concepts`: nome e posição únicos por esquema; no máximo um limiar (`is_passing_threshold`, índice único parcial). **`position` maior = melhor**: aprova quem tem posição maior ou igual à do limiar. Sem FK circular.
- Conceito: o professor escolhe o do período (rascunho em `period_results`) e o do ano (rascunho em `subject_results`), ambos com `closed_at` nulo, que o fechamento trava. `recorded_by` guarda quem escolheu.

## Avaliações e notas

- `assessments`: `type` `regular` | `period_recovery` | `final_recovery`; `weight > 0`. CHECK `(type = 'final_recovery') = (academic_period_id IS NULL)`. Só `regular` entra na média.
- `assessment_results`: `score` ou `concept_id`, nunca os dois (CHECK). Unique `(assessment_id, enrollment_id)`. FKs compostas com `classroom_id` para `assessments` e `enrollments` (mesma turma).
- `excused` (dispensado, segunda chamada, matrícula tardia) sai da média e da pendência; substitui o "lança 0".
- **Pendência de nota** = aluno matriculado na data da avaliação, sem linha ou com `score` **e** `concept_id` nulos, e não `excused`. Linhas não são pré-criadas.
- Valores em `decimal(5,2)`.
- Cálculo exato com `brick/math` (nunca `float`). Arredonda só nos resultados (período e ano), meio para cima (6,95 vira 7,0 com 1 casa). A comparação com a mínima usa o valor arredondado.
- Um único calculador puro (`PeriodAverageCalculator`) serve à prévia, à elegibilidade da recuperação e ao fechamento.
- **Prévia:** na tela de lançamento, o professor vê por aluno a média parcial, a elegibilidade para recuperação e a nota com recuperação. Nada disso é gravado. Em esquema de conceito não há cálculo.
- A média anual usa as notas de período já arredondadas (as mesmas do boletim).

## Recuperação

- Período e final são independentes (pode ter as duas, uma ou nenhuma).
- Unique parcial: uma de período por `(classroom, subject, period)` e uma final por `(classroom, subject)`.
- Métodos (`RecoveryMethod`), sempre sobre a **média já arredondada**:
    - `replace_if_higher`: a maior entre média e recuperação.
    - `average`: (média + recuperação) ÷ 2. Ex.: média 5,25 vira 5,3; com 6,6 o resultado é 6,0 (e não 5,9).
    - `replace`: a recuperação.
- Só para quem está abaixo da mínima. Pendência de recuperação só vale para elegíveis.
- Se uma nota corrigida deixar o aluno inelegível, a recuperação já lançada nunca é apagada. Com `replace_if_higher`, continua valendo se for maior que a média corrigida. Com `average` ou `replace`, é ignorada com aviso. Vale para a recuperação de período e a final.
- Cascata: recuperação do período sobre a média do período; média anual usa os períodos já recuperados; recuperação final, por disciplina, sobre a média anual de quem ainda está abaixo da mínima.
- Esquema de conceito não tem avaliação de recuperação no sistema: a escola a faz conforme o regimento, e o professor revê o conceito do período ou do ano antes do fechamento. O conceito anterior não é guardado.
- Período com resultado `imported` não tem recuperação de período. A recuperação final continua valendo.

## Fechamento e resultado

- Fechamento por turma: `classroom_period_closures`, unique `(classroom_id, academic_period_id)`. `classrooms.closed_at` e `closed_by` para o ano. Só o admin fecha e reabre.
- Fechar o período roda síncrono, em transação com `lockForUpdate` na turma. Antes de confirmar, a tela mostra uma prévia (ex.: "12 aprovados, 3 reprovados, 2 pendentes").
- **Bloqueiam o período:** nota pendente, chamada pendente (ver 03), recuperação pendente de elegível e conceito do período não escolhido (exceto resultado `imported` ou `exempt`).
- Fechar o período grava `period_results` com `source = calculated`: `average`, `recovery_score` e `score`, ou `concept_id`.
- CHECK em `period_results`: exatamente um entre `score` e `concept_id`; em `exempt`, todos os valores nulos. Só rascunho de conceito tem `closed_at` nulo. Em `carried_over`, as regras de preenchimento seguem o `original_source`.
- O ano só fecha com todos os períodos fechados e, em esquema de conceito, com o conceito anual escolhido. Fechar o ano grava `subject_results` (`annual_average`, `final_recovery_score` e `final_score`, ou `concept_id`) e congela `final_attendance_percentage`, `outcome`, `calculated_outcome` e `failure_reason`.
- Só a matrícula `active` entra no fechamento (a última, em caso de troca de turma, consolidando os `carried_over`). As demais ficam com `outcome` nulo.
- **`pending`:** após o fechamento, aluno com algum período sem resultado (calculado, importado, copiado ou dispensado). Inclui, em esquema numérico, disciplina sem nenhuma nota válida no período (tudo `excused`), que não gera linha. Não trava a turma, mas o aluno não gera histórico até o admin resolver (importar, dispensar ou recalcular só ele).
- **`exempt`:** `period_results.source = exempt`, para matrícula tardia. Sai da média anual, que usa só os períodos com resultado, mantendo os pesos relativos.
- **Aprovado** = frequência ≥ mínimo (ver 03) E todas as disciplinas que contam para aprovação ≥ mínima (ou conceito ≥ limiar). Sem dependência/progressão parcial.
- Valores: `outcome` e `calculated_outcome` ∈ `approved | failed | pending` (`EnrollmentOutcome`); `failure_reason` ∈ `attendance | grades | both` (`FailureReason`), para boletim e histórico.
- **Sobrescrita pelo admin:** motivo obrigatório. `calculated_outcome` é preservado; `outcome` é o efetivo. Não há conselho de classe.
- **Reabrir período** (admin, ano aberto): descarta os `calculated` numéricos; os de conceito voltam a rascunho, mantendo o valor; `imported`, `carried_over` e `exempt` ficam. Recalcula ao fechar de novo, atualizando na mesma transação as cópias `carried_over` (a cópia nunca é editada direto). Enquanto reaberto, o período some do boletim e da rota pública.
- **Reabrir ano:** descarta `subject_results`, `outcome` e a sobrescrita (pede confirmação; snapshot do descartado em `audit_logs`).
- **Período fechado:** avaliações e notas do período não podem ser criadas, editadas nem apagadas, por professor ou admin. Para corrigir, o admin reabre o período.
- **Painel de pendências** por professor e disciplina (notas e chamadas), incluindo disciplinas "sem professor".

## Parecer descritivo

- `enrollment_period_remarks`: um parecer geral por aluno e período (unique), escrito pelo regente.
- Opcional, não bloqueia fechamento, não aparece na rota pública. Editável até o fechamento do período; sai no boletim das turmas de anos iniciais (early).

## Actions: o que o banco não garante

**Esquema** (criar, editar, duplicar)
- Conceito exige conceitos e exatamente um limiar; conceito não se liga a esquema numérico.
- Em esquema de conceito, gravar `averaging_method`, `annual_method` e `decimal_places` nulos (o CHECK recusa o resto). Ao desligar a recuperação, limpar o método.
- Tipo, escala e conceitos travam na primeira avaliação lançada em qualquer turma que usa o esquema; o restante, no primeiro fechamento. Para mudar: duplicar e ajustar.

**Avaliação e nota**
- `date` dentro do período (na recuperação final, dentro do ano letivo).
- Período do ano da turma, disciplina da matriz da turma e conceito do esquema da turma (o banco só garante a escola).
- Recuperação só com a flag ligada e só para quem está abaixo da mínima.
- Nota com até 2 casas, dentro da escala do esquema.
- Checar o fechamento na mesma transação da gravação, depois de um `sharedLock()` na turma; sem o lock, um lançamento pode passar durante o fechamento.

**Fechamento e resultado**
- Período do ano da turma, disciplina da matriz da turma e conceito do esquema da turma.
- `subject_results` só para matrícula `active`.
- `origin_school_name` obrigatório quando houver `imported`.
