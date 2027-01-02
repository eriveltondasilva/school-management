# Cadastros: alunos, calendário, matriz, turmas e matrícula

As seções trazem o modelo e o que o banco garante; a última lista o que só a Action garante.

## Alunos e responsáveis

- `students`: soft delete. `registration_number` é o número de matrícula interno, unique `(team_id, registration_number)`. `cpf` é opcional; `cpf` e `cpf_hash` ficam nulos ou preenchidos juntos (CHECK). `birthplace_city`, `birthplace_state` e `nationality` são nullable (a emissão do histórico valida). `public_token` é unique global, porque a rota pública não tem escola.
- Colunas com cast `encrypted` (documentos, CPF, telefone) são `text` e perdem busca e unique. CPF duplicado: coluna `cpf_hash` (HMAC) com unique parcial por team.
- Busca por nome sem acento: índice GIN (`gin_trgm_ops`) sobre `immutable_unaccent(full_name)`, wrapper IMMUTABLE de `unaccent` (que é STABLE e não entra em índice). A consulta usa a mesma expressão, senão não usa o índice: `immutable_unaccent(full_name) ILIKE immutable_unaccent(?)`. Esse índice não leva `team_id` (exceção à regra de índices do 01).
- `guardians`: filiação do histórico e contato de emergência. No máximo 2 por aluno com `is_affiliation = true`: índice único parcial `(student_id, position) WHERE is_affiliation` e CHECK `NOT is_affiliation OR position IN (1, 2)`. `relationship` é texto livre (60). `phone` e `cpf` são criptografados. Sem hash de CPF (o mesmo responsável aparece em irmãos) e sem soft delete.

## Período letivo e calendário

- `academic_years`: unique `(team_id, year)`.
- `academic_periods`: sem tipo fixo (configurável por escola), `weight` padrão 1. Unique `(academic_year_id, position)` e exclusion constraint com `daterange` (`btree_gist`) contra sobreposição.
- CHECK `end_date >= start_date` em `academic_years` e `academic_periods`; `weight` é `decimal(5,2)` com CHECK `> 0`.
- `calendar_events`: única tela de edição do calendário (admin edita; professor só lê).
    - `type`: `holiday` | `recess` | `makeup_day` | `event` | `meeting`.
    - `effect`: `none` (só exibição, nunca toca o denominador), `non_instructional` (derruba o dia letivo) ou `instructional` (sábado letivo, reposição).
    - CHECKs: `end_date >= start_date`; `follows_weekday` só quando `effect = instructional`, e então `start_date = end_date`.
    - `classroom_id` nulo = escola toda; preenchido = só aquela turma, com precedência sobre o evento da escola.
    - FK composta `(team_id, academic_year_id, classroom_id)` para `classrooms`, em `calendar_events` e `school_days`: a turma é da mesma escola e do mesmo ano.
- `school_days` é **derivado** de `calendar_events` e materializado (denominador e pendência viram `COUNT` indexado, e o histórico não muda em silêncio). Ninguém escreve nele fora da Action `SyncSchoolDays`.
    - Nulo em `classroom_id` = escola toda; a exceção por turma (excursão, obra) é uma linha com `classroom_id`. O dia efetivo da turma é a linha dela; sem ela, a da escola.
    - Unique parcial `(team_id, academic_year_id, date)` quando `classroom_id` é nulo; `(classroom_id, date)` quando não é.
    - `follows_weekday` (sábado letivo, reposição de feriado) indica qual dia da semana a grade segue; obrigatório quando o dia da data não tem grade (turmas por aula).
- **`SyncSchoolDays`** (Action idempotente, em transação, com lock no ano letivo). Roda ao criar, editar ou apagar evento com `effect` diferente de `none` e ao mudar datas de período. `school_days` é gerado só a partir dos períodos e dos eventos; o merge atualiza as linhas existentes sem recriá-las:
    1. cada dia útil dentro dos períodos vira linha letiva;
    2. `non_instructional` marca os dias do intervalo como `is_instructional = false`, com `description` = `title`;
    3. `instructional` cria a linha (ex.: sábado) com `follows_weekday`;
    4. evento com `classroom_id` gera linhas só da turma.

    A Action recusa tudo se um dia com chamada deixaria de ser letivo ou sumiria para a turma (inclusive por uma nova linha só da turma). Com chamada por aula, recusa também a troca do dia da grade. Mudar só o título é aceito. Ao apagar um evento, ela recebe `removing:` e reescreve as linhas antes da exclusão (FK `calendar_event_id` com `restrictOnDelete`). Fim de semana sem efeito letivo não gera linha.
- **Calendário do professor** = `calendar_events` + `school_days`, filtrando eventos e exceções de turma pelas turmas dele. O vazio entre períodos sem evento aparece como recesso/férias só como fallback visual.
- **Teste obrigatório:** reconstruir `school_days` a partir dos eventos e comparar com o estado atual.
- Mínimos de 200 dias letivos e 800 horas: aviso na UI, não bloqueio.

## Séries e matriz curricular

