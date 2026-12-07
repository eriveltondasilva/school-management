# Cadastros: alunos, calendário, matriz, turmas e matrícula

> Parte do plano do sistema de gestão escolar. Índice, decisões fechadas e regras de manutenção: `README.md`.

## Alunos e responsáveis

- `students`: full\_name, birth\_date, birthplace\_city, birthplace\_state, nationality, birth\_certificate\_number, cpf (opcional), registration\_number (matrícula interna), public\_token (unique, indexado). Soft deletes.
- Unique `(team_id, registration_number)`.
- Colunas com cast `encrypted` (documentos, CPF, telefone) são `text` e perdem busca e unique. Para detectar CPF duplicado, usar coluna `cpf_hash` (HMAC) com unique parcial por team. Guardar a `APP_KEY` em backup separado: perdê-la significa perder os dados.
- Busca por nome sem acento: `unaccent` + `pg_trgm`.
- Aluno com matrícula não pode ser apagado (o histórico escolar é de guarda permanente).
- `guardians` (student, name, relationship, phone, cpf opcional, position, is\_affiliation). No máximo 2 por aluno com `is_affiliation = true`, garantido por índice único parcial `(student_id, position) WHERE is_affiliation` e CHECK `NOT is_affiliation OR position IN (1, 2)`. A filiação do histórico vem deles. Serve também como contato de emergência.
- Nenhum dado criptografado aparece na rota pública.

## Período letivo e calendário

- `academic_years` (team, year, start\_date, end\_date), unique `(team_id, year)`.
- `academic_periods` (nome, início, fim, position, weight padrão 1). Sem tipo fixo (configurável por escola). Unique `(academic_year_id, position)` e exclusion constraint com `daterange` (extensão `btree_gist`) contra sobreposição.
- O `weight` congela com avaliação ou fechamento. As datas só mudam se nenhuma chamada ou avaliação ficar fora do novo intervalo e o período não tiver fechamento.
- `school_days` materializado e **derivado** de `calendar_events`: ninguém escreve nele fora da Action `SyncSchoolDays`. Colunas: team, academic\_year, `classroom_id` nullable, `calendar_event_id` nullable (origem), date, `is_instructional`, description, follows\_weekday. Nulo em `classroom_id` = escola toda; a exceção por turma (excursão, obra) é uma linha com `classroom_id`. Unique parcial por `(team_id, academic_year_id, date)` quando `classroom_id` é nulo, e por `(classroom_id, date)` quando não é. Em sábado letivo ou reposição de feriado, follows\_weekday indica qual dia da semana a grade segue e é obrigatório quando o dia da semana da data não tem grade (turmas por aula).
- `calendar_events` (team, academic\_year, `classroom_id` nullable, title, `type`, start\_date, end\_date, `effect`, follows\_weekday nullable, created\_by). É a única tela de edição do calendário: o admin cria, edita e apaga; o professor só lê.
    - `type`: `holiday` | `recess` | `makeup_day` | `event` | `meeting` (`string` + CHECK, com PHP backed enum).
    - `effect`: `none` (só exibição), `non_instructional` (derruba o dia letivo) ou `instructional` (sábado letivo, reposição). Separa exibição de regra: eventos sem efeito nunca tocam o denominador da frequência.
    - CHECKs: `end_date >= start_date`; `follows_weekday` só quando `effect = instructional`, e nesse caso `start_date = end_date`. Datas dentro do ano letivo (Action). Índice `(team_id, academic_year_id, start_date)`.
    - `classroom_id` nulo = escola toda; preenchido = só aquela turma, com precedência sobre o evento da escola.
    - Na mesma data e no mesmo escopo, não pode haver evento `instructional` junto com `non_instructional` (validado na Action).
- **`SyncSchoolDays`** (Action idempotente, em transação). Roda ao criar, editar ou apagar evento com `effect` diferente de `none`, e ao mudar datas de período:
    1. cada dia útil dentro dos períodos vira linha letiva;
    2. evento `non_instructional` marca os dias do intervalo como `is_instructional = false`, com `description` = `title`;
    3. evento `instructional` cria a linha (ex.: sábado) com `follows_weekday`;
    4. evento com `classroom_id` gera linhas só da turma.

    Se a sincronização tornasse não letivo, ou removesse, um dia que já tem chamada, a Action recusa tudo. A Action reescreve as linhas de `school_days` antes de apagar o evento (FK `calendar_event_id` com `restrictOnDelete`). Fim de semana sem efeito letivo não gera linha: feriado no sábado só aparece no calendário.
