# Grade de horários e frequência

## Grade de horários

- **Escopo.** Incluída na v1 por pedido da escola piloto. Só para turmas `per_lesson`; turmas `daily` não usam grade. A chamada por aula exige grade vigente na data.
- `lesson_slots` (team, shift, lesson_number, starts_at, ends_at): um quadro de horários por turno; o recreio fica no intervalo entre aulas. Unique `(team_id, shift, lesson_number)`, CHECK `starts_at < ends_at`. O `lesson_number` de `attendances` é o do slot.
- `classroom_timetables` (team, classroom, valid_from, valid_until nullable, created_by): uma versão da grade por vigência. Exclusion constraint com `daterange` por turma impede sobreposição.
- `timetable_entries` (team, timetable, classroom_id, weekday 1 a 7 ISO, lesson_slot, subject): unique `(timetable_id, weekday, lesson_slot_id)`. FK composta `(team_id, classroom_id, subject_id)` para `classroom_subjects` e `(team_id, classroom_id, timetable_id)` para `classroom_timetables`, mais `(team_id, lesson_slot_id)` para `lesson_slots`. Sem `user_id`: o professor vem de `teaching_assignments`.
- **Versões.** Mudar a grade depois de existir chamada na vigência cria nova versão (a anterior fecha na véspera do `valid_from`), que deve ser posterior à última chamada da turma. Versão com chamada lançada é imutável.
- `lesson_exceptions` (team, classroom, date, subject, lesson_number, type, substitute_user_id, reason, created_by):
    - `cancelled`: aula não dada (sai do denominador e da pendência).
    - `substituted`: o substituto (teacher ou admin do team, Rule) assume só aquela aula.
    - `extra`: reposição fora da grade (entra no denominador).
    - FK composta `(team_id, classroom_id, subject_id)` para `classroom_subjects`; `lesson_number` deve existir em `lesson_slots` do turno da turma (Action). Unique `(classroom_id, date, subject_id, lesson_number)`. CHECK: `substitute_user_id` obrigatório quando `substituted`. `reason` é opcional (varchar 255).
- **Aulas previstas** = entradas da grade vigente para o dia da semana (ou o `follows_weekday` do `school_days`), só em dia letivo da turma, menos `cancelled`, mais `extra`. Serviço puro `ExpectedLessonsResolver`, calculado na hora, sem materializar (a versão é imutável depois de usada).
- **Conflito de professor.** O mesmo usuário não pode ter aulas com horários sobrepostos no mesmo dia e vigência, em turmas diferentes (compara `starts_at`/`ends_at`, não o slot, porque turnos têm quadros distintos). Validado na Action e coberto por teste; trocar a atribuição revalida.
- **Consistência com a matriz.** Só disciplinas de `classroom_subjects` entram na grade. Aviso (não bloqueio) quando a carga prevista no ano (soma dos minutos dos slots ÷ 60) divergir de `annual_hours`.
- **Telas.** Admin: editor semanal por turma e registro de cancelamentos, substituições e aulas extras. Professor: própria agenda e aulas do dia, de onde lança a chamada por aula.
- **Fora da v1.** Copiar a grade do ano anterior, troca de aulas entre professores, geração automática.

## Frequência

- `classrooms.attendance_mode`: `daily` | `per_lesson` (padrão pelo stage: early diária, final por aula).
- `attendances` (team, classroom_id, enrollment, date, status present | absent | justified, justified_reason, recorded_by, subject_id e lesson_number nulos na chamada diária). Salvar a chamada cria uma linha para cada aluno ativo, presentes inclusive.
- Unicidade com dois índices parciais: `(enrollment_id, date) WHERE lesson_number IS NULL` e `(enrollment_id, date, lesson_number) WHERE lesson_number IS NOT NULL`. CHECK `(subject_id IS NULL) = (lesson_number IS NULL)`. A Action só aceita chamada de aula prevista ou extra (a UI as lista pela grade).
- `justified_reason` é categoria (enum `JustifiedAbsenceReason`: health | bereavement | religious | school_activity | family | other), sem texto livre. CHECK: preenchido se, e somente se, `status = justified`. É dado sensível de menor: visível só ao admin e a quem pode lançar aquela chamada; fora da rota pública, dos documentos e dos logs.
- FK composta `(team_id, classroom_id, subject_id)` para `classroom_subjects` e `(team_id, classroom_id, enrollment_id)` para `enrollments`. Índices `(team_id, classroom_id, date)` e `(team_id, enrollment_id, date)`.
- **Denominador:** diária = dias letivos aplicáveis à turma; por aula = aulas previstas. Falta justificada conta conforme `grading_schemes.justified_absences_count_as_absence`. Dentro do intervalo de matrícula.
- **Pendência:** dia letivo (diária) ou aula prevista (por aula) sem nenhuma linha de chamada. Bloqueia o fechamento (ver 04) e aparece no painel por professor e disciplina.
- **Limite:** comparação sobre o valor bruto (`presentes * 100 >= mínimo * total`), nos dois modos. Arredonda só na exibição, para baixo.
- **Quem lança:** diária, o regente. Por aula, quem tem atribuição na disciplina; sem atribuição, o regente; sem regente, o admin. Chamada de período ou ano fechado só o admin edita.
- **Substituto:** na chamada diária o admin lança; na por aula o admin registra a substituição e o substituto lança só aquela aula.
