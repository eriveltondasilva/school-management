# Cadastros: alunos, calendário, matriz, turmas e matrícula

## Alunos e responsáveis

- `students`: full_name, birth_date, birthplace_city, birthplace_state, nationality, birth_certificate_number, cpf (opcional), registration_number (matrícula interna), public_token (unique, indexado). Soft deletes. Unique `(team_id, registration_number)`. `birthplace_city`, `birthplace_state` (char 2) e `nationality` são nullable (a emissão do histórico valida). `cpf` e `cpf_hash` ficam nulos ou preenchidos juntos (CHECK).
- Colunas com cast `encrypted` (documentos, CPF, telefone) são `text` e perdem busca e unique. CPF duplicado: coluna `cpf_hash` (HMAC) com unique parcial por team.
- Busca por nome sem acento: índice GIN (`gin_trgm_ops`) sobre `immutable_unaccent(full_name)`, wrapper IMMUTABLE de `unaccent` (que é STABLE e não entra em índice). A consulta usa a mesma expressão: `immutable_unaccent(full_name) ILIKE immutable_unaccent(?)`. Esse índice não leva `team_id` (exceção à regra de índices do 01).
- Aluno com matrícula não pode ser apagado (histórico de guarda permanente).
- `guardians` (student, name, relationship, phone, cpf opcional, position, is_affiliation). No máximo 2 por aluno com `is_affiliation = true`: índice único parcial `(student_id, position) WHERE is_affiliation` e CHECK `NOT is_affiliation OR position IN (1, 2)`. A filiação do histórico vem deles. Serve também como contato de emergência. `relationship` é texto livre (60). `phone` e `cpf` são criptografados (`text`). Sem hash de CPF (o mesmo responsável aparece em irmãos) e sem soft delete.

## Período letivo e calendário

- `academic_years` (team, year, start_date, end_date), unique `(team_id, year)`.
- `academic_periods` (nome, início, fim, position, weight padrão 1). Sem tipo fixo (configurável por escola). Unique `(academic_year_id, position)` e exclusion constraint com `daterange` (`btree_gist`) contra sobreposição.
- O `weight` congela com avaliação ou fechamento. As datas só mudam se nenhuma chamada ou avaliação ficar fora do novo intervalo e o período não tiver fechamento.
- CHECK `end_date >= start_date` em `academic_years` e `academic_periods`; `weight` é `decimal(5,2)` com CHECK `> 0`.
- `calendar_events` (team, academic_year, `classroom_id` nullable, title, `type`, start_date, end_date, `effect`, follows_weekday nullable, created_by): única tela de edição do calendário (admin edita; professor só lê).
    - `type`: `holiday` | `recess` | `makeup_day` | `event` | `meeting`.
    - `effect`: `none` (só exibição, nunca toca o denominador), `non_instructional` (derruba o dia letivo) ou `instructional` (sábado letivo, reposição).
    - CHECKs: `end_date >= start_date`; `follows_weekday` só quando `effect = instructional`, e então `start_date = end_date`. Datas dentro do ano letivo (Action). Índice `(team_id, academic_year_id, start_date)`.
    - `classroom_id` nulo = escola toda; preenchido = só aquela turma, com precedência sobre o evento da escola.
    - FK composta `(team_id, academic_year_id, classroom_id)` para `classrooms`, em `calendar_events` e `school_days`: a turma é da mesma escola e do mesmo ano.
    - Na mesma data e escopo, não pode haver `instructional` junto com `non_instructional` (Action).
- `school_days` é **derivado** de `calendar_events` e materializado (denominador e pendência viram `COUNT` indexado, e o histórico não muda em silêncio). Ninguém escreve nele fora da Action `SyncSchoolDays`. Colunas: team, academic_year, `classroom_id` nullable, `calendar_event_id` nullable (origem), date, `is_instructional`, description, follows_weekday.
    - Nulo em `classroom_id` = escola toda; a exceção por turma (excursão, obra) é uma linha com `classroom_id`.
    - Unique parcial `(team_id, academic_year_id, date)` quando `classroom_id` é nulo; `(classroom_id, date)` quando não é.
    - `follows_weekday` (sábado letivo, reposição de feriado) indica qual dia da semana a grade segue; obrigatório quando o dia da data não tem grade (turmas por aula).
- **`SyncSchoolDays`** (Action idempotente, em transação). Roda ao criar, editar ou apagar evento com `effect` diferente de `none` e ao mudar datas de período. `school_days` é gerado só a partir dos períodos e dos eventos; o merge atualiza as linhas existentes sem recriá-las:
    1. cada dia útil dentro dos períodos vira linha letiva;
    2. `non_instructional` marca os dias do intervalo como `is_instructional = false`, com `description` = `title`;
    3. `instructional` cria a linha (ex.: sábado) com `follows_weekday`;
    4. evento com `classroom_id` gera linhas só da turma.

    Se a sincronização tornasse não letivo, ou removesse, um dia que já tem chamada, ou mudasse o `follows_weekday` de um dia com chamada por aula, a Action recusa tudo. Ela reescreve as linhas de `school_days` antes de apagar o evento (FK `calendar_event_id` com `restrictOnDelete`). Fim de semana sem efeito letivo não gera linha.