- **Calendário do professor** = `calendar_events` (títulos, recessos, reuniões) + `school_days` (o que é letivo), filtrando eventos e exceções de turma pelas turmas dele. O vazio entre períodos sem evento aparece como recesso/férias só como fallback visual.
- **Teste obrigatório:** reconstruir `school_days` a partir dos eventos e comparar com o estado atual.
- Mínimos de 200 dias letivos e 800 horas: aviso na UI, não bloqueio.

## Séries e matriz curricular

- `grade_levels` global (seed 4º ao 9º): name, position, stage (`early` | `final`). Early = 4º e 5º; final = 6º ao 9º. `stage` define o padrão de `attendance_mode`.
- `subjects` (team, name, `is_active`, `counts_for_approval` padrão true, `curriculum_part`: base\_nacional | diversificada). Unique `(team_id, name)`. `counts_for_approval = false` recebe nota e sai no boletim, mas não bloqueia aprovação.
- `grade_level_subjects` (team, grade\_level, subject, `annual_hours`) é o modelo da série. `annual_hours` em hora-relógio.
- Ao criar a turma, o modelo é copiado para `classroom_subjects` (inclui `counts_for_approval` e `annual_hours`): histórico preservado. Mudar o modelo da série não afeta turmas existentes (a UI avisa).
- Depois de criada, a turma pode ganhar disciplina. Remover é bloqueado se houver avaliação ou atribuição.

## Professores e turmas

- `classrooms` (team, academic\_year, grade\_level, name, shift, grading\_scheme\_id, attendance\_mode, homeroom\_teacher\_id, closed\_at, closed\_by). Unique `(team_id, academic_year_id, name)`.
- `homeroom_teacher_id` (nullable) é o regente. CHECK: `attendance_mode <> 'daily' OR homeroom_teacher_id IS NOT NULL`.
- `teaching_assignments` (classroom, subject, user). Um professor por disciplina na turma: unique `(classroom_id, subject_id)`. FK composta para `classroom_subjects`.
- Acesso à turma: regente OU possui atribuição nela, ou é o substituto de uma aula (lesson\_exceptions) na data dela.
- Lançamento de notas: disciplina atribuída; regente lança em todas. Disciplina sem atribuição cai no regente; sem regente, fica "sem professor" no painel de pendências.
- Trava: `grading_scheme_id` não muda com notas lançadas; `attendance_mode` não muda depois da primeira chamada.

## Chave do aluno nas tabelas por turma

- `enrollment_id` (não `student_id`) em attendances, assessment\_results, period\_results, subject\_results e enrollment\_period\_remarks.
- A frequência do ano soma as matrículas do aluno.
- Tabelas de lançamento têm `team_id` e `recorded_by` (ou `created_by`/`written_by`), porque `teaching_assignments` não guarda histórico de professor.

## Matrícula

- `enrollments`: student, classroom, `academic_year_id` (denormalizado), status (active | transferred | dropped | changed\_classroom), enrolled\_on, left\_on, outcome, calculated\_outcome, failure\_reason, outcome\_override\_\*, final\_attendance\_percentage, imported\_attendance\_present/total, `origin_school_name`, soft deletes.
- Matrícula não é apagada: encerra-se por status. `transferred` = saída da escola.
- Índice único parcial `(student_id, academic_year_id) WHERE status = 'active' AND deleted_at IS NULL`.
- FK composta `(classroom_id, academic_year_id)` para travar a coluna denormalizada.
- CHECKs: `left_on >= enrolled_on`; `outcome`, `calculated_outcome` e `failure_reason` nulos quando o status não for `active`.
- Índices: `(classroom_id, status)` e `(student_id, academic_year_id)`.
- Exige nota só em avaliações dentro do período de matrícula; frequência calculada nesse intervalo; quem saiu não aparece em novas chamadas/lançamentos.
- **Troca de turma:** só entre turmas da mesma série, mesmo esquema, mesmo attendance\_mode e matrizes compatíveis (validado). Encerra a matrícula antiga com `left_on` = véspera do `enrolled_on` da nova, para que cada dia pertença a uma só matrícula. Copia `period_results` fechados com `source = carried_over`, preservando a procedência em `original_source`. Frequência soma por aluno. Avaliações parciais de período aberto não migram (a tela avisa).
- **Escola anterior:** `period_results` com `source = imported` (já fechadas; admin informa a nota equivalente por período/disciplina), `imported_by` e `enrollments.origin_school_name` (obrigatório quando houver `imported`). Frequência anterior, informada na unidade da turma atual (dias ou aulas), em `imported_attendance_present/total`.