- `grade_levels` global (seed do 4º ao 9º na própria migration). `position` segue o número do ano (4 a 9). `stage` (`early` = 4º e 5º | `final` = 6º ao 9º) define o padrão de `attendance_mode`.
- `subjects`: `curriculum_part` é `base_nacional` | `diversificada`; `counts_for_approval` padrão true. Com `false`, a disciplina recebe nota e sai no boletim, mas não bloqueia aprovação.
- `grade_level_subjects` é o modelo da série (`annual_hours` em horas-relógio inteiras, CHECK `> 0`).
- Ao criar a turma, o modelo é copiado para `classroom_subjects` (inclui `counts_for_approval` e `annual_hours`). Mudar o modelo da série não afeta turmas existentes (a UI avisa).
- A turma pode ganhar disciplina depois. Remover é bloqueado se houver qualquer registro que a use (avaliação, atribuição, grade, chamada, exceção, resultado de período ou anual).

## Professores e turmas

- `classrooms`: unique `(team_id, academic_year_id, name)`. `shift`: `morning` | `afternoon` | `evening` | `full_time`. Ano letivo e esquema de avaliação por FK composta.
- CHECKs: `closed_at` e `closed_by` preenchidos juntos ou nenhum; `attendance_mode <> 'daily' OR homeroom_teacher_id IS NOT NULL`.
- `homeroom_teacher_id` (nullable) é o regente.
- `teaching_assignments`: um professor por disciplina na turma, unique `(team_id, classroom_id, subject_id)`; FK composta para `classroom_subjects`.
- Acesso à turma: regente OU atribuição nela, ou substituto de uma aula (`lesson_exceptions`) na data dela.
- Professor da disciplina: atribuição; senão regente; senão "sem professor". Nos anos iniciais o regente atende tudo; nos finais a atribuição é obrigatória, e a falta dela gera pendência, sem bloquear.

## Matrícula

- `enrollments`: `status` `active` | `transferred` | `dropped` | `changed_classroom`. Não é apagada: encerra-se por status. `transferred` = saída da escola. `academic_year_id` é denormalizado e travado pela FK composta `(team_id, academic_year_id, classroom_id)`.
- Índice único parcial `(student_id, academic_year_id) WHERE status = 'active' AND deleted_at IS NULL`.
- CHECKs: `left_on >= enrolled_on`; `left_on` nulo se, e somente se, o status for `active`; `outcome`, `calculated_outcome` e `failure_reason` nulos quando o status não for `active`; `outcome_override_*` (reason, by e at) os três juntos ou nenhum; `final_attendance_percentage` entre 0 e 100; `imported_attendance_present/total` os dois juntos, com `present <= total`.
- Nota só em avaliações dentro do período de matrícula; frequência calculada nesse intervalo; quem saiu não aparece em novas chamadas e lançamentos.
- **Troca de turma:** só entre turmas da mesma série, mesmo esquema, mesmo `attendance_mode` e matrizes compatíveis (mesmas disciplinas e mesmo `counts_for_approval`). Encerra a matrícula antiga com `left_on` = véspera do `enrolled_on` da nova (cada dia pertence a uma só matrícula). Copia `period_results` fechados com `source = carried_over`, preservando a procedência em `original_source`. Frequência soma por aluno. Avaliações parciais de período aberto não migram (a tela avisa).
    - No próprio dia do `enrolled_on`, sem lançamentos, a turma é corrigida na própria matrícula. Havendo lançamento, a troca só vale a partir do dia seguinte.
- **Escola anterior:** `period_results` com `source = imported` (já fechadas; admin informa a nota equivalente por período/disciplina), `imported_by` e `enrollments.origin_school_name`. Frequência anterior na unidade da turma atual (dias ou aulas), em `imported_attendance_present/total`.

## Chave do aluno nas tabelas por turma

- `enrollment_id` (não `student_id`) em attendances, assessment_results, period_results, subject_results e enrollment_period_remarks. A frequência do ano soma as matrículas do aluno.
- Tabelas de lançamento têm `team_id` e `recorded_by` (ou `created_by`/`written_by`), porque `teaching_assignments` não guarda histórico de professor.

## Actions: o que o banco não garante

**Calendário** (ano letivo, período, evento)
- Salvar ou apagar evento ou período e chamar `SyncSchoolDays` na **mesma transação**; senão a recusa deixa o evento gravado sem os dias correspondentes.
- Datas do evento dentro do ano letivo.
- Na mesma data e escopo, não pode haver `instructional` junto com `non_instructional`.
- `weight` do período congela com avaliação ou fechamento. As datas só mudam se nenhuma chamada ou avaliação ficar fora do novo intervalo e o período não tiver fechamento.

**Aluno e matrícula** (matricular, trocar de turma, encerrar, importar)
- Calcular `cpf_hash`.
- Aluno com matrícula não pode ser apagado, nem com soft delete (a FK só barra o delete físico). Histórico de guarda permanente.
- Regras de troca de turma (seção "Matrícula").
- `origin_school_name` obrigatório quando houver resultado `imported`.

**Turma**
- Copiar a matriz; `attendance_mode` padrão por `AttendanceMode::defaultFor`.
- Regente e atribuição: teacher ou admin do team (Rule). `closed_by` também pertence ao team.
- `grading_scheme_id` não muda com notas lançadas; `attendance_mode` não muda depois da primeira chamada.
