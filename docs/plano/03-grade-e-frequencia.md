# Grade de horários e frequência

> Parte do plano do sistema de gestão escolar. Índice, decisões fechadas e regras de manutenção: `README.md`.

## Grade de horários

- **Escopo.** Só para turmas `per_lesson`; turmas `daily` não usam grade. A chamada por aula passa a exigir grade vigente na data.
- `lesson_slots` (team, shift, lesson\_number, starts\_at, ends\_at): o quadro de horários do turno; o recreio fica no intervalo entre aulas. Unique `(team_id, shift, lesson_number)` e CHECK `starts_at < ends_at`. O `lesson_number` de `attendances` é o do slot. Um quadro por turno.
- `classroom_timetables` (team, classroom, valid\_from, valid\_until nullable, created\_by): uma versão da grade por vigência. Exclusion constraint com `daterange` por turma impede sobreposição.
- `timetable_entries` (team, timetable, classroom\_id, weekday de 1 a 7 (ISO), lesson\_slot, subject): unique `(timetable_id, weekday, lesson_slot_id)`. FK composta `(classroom_id, subject_id)` para `classroom_subjects`. Sem `user_id`: o professor vem de `teaching_assignments`, uma fonte só. FK composta (timetable\_id, classroom\_id) para classroom\_timetables garante que a entrada pertence à turma da grade.
- **Versões.** Mudar a grade depois de existir chamada na vigência cria uma nova versão (a anterior fecha na véspera do `valid_from`). O valid\_from da nova versão deve ser posterior à última chamada da turma. Versão com chamada lançada é imutável.
- `lesson_exceptions` (team, classroom, date, subject, lesson\_number, type, substitute\_user\_id, reason, created\_by): `cancelled` = aula não dada (sai do denominador e da pendência); `substituted` = o substituto (teacher ou admin do team, validado por Rule) assume só aquela aula; `extra` = reposição fora da grade (entra no denominador). FK composta (classroom\_id, subject\_id) para classroom\_subjects, e o lesson\_number precisa existir em lesson\_slots do turno da turma (validado na Action). Unique `(classroom_id, date, subject_id, lesson_number)`. CHECK: `substitute_user_id` obrigatório quando `substituted`.
- **Aulas previstas** = entradas da grade vigente para o dia da semana (ou o `follows_weekday` do `school_days`), só em dia letivo da turma, menos `cancelled`, mais `extra`. Um serviço puro (`ExpectedLessonsResolver`) calcula na hora, sem materializar: a versão da grade é imutável depois de usada, então o resultado não muda.
- **Frequência por aula.** `1 − faltas ÷ aulas previstas` dentro do intervalo de matrícula, com falta justificada conforme o esquema. Compara sobre o valor bruto, como no modo diário.
- **Pendência.** Aula prevista sem nenhuma linha de chamada na turma. Bloqueia o fechamento do período e aparece no painel por professor e disciplina.
- **Conflito de professor.** O mesmo usuário não pode ter aulas com horários sobrepostos no mesmo dia e vigência, em turmas diferentes (compara `starts_at`/`ends_at`, não o slot, porque turnos têm quadros distintos). Validado na Action e coberto por teste; trocar a atribuição de professor revalida.
- **Consistência com a matriz.** Só disciplinas de `classroom_subjects` entram na grade. Aviso (não bloqueio) quando a carga prevista no ano (soma dos minutos dos slots ÷ 60) divergir de `annual_hours`.
- **Telas.** O admin edita a grade (editor semanal por turma) e registra cancelamentos, substituições e aulas extras. O professor vê a própria agenda e as aulas do dia, e lança a chamada por aula dali.
- **Fora da v1.** Copiar a grade do ano anterior, troca de aulas entre professores e geração automática de grade.

## Frequência

- `classrooms.attendance_mode`: `daily` | `per_lesson` (padrão pelo stage: early diária, final por aula).
- `attendances` (team, classroom\_id, enrollment, date, status present | absent | justified, justified\_reason, recorded\_by, subject\_id e lesson\_number nulos na chamada diária).
- Salvar a chamada cria uma linha para cada aluno ativo, presentes inclusive.
- Unicidade com dois índices parciais: `(enrollment_id, date) WHERE lesson_number IS NULL` e `(enrollment_id, date, lesson_number) WHERE lesson_number IS NOT NULL`. CHECK `(subject_id IS NULL) = (lesson_number IS NULL)`. Na UI, as aulas do dia vêm da grade, e a Action só aceita chamada de aula prevista ou extra.
- CHECK: `justified_reason` obrigatório quando `status = justified`. É dado de saúde de menor: usar categorias (enum) ou cast `encrypted`, e limitar quem vê.
- FK composta `(classroom_id, subject_id)` para `classroom_subjects`. Índices `(classroom_id, date)` e `(enrollment_id, date)`.
- `grading_schemes.justified_absences_count_as_absence` (padrão true); false = falta justificada conta como presença.
- Denominador da chamada diária = dias letivos aplicáveis à turma. Dia letivo sem chamada é pendência e **bloqueia o fechamento do período**. Na chamada por aula, o denominador são as aulas previstas pela grade (ver "Grade de horários"), e aula prevista sem chamada também é pendência.
- Limite de frequência: comparação sobre o valor bruto (`presentes * 100 >= mínimo * total`). Arredonda só na exibição, para baixo.
- Chamada diária: regente. Por aula: quem tem atribuição na disciplina; sem atribuição, o regente; sem regente, o admin. Chamada de período ou ano fechado só o admin edita, com `audit_logs`. Professor substituto: na chamada diária, o admin lança; na por aula, o admin registra a substituição e o substituto lança só aquela aula **\[decidido\]**.
