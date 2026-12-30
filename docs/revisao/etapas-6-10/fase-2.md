# Revisão Etapa 7 — Fase 2: Grade de horários e exceções de aula

## Resumo

Schema, enums, models e morph map da Etapa 7 estão alinhados ao plano (`03-grade-e-frequencia.md` e `02-cadastros.md`), com FKs compostas por `team_id`, `timestampsTz()`, `restrictOnDelete` e `down()` em todas as migrations. Foram identificados 1 achado **Importante** (CHECK `substitute` permissivo em `lesson_exceptions`) e 2 achados **Menores** (índice da FK composta em `timetable_entries` e colisão na `TimetableEntryFactory`), além da ausência de testes de isolamento entre escolas para os 4 models.

**Contagem por severidade:** Crítico: 0 | Importante: 1 | Menor: 2

---

## Cobertura

| Item do plano | Status | Evidência |
|---|---|---|
| `lesson_slots`: quadro por turno, unique `(team_id, shift, lesson_number)`, CHECK `starts_at < ends_at` | OK | [2026_12_15_000001_create_lesson_slots_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000001_create_lesson_slots_table.php#L15-L37) |
| `classroom_timetables`: vigência com `valid_until` inclusivo e nullable, CHECK de datas e exclusion constraint `daterange` por turma | OK | [2026_12_15_000002_create_classroom_timetables_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000002_create_classroom_timetables_table.php#L15-L41) |
| `timetable_entries`: `weekday` 1..7, unique `(timetable_id, weekday, lesson_slot_id)`, FKs compostas para `classroom_timetables`, `lesson_slots` e `classroom_subjects` | Divergente | [2026_12_15_000003_create_timetable_entries_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000003_create_timetable_entries_table.php#L27-L47) (ver `E7-F2-02`) |
| `lesson_exceptions`: unique `(classroom_id, date, subject_id, lesson_number)`, `type` (`cancelled`, `substituted`, `extra`), `reason` opcional (255), CHECK `substitute_user_id` | Divergente | [2026_12_15_000004_create_lesson_exceptions_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L36-L54) (ver `E7-F2-01`) |
| Models (`BelongsToTeam`, casts, fillable, relações) e morph map | OK | [LessonSlot.php](file:///D:/Code/laravel/school-management/app/Models/LessonSlot.php), [ClassroomTimetable.php](file:///D:/Code/laravel/school-management/app/Models/ClassroomTimetable.php), [TimetableEntry.php](file:///D:/Code/laravel/school-management/app/Models/TimetableEntry.php), [LessonException.php](file:///D:/Code/laravel/school-management/app/Models/LessonException.php), [AppServiceProvider.php](file:///D:/Code/laravel/school-management/app/Providers/AppServiceProvider.php#L95-L116) |
| Enums PHP backed por string (`Shift`, `LessonExceptionType`) | OK | [Shift.php](file:///D:/Code/laravel/school-management/app/Enums/Shift.php), [LessonExceptionType.php](file:///D:/Code/laravel/school-management/app/Enums/LessonExceptionType.php) |
| Serviço puro `ExpectedLessonsResolver` | Pendente conhecido | Ainda não implementado em `app/Services/` |
| Actions e telas de grade e exceções de aula (validações de turno, imutabilidade de versão, conflito de professor, `extra` em horário ocupado) | Pendente conhecido | Regras listadas em "Actions: o que o banco não garante" (`03-grade-e-frequencia.md`) |
| Acesso à turma para substituto de uma aula na data | Pendente conhecido | Índice de suporte existe ([2026_12_15_000004_create_lesson_exceptions_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L42)); Policy/query ainda não implementadas |

---

## Achados

### `E7-F2-01` — Importante: CHECK `substitute` aceita `substitute_user_id` em aulas `cancelled` ou `extra`
- **Regra do plano:** `03-grade-e-frequencia.md` (seção "Grade de horários", `lesson_exceptions`) e `02-cadastros.md` (seção "Professores e turmas": acesso à turma para "substituto de uma aula (`lesson_exceptions`) na data dela").
- **Local:** [2026_12_15_000004_create_lesson_exceptions_table.php:51](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L51).
- **O que acontece:** A constraint `lesson_exceptions_substitute_check` está definida como `type <> 'substituted' OR substitute_user_id IS NOT NULL`. Se `type` for `'cancelled'` ou `'extra'` e `substitute_user_id` vier preenchido, a condição `type <> 'substituted'` avalia para verdadeiro e o banco aceita o registro. Como o índice `['team_id', 'substitute_user_id', 'date']` existe exatamente para consultar o acesso do substituto na data, um registro inconsistente pode conceder acesso à turma a um usuário que não está substituindo nenhuma aula caso a consulta não filtre `type = 'substituted'`.
- **Correção sugerida:** Alterar o CHECK para `(type = 'substituted') = (substitute_user_id IS NOT NULL)`, impedindo `substitute_user_id` preenchido fora do tipo `substituted`.

### `E7-F2-02` — Menor: FK composta `(team_id, classroom_id, timetable_id)` de `timetable_entries` sem índice cobrindo as colunas na ordem
- **Regra do plano:** `01-fundacao.md` (seção "Multi-tenancy": "Toda FK tem índice.") e convenção de índices compostos por `team_id`.
- **Local:** [2026_12_15_000003_create_timetable_entries_table.php:27-44](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000003_create_timetable_entries_table.php#L27-L44).
- **O que acontece:** A FK `(team_id, classroom_id, timetable_id)` referencia `classroom_timetables.(team_id, classroom_id, id)`, mas os únicos índices na tabela são `unique(['timetable_id', 'weekday', 'lesson_slot_id'])`, `index(['team_id', 'lesson_slot_id'])` e `index(['team_id', 'classroom_id', 'subject_id'])`. Nenhum índice cobre `(team_id, classroom_id, timetable_id)` na ordem (nem começa por `team_id` com `timetable_id`).
- **Correção sugerida:** Adicionar `$table->index(['team_id', 'classroom_id', 'timetable_id']);` em `timetable_entries`.

### `E7-F2-03` — Menor: `TimetableEntryFactory` colide no unique de `lesson_slots` ao criar duas entradas na mesma escola
- **Regra do plano:** Verificação comum de factories (criar dois registros na mesma escola via factory).
- **Local:** [TimetableEntryFactory.php:39-41](file:///D:/Code/laravel/school-management/database/factories/TimetableEntryFactory.php#L39-L41) e [LessonSlotFactory.php:24-28](file:///D:/Code/laravel/school-management/database/factories/LessonSlotFactory.php#L24-L28).
- **O que acontece:** `TimetableEntryFactory::definition()` cria um novo `LessonSlot` para o `team_id` usando `LessonSlot::factory()->create(['team_id' => $attributes['team_id']])`. Como `LessonSlotFactory` fixa `shift = Shift::Morning` e `lesson_number = 1`, criar duas `TimetableEntry` na mesma escola (ex.: `TimetableEntry::factory()->for($team)->count(2)->create()`) falha com `UniqueViolationException` em `lesson_slots_team_id_shift_lesson_number_unique`.
- **Correção sugerida:** Na `TimetableEntryFactory` (ou `LessonSlotFactory`), variar `lesson_number` por escola/turno quando não informado explicitamente, ou reutilizar/sequenciar os slots criados.

---

## O que falta para o `ExpectedLessonsResolver`

- **Implementação do serviço:** `App\Services\ExpectedLessonsResolver` ainda não existe (listado como `Pendente conhecido`).
- **Base de dados e models:** As tabelas e colunas necessárias já existem (`classroom_timetables` com vigência e índice GiST `classroom_timetables_no_overlap`, `timetable_entries` com `weekday`, `lesson_slot_id` e `subject_id`, `lesson_slots` com `lesson_number`, `starts_at` e `ends_at`, `school_days` com `is_instructional`, `follows_weekday` e `classroom_id`, e `lesson_exceptions` com `cancelled`/`extra`/`substituted`).
- **Relações opcionais em `Classroom`:** Quando o serviço for criado, pode ser útil adicionar `timetables()` e `lessonExceptions()` em [Classroom.php](file:///D:/Code/laravel/school-management/app/Models/Classroom.php) (hoje ausentes, como ocorre com `enrollments()` nas notas de implementação).

---

## Testes faltando

- **Isolamento entre escolas:** `LessonSlot`, `ClassroomTimetable`, `TimetableEntry` e `LessonException` não estão cobertos em [AcademicModelsIsolationTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Tenancy/AcademicModelsIsolationTest.php) (nem em outro teste de isolamento em runtime entre duas escolas).
- **CHECK `substitute` bidirecional:** Após ajustar `lesson_exceptions_substitute_check`, testar que `substitute_user_id` preenchido com `type = 'cancelled'` ou `'extra'` é rejeitado pelo banco.
- **`restrictOnDelete` adicionais:** Testar bloqueio de exclusão de `classrooms` quando há `classroom_timetables` ou `lesson_exceptions`, e de `users` referenciados em `classroom_timetables.created_by`, `lesson_exceptions.created_by` e `lesson_exceptions.substitute_user_id`.
- **Criação múltipla via factory:** Testar criação de duas `TimetableEntry` na mesma escola após corrigir a `TimetableEntryFactory`.

---

## Dúvidas

Nenhuma.

---

## Pontos a confirmar

1. **O CHECK `substitute` aceita `substitute_user_id` em aula `cancelled` ou `extra`, o que daria acesso à turma a quem não substitui.**
   - **Confirmado.** Em [2026_12_15_000004_create_lesson_exceptions_table.php:51](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L51), a constraint é `type <> 'substituted' OR substitute_user_id IS NOT NULL`, aceitando `substitute_user_id` não nulo em `cancelled` e `extra`. Registrado como `E7-F2-01`.
2. **A FK `(team_id, classroom_id, timetable_id)` de `timetable_entries` não tem índice com essas colunas na ordem.**
   - **Confirmado.** Em [2026_12_15_000003_create_timetable_entries_table.php:39-43](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000003_create_timetable_entries_table.php#L39-L43) e em [schema.md:644](file:///D:/Code/laravel/school-management/docs/database/schema.md#L644), há apenas índices em `(timetable_id, weekday, lesson_slot_id)`, `(team_id, lesson_slot_id)` e `(team_id, classroom_id, subject_id)`. Registrado como `E7-F2-02`.
3. **`LessonSlotFactory` usa sempre `lesson_number = 1`: duas `TimetableEntry` de factory na mesma escola violariam o unique.**
   - **Confirmado.** Em [TimetableEntryFactory.php:39-41](file:///D:/Code/laravel/school-management/database/factories/TimetableEntryFactory.php#L39-L41) e [LessonSlotFactory.php:24-28](file:///D:/Code/laravel/school-management/database/factories/LessonSlotFactory.php#L24-L28), cada nova `TimetableEntry` cria um `LessonSlot` com `shift = morning` e `lesson_number = 1` no mesmo `team_id`, colidindo em `lesson_slots_team_id_shift_lesson_number_unique`. Registrado como `E7-F2-03`.

---

## Arquivos lidos

- [docs/revisao/prompt-revisao-etapas-6-10.md](file:///D:/Code/laravel/school-management/docs/revisao/prompt-revisao-etapas-6-10.md)
- [docs/plano/README.md](file:///D:/Code/laravel/school-management/docs/plano/README.md)
- [docs/notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md)
- [docs/plano/01-fundacao.md](file:///D:/Code/laravel/school-management/docs/plano/01-fundacao.md)
- [docs/plano/02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md)
- [docs/plano/03-grade-e-frequencia.md](file:///D:/Code/laravel/school-management/docs/plano/03-grade-e-frequencia.md)
- [docs/database/schema.md](file:///D:/Code/laravel/school-management/docs/database/schema.md)
- [database/migrations/2026_12_13_000002_create_classrooms_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_13_000002_create_classrooms_table.php)
- [database/migrations/2026_12_13_000003_create_classroom_subjects_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_13_000003_create_classroom_subjects_table.php)
- [database/migrations/2026_12_15_000001_create_lesson_slots_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000001_create_lesson_slots_table.php)
- [database/migrations/2026_12_15_000002_create_classroom_timetables_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000002_create_classroom_timetables_table.php)
- [database/migrations/2026_12_15_000003_create_timetable_entries_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000003_create_timetable_entries_table.php)
- [database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php)
- [app/Models/LessonSlot.php](file:///D:/Code/laravel/school-management/app/Models/LessonSlot.php)
- [app/Models/ClassroomTimetable.php](file:///D:/Code/laravel/school-management/app/Models/ClassroomTimetable.php)
- [app/Models/TimetableEntry.php](file:///D:/Code/laravel/school-management/app/Models/TimetableEntry.php)
- [app/Models/LessonException.php](file:///D:/Code/laravel/school-management/app/Models/LessonException.php)
- [app/Models/Classroom.php](file:///D:/Code/laravel/school-management/app/Models/Classroom.php)
- [app/Models/Subject.php](file:///D:/Code/laravel/school-management/app/Models/Subject.php)
- [app/Models/Team.php](file:///D:/Code/laravel/school-management/app/Models/Team.php)
- [app/Enums/LessonExceptionType.php](file:///D:/Code/laravel/school-management/app/Enums/LessonExceptionType.php)
- [app/Enums/Shift.php](file:///D:/Code/laravel/school-management/app/Enums/Shift.php)
- [app/Providers/AppServiceProvider.php](file:///D:/Code/laravel/school-management/app/Providers/AppServiceProvider.php)
- [database/factories/LessonSlotFactory.php](file:///D:/Code/laravel/school-management/database/factories/LessonSlotFactory.php)
- [database/factories/ClassroomTimetableFactory.php](file:///D:/Code/laravel/school-management/database/factories/ClassroomTimetableFactory.php)
- [database/factories/TimetableEntryFactory.php](file:///D:/Code/laravel/school-management/database/factories/TimetableEntryFactory.php)
- [database/factories/LessonExceptionFactory.php](file:///D:/Code/laravel/school-management/database/factories/LessonExceptionFactory.php)
- [database/factories/ClassroomFactory.php](file:///D:/Code/laravel/school-management/database/factories/ClassroomFactory.php)
- [tests/Helpers/Inserts.php](file:///D:/Code/laravel/school-management/tests/Helpers/Inserts.php)
- [tests/Feature/Database/TimetableConstraintsTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Database/TimetableConstraintsTest.php)
- [tests/Feature/Database/TimetableFactoriesTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Database/TimetableFactoriesTest.php)
- [tests/Feature/Tenancy/AcademicModelsIsolationTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Tenancy/AcademicModelsIsolationTest.php)
- [tests/Feature/Tenancy/BelongsToTeamTest.php](file:///D:/Code/laravel/school-management/tests/Feature/Tenancy/BelongsToTeamTest.php)