- **Calendário do professor** = `calendar_events` + `school_days`, filtrando eventos e exceções de turma pelas turmas dele. O vazio entre períodos sem evento aparece como recesso/férias só como fallback visual.
- **Teste obrigatório:** reconstruir `school_days` a partir dos eventos e comparar com o estado atual.
- Mínimos de 200 dias letivos e 800 horas: aviso na UI, não bloqueio.

## Séries e matriz curricular

- `grade_levels` global (seed 4º ao 9º): name, position, stage (`early` = 4º e 5º | `final` = 6º ao 9º). `stage` define o padrão de `attendance_mode`. A `position` segue o número do ano (4 a 9). O seed está na própria migration.
- `subjects` (team, name, `is_active`, `counts_for_approval` padrão true, `curriculum_part`: base_nacional | diversificada). Unique `(team_id, name)`. `counts_for_approval = false` recebe nota e sai no boletim, mas não bloqueia aprovação.
- `grade_level_subjects` (team, grade_level, subject, `annual_hours` em horas-relógio inteiras, CHECK `> 0`) é o modelo da série.
- Ao criar a turma, o modelo é copiado para `classroom_subjects` (inclui `counts_for_approval` e `annual_hours`). Mudar o modelo da série não afeta turmas existentes (a UI avisa).
- A turma pode ganhar disciplina depois. Remover é bloqueado se houver avaliação ou atribuição.

## Professores e turmas

- `classrooms` (team, academic_year, grade_level, name, shift, grading_scheme_id, attendance_mode, homeroom_teacher_id, closed_at, closed_by). Unique `(team_id, academic_year_id, name)`.
- `shift`: `morning` | `afternoon` | `evening` | `full_time`.
- CHECK: `closed_at` e `closed_by` preenchidos juntos ou nenhum.
- Ano letivo e esquema de avaliação referenciados por FK composta com `team_id`.
- `homeroom_teacher_id` (nullable) é o regente. CHECK: `attendance_mode <> 'daily' OR homeroom_teacher_id IS NOT NULL`.
- `teaching_assignments` (classroom, subject, user). Unique `(team_id, classroom_id, subject_id)` (um professor por disciplina na turma). FK composta `(team_id, classroom_id, subject_id)` para `classroom_subjects`.
- Acesso à turma: regente OU atribuição nela, ou substituto de uma aula (`lesson_exceptions`) na data dela.
- Responsável por disciplina: atribuição; senão regente; senão "sem professor", visível no painel de pendências. Nos anos iniciais o regente atende tudo; nos finais a atribuição é obrigatória.
- Trava: `grading_scheme_id` não muda com notas lançadas; `attendance_mode` não muda depois da primeira chamada.

## Chave do aluno nas tabelas por turma

- `enrollment_id` (não `student_id`) em attendances, assessment_results, period_results, subject_results e enrollment_period_remarks. A frequência do ano soma as matrículas do aluno.
- Tabelas de lançamento têm `team_id` e `recorded_by` (ou `created_by`/`written_by`), porque `teaching_assignments` não guarda histórico de professor.

## Matrícula

- `enrollments`: student, classroom, `academic_year_id` (denormalizado), status (active | transferred | dropped | changed_classroom), enrolled_on, left_on, outcome, calculated_outcome, failure_reason, outcome_override_*, final_attendance_percentage, imported_attendance_present/total, `origin_school_name`, soft deletes.
- Não é apagada: encerra-se por status. `transferred` = saída da escola.
- Índice único parcial `(student_id, academic_year_id) WHERE status = 'active' AND deleted_at IS NULL`. FK composta `(team_id, academic_year_id, classroom_id)` trava a coluna denormalizada.
- CHECKs: `left_on >= enrolled_on`; `outcome`, `calculated_outcome` e `failure_reason` nulos quando o status não for `active`; `outcome_override_*` (reason, by e at) os três juntos ou nenhum; `final_attendance_percentage` entre 0 e 100; `imported_attendance_present/total` os dois juntos, com `present <= total`.
- Índices: `(team_id, classroom_id, status)` e `(team_id, student_id, academic_year_id)` (prefixo `team_id`, regra do 01).
- Nota só em avaliações dentro do período de matrícula; frequência calculada nesse intervalo; quem saiu não aparece em novas chamadas e lançamentos.
- **Troca de turma:** só entre turmas da mesma série, mesmo esquema, mesmo `attendance_mode` e matrizes compatíveis (validado). Encerra a matrícula antiga com `left_on` = véspera do `enrolled_on` da nova (cada dia pertence a uma só matrícula). Copia `period_results` fechados com `source = carried_over`, preservando a procedência em `original_source`. Frequência soma por aluno. Avaliações parciais de período aberto não migram (a tela avisa).
- **Escola anterior:** `period_results` com `source = imported` (já fechadas; admin informa a nota equivalente por período/disciplina), `imported_by` e `enrollments.origin_school_name` (obrigatório quando houver `imported`). Frequência anterior na unidade da turma atual (dias ou aulas), em `imported_attendance_present/total`.
