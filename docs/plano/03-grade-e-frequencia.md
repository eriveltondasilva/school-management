# Grade de horários e frequência

As seções trazem o modelo e o que o banco garante; a última lista o que só a Action garante.

## Grade de horários

- **Escopo.** Incluída na v1 por pedido da escola piloto. Só para turmas `per_lesson`; turmas `daily` não usam grade. A chamada por aula exige grade vigente na data.
- `lesson_slots`: um quadro de horários por turno; o recreio fica no intervalo entre aulas. CHECK `starts_at < ends_at`. O `lesson_number` de `attendances` é o do slot.
- `classroom_timetables`: uma versão da grade por vigência, com `valid_until` inclusivo e nullable. Exclusion constraint com `daterange` por turma impede sobreposição.
- `timetable_entries`: `weekday` de 1 a 7 (ISO), unique `(timetable_id, weekday, lesson_slot_id)`. A FK composta para `classroom_subjects` só deixa entrar disciplina da turma. Sem `user_id`: o professor vem de `teaching_assignments`.
- **Versões.** Mudar a grade depois de existir chamada na vigência cria nova versão (a anterior fecha na véspera do `valid_from`).
- `lesson_exceptions`: unique `(classroom_id, date, subject_id, lesson_number)`; `reason` opcional (varchar 255).
    - `cancelled`: aula não dada (sai do denominador e da pendência).
    - `substituted`: o substituto assume só aquela aula (CHECK: `substitute_user_id` preenchido se, e somente se, o tipo for `substituted`).
    - `extra`: reposição fora da grade (entra no denominador).
- **Aulas previstas** = entradas da grade vigente para o dia da semana (ou o `follows_weekday` do `school_days`), só em dia letivo da turma, menos `cancelled`, mais `extra`. Serviço puro `ExpectedLessonsResolver`, calculado na hora, sem materializar (a versão é imutável depois de usada).
- **Telas.** Admin: editor semanal por turma e registro de cancelamentos, substituições e aulas extras. Professor: própria agenda e aulas do dia, de onde lança a chamada por aula.
- **Fora da v1.** Copiar a grade do ano anterior, troca de aulas entre professores, geração automática.

## Frequência

- `classrooms.attendance_mode`: `daily` | `per_lesson` (padrão pelo stage: early diária, final por aula).
- `attendances`: `status` `present` | `absent` | `justified`; `subject_id` e `lesson_number` nulos na chamada diária, CHECK `(subject_id IS NULL) = (lesson_number IS NULL)`. Salvar a chamada cria uma linha para cada aluno ativo, presentes inclusive.
- Unicidade com dois índices parciais: `(enrollment_id, date) WHERE lesson_number IS NULL` e `(enrollment_id, date, lesson_number) WHERE lesson_number IS NOT NULL`.
- `justified_reason` é categoria (enum `JustifiedAbsenceReason`: health | bereavement | religious | school_activity | family | other), sem texto livre. CHECK: preenchido se, e somente se, `status = justified`. É dado sensível de menor: `#[Hidden]` no model, visível só ao admin e a quem pode lançar aquela chamada; fora da rota pública, dos documentos, dos logs e da auditoria.
- **Cálculo** (soma todas as matrículas do aluno no ano letivo):
    - `total` = dias letivos da turma (diária) ou aulas previstas (por aula), dentro do intervalo de cada matrícula, + `imported_attendance_total`.
    - `presentes` = chamadas `present` + `justified` quando `justified_absences_count_as_absence` é false + `imported_attendance_present`.
- **Limite:** comparação sobre o valor bruto (`presentes * 100 >= mínimo * total`), nos dois modos. Arredonda só na exibição, para baixo.
- **Pendência:** dia letivo (diária) ou aula prevista (por aula) sem nenhuma linha de chamada. Bloqueia o fechamento (ver 04).
- **Quem lança:** diária, o regente. Por aula, quem tem atribuição na disciplina; sem atribuição, o regente; sem regente, o admin. Chamada de período fechado só o admin edita. Com o ano fechado ninguém edita: é preciso reabrir o ano, porque a frequência está congelada.
- **Substituto:** na chamada diária o admin lança; na por aula o admin registra a substituição e o substituto lança só aquela aula.

## Actions: o que o banco não garante

**Grade**
- Grade só em turma `per_lesson`; turno do slot igual ao da turma; slots sem sobreposição no turno.
- Versão com chamada lançada é imutável; a nova começa depois da última chamada da turma.
- Conflito de professor: o mesmo usuário não pode ter aulas com horários sobrepostos no mesmo dia e vigência, em turmas diferentes (compara `starts_at`/`ends_at`, não o slot, porque turnos têm quadros distintos). Coberto por teste; trocar a atribuição revalida.
- Aviso (não bloqueio) quando a carga prevista no ano (soma dos minutos dos slots ÷ 60) divergir de `annual_hours`.

**Exceções de aula**
- Só em dia letivo do ano; `lesson_number` existe nos `lesson_slots` do turno da turma.
- Substituto: teacher ou admin do team (Rule).
- `extra` é recusada em `lesson_number` já ocupado na turma e data (aula prevista não cancelada ou outra `extra`), porque colidiria com o unique da chamada.

**Chamada**
- Só aula prevista ou extra (a UI as lista pela grade).
- Antes de checar dia letivo e fechamento, `sharedLock()` no ano letivo e depois na turma, na mesma transação da gravação. `SyncSchoolDays` e o fechamento usam `lockForUpdate` nessas linhas.
