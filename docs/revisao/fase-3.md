# Revisão — Fase 3: Ano Letivo e Calendário

## Resumo

Revisão da Etapa 3 (`academic_years`, `academic_periods`, `calendar_events`, `school_days`, enums, factories, `SyncSchoolDays` e `tests/Feature/Calendar/SyncSchoolDaysTest.php`), incluindo as FKs de `classroom_id` adicionadas na Etapa 5. O `composer check` passou integralmente (`pint`, `phpstan` com 0 erros, cobertura de tipos 100% e `124` testes Pest / `450` assertions). A lógica central de `SyncSchoolDays` e o teste obrigatório de reconstrução atendem ao plano, mas há duas falhas importantes de integridade/indexação no schema (`academic_years` com FK simples nas tabelas filhas e lacunas de índices em `school_days`/`calendar_events`).

**Contagem por severidade:** Crítico: 0 | Importante: 2 | Menor: 1

---

## Cobertura

| Item do plano (`02-cadastros.md` / `01-fundacao.md`) | Status | Evidência |
| --- | --- | --- |
| `academic_years`: colunas, `timestampsTz()`, unique `(team_id, year)` e `(team_id, id)`, CHECK `end_date >= start_date`, `restrictOnDelete`, `down()` | OK | `2026_12_09_225416_create_academic_years_table.php` (linhas 14–33), `app/Models/AcademicYear.php` (linhas 22–62), `database/factories/AcademicYearFactory.php` (linhas 19–27). |
| `academic_periods`: colunas, `weight` `decimal(5,2)` padrão `1`, CHECKs (`end_date >= start_date`, `weight > 0`), unique `(academic_year_id, position)`, exclusion `btree_gist` (`daterange(..., '[]')`), `timestampsTz()`, `down()` | OK | `2026_12_09_225810_create_academic_periods_table.php` (linhas 14–40), `2026_12_04_204100_enable_postgres_extensions.php` (linhas 12–15), `app/Models/AcademicPeriod.php` (linhas 25–50), `database/factories/AcademicPeriodFactory.php` (linhas 20–31). |
| Isolamento por FK composta com `academic_years(team_id, id)` em `academic_periods`, `calendar_events` e `school_days` | Divergente | As três migrations usam `foreignId('academic_year_id')->constrained()` simples (`2026_12_09_225810` linha 17, `2026_12_09_225842` linha 17, `2026_12_09_225921` linha 17), permitindo `academic_year_id` de outra escola quando `classroom_id` é nulo (`F3-01`). |
| `calendar_events`: colunas, enums `CalendarEventType` e `CalendarEventEffect` com CHECKs, CHECKs de datas e `follows_weekday`, `restrictOnDelete`, `timestampsTz()`, `down()` | OK | `2026_12_09_225842_create_calendar_events_table.php` (linhas 14–47), `app/Enums/CalendarEventType.php` (linhas 7–14), `app/Enums/CalendarEventEffect.php` (linhas 7–12), `app/Models/CalendarEvent.php` (linhas 30–65), `database/factories/CalendarEventFactory.php` (linhas 23–59). |
| FK composta `(team_id, academic_year_id, classroom_id)` para `classrooms` em `calendar_events` e `school_days` | OK | `2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php` (linhas 11–36) e `2026_12_13_000002_create_classrooms_table.php` (linha 40). |
| `school_days`: colunas, CHECK `follows_weekday BETWEEN 1 AND 7`, uniques parciais (`classroom_id IS NULL` e `IS NOT NULL`), `calendar_event_id` com `restrictOnDelete`, `timestampsTz()`, `down()` | OK | `2026_12_09_225921_create_school_days_table.php` (linhas 14–39), `app/Models/SchoolDay.php` (linhas 25–42). |
| Índices começam por `team_id` e toda FK tem índice (`01-fundacao.md` linha 26; `02-cadastros.md` linha 20) | Divergente | `calendar_events` tem `(team_id, academic_year_id, start_date)`, mas `school_days` não tem índice completo na FK `team_id` nem índice começando por `team_id` para linhas de turma (`F3-02`). |
| `SyncSchoolDays`: idempotente, em transação com lock, merge sem recriar linhas, passos 1–4, precedência de turma, exclusão de evento após reescrever `school_days`, fim de semana sem efeito não gera linha | OK | `app/Actions/Calendar/SyncSchoolDays.php` (linhas 24–121). |
| `SyncSchoolDays`: recusa se tornar não letivo ou remover dia com chamada | Pendente conhecido | Ainda não implementado porque `attendances` é da Etapa 8 (`docs/notas-de-implementacao.md`, linha 16). |
| Actions de `calendar_events` (admin edita/professor só lê, datas no ano letivo, sem `instructional` + `non_instructional` na mesma data/escopo, `follows_weekday` obrigatório quando sem grade) | Pendente conhecido | Ainda não implementadas; listadas em `docs/notas-de-implementacao.md` (linha 16). |
| Actions de `academic_years` e `academic_periods` (trava de `weight`, alteração de datas validada e disparo de `SyncSchoolDays` ao mudar datas de período) | Ausente | Não há Actions/controllers para ano e período letivo nem menção explícita nas pendências de `docs/notas-de-implementacao.md` (`F3-03`; travas de avaliação/chamada/fechamento dependem das etapas 8–9). |
| Teste obrigatório de reconstrução de `school_days` a partir dos eventos | OK | `tests/Feature/Calendar/SyncSchoolDaysTest.php` (linhas 49–73). |
| Aderência de `docs/database/schema.md` às migrations da Etapa 3 | OK | `docs/database/schema.md` (linhas 3–20, 22–36, 38–58, 189–207) confere com colunas, FKs e índices das migrations (omitindo CHECKs e `WHERE` de parciais por limitação conhecida do exportador). |

---

## Achados

### `F3-01` — FK simples para `academic_years` em `academic_periods`, `calendar_events` e `school_days` permite vincular ano letivo de outra escola
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linhas 22 e 24) e comentário da migration `2026_12_09_225416_create_academic_years_table.php` (linha 23: `"Target of composite foreign keys, so a child row cannot point to another school"`).
- **Local no código:**
  - `database/migrations/2026_12_09_225810_create_academic_periods_table.php` (linha 17)
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php` (linha 17)
  - `database/migrations/2026_12_09_225921_create_school_days_table.php` (linha 17)
  - `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php` (linhas 18–25)
- **O que acontece:**
  1. Embora `academic_years` crie `unique(['team_id', 'id'])` justamente para ser alvo de FKs compostas (padrão seguido em `classrooms`, `2026_12_13_000002`, linhas 28–31), as tabelas `academic_periods`, `calendar_events` e `school_days` usam `$table->foreignId('academic_year_id')->constrained()->restrictOnDelete()`.
  2. Em `calendar_events` e `school_days`, a FK composta `(team_id, academic_year_id, classroom_id)` adicionada na Etapa 5 protege apenas as linhas com `classroom_id IS NOT NULL`; quando `classroom_id` é `NULL` (eventos e dias letivos da escola inteira), o PostgreSQL aplica `MATCH SIMPLE` e ignora toda a FK composta.
  3. Assim, o banco aceita um `AcademicPeriod`, um `CalendarEvent` geral ou um `SchoolDay` geral com `team_id` da escola A e `academic_year_id` da escola B. Em `academic_periods`, um registro cruzado ainda acionaria `academic_periods_no_overlap` e `unique(['academic_year_id', 'position'])` contra os períodos da escola B.
- **Correção sugerida:** Trocar `foreignId('academic_year_id')->constrained()->restrictOnDelete()` por `unsignedBigInteger('academic_year_id')` + FK composta `(['team_id', 'academic_year_id'])` referenciando `academic_years(['team_id', 'id'])` com `restrictOnDelete()` nas três migrations.

### `F3-02` — `school_days` sem índice completo para a FK `team_id` e sem índice começando por `team_id` para linhas de turma
- **Severidade:** Importante
- **Regra do plano:** `docs/plano/01-fundacao.md`, seção `Multi-tenancy` (linha 26: `"Todo índice de consulta em tabela escolar começa por team_id. Toda FK tem índice."`) e `docs/plano/02-cadastros.md`, seção `Período letivo e calendário` (linha 24: denominador e pendência como `COUNT` indexado).
- **Local no código:**
  - `database/migrations/2026_12_09_225921_create_school_days_table.php` (linhas 16–20, 27–33)
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php` (linhas 29–32)
- **O que acontece:**
  1. Em `school_days`, os únicos índices que começam por `team_id` são parciais: `school_days_school_date_unique` (`WHERE classroom_id IS NULL`) e nenhum índice cobre `team_id` nas linhas de turma (`classroom_id IS NOT NULL`), cujo índice único parcial `school_days_classroom_date_unique` começa por `classroom_id`.
  2. Como os dois índices únicos são parciais com predicados disjuntos sobre `classroom_id`, a FK `team_id -> teams(id)` (`restrictOnDelete`) **não possui nenhum índice completo utilizável** pelo PostgreSQL em `WHERE team_id = ?`.
  3. Além disso, consultas filtradas por `TeamScope` + `academic_year_id` (como em `SyncSchoolDays::persist`, linha 109–111) ou por `TeamScope` + `classroom_id` nas linhas de turma não têm índice começando por `team_id` que atenda às linhas com `classroom_id IS NOT NULL`.
  4. Os índices simples `index('academic_year_id')` e `index('calendar_event_id')` em `school_days` (e `index('academic_year_id')`, `index('classroom_id')`, `index('created_by')` em `calendar_events`) atendem ao `restrictOnDelete` pelo lado da tabela pai, mas não começam por `team_id` (no caso de `calendar_events`, `['team_id', 'academic_year_id', 'start_date']` cobre `team_id` e `academic_year_id`, porém não `classroom_id`).
- **Correção sugerida:** Adicionar em `school_days` índice começando por `team_id` que cubra todas as linhas (por exemplo, `index(['team_id', 'academic_year_id', 'classroom_id', 'date'])` ou `index(['team_id', 'academic_year_id'])` + `index(['team_id', 'classroom_id', 'date'])`), garantindo índice completo para a FK `team_id` e para consultas por escola/ano/turma; em `calendar_events`, avaliar `index(['team_id', 'classroom_id', 'start_date'])` se houver consulta frequente por turma.

### `F3-03` — Ausência de Actions para `AcademicYear` e `AcademicPeriod` (e omissão nas pendências das notas)
- **Severidade:** Menor
- **Regra do plano:** `docs/plano/02-cadastros.md`, seção `Período letivo e calendário` (linhas 15 e 28: congelamento de `weight`, alteração de datas condicionada a chamadas/avaliações/fechamento, disparo de `SyncSchoolDays` ao mudar datas de período) e `docs/notas-de-implementacao.md` (linha 16).
- **Local no código:**
  - `app/Actions/Calendar/` (contém apenas `SyncSchoolDays.php`)
  - `docs/notas-de-implementacao.md` (linha 16)
- **O que acontece:** `docs/notas-de-implementacao.md` (linha 16) registra como pendência as Actions de criar, editar e apagar evento do calendário e a recusa de `SyncSchoolDays` para dia com chamada na Etapa 8, mas não registra as Actions de `AcademicYear` e `AcademicPeriod` (incluindo o disparo obrigatório de `SyncSchoolDays` quando datas de período mudam, e as travas de `weight`/datas que dependem de etapas 8–9).
- **Correção sugerida:** Registrar em `docs/notas-de-implementacao.md` a pendência das Actions de ano e período letivo (para a fase de CRUD/UI e após as etapas 8–9 no caso das travas).

---

## Testes Faltando

1. **Idempotência e preservação de IDs em `SyncSchoolDays`:** executar `SyncSchoolDays::handle()` duas vezes seguidas sem alterações e confirmar que os IDs existentes em `school_days` são preservados (nenhuma linha é deletada/recriada).
2. **Alteração de datas de `AcademicPeriod`:** encurtar ou estender um período e verificar que dias úteis removidos saem de `school_days` e novos dias úteis entram corretamente.
3. **Eventos sem efeito, fora de período e fins de semana:** garantir que evento com `effect = none` não gera/altera `school_days`, evento `non_instructional` em fim de semana ou fora de períodos não cria linha e fins de semana sem evento não geram linha.
4. **Eventos sobrepostos e precedência entre escola e turma:**
   - dois eventos `non_instructional` sobrepostos no mesmo escopo e remoção de um deles restaurando a descrição/`calendar_event_id` do outro;
   - evento `non_instructional` de turma sobre um sábado letivo (`instructional`) da escola;
   - evento `instructional` de turma em um dia com feriado (`non_instructional`) da escola ou em sábado sem aula da escola.
5. **Constraints, CHECKs e `restrictOnDelete` no banco:**
   - `academic_years`: CHECK `end_date >= start_date`, unique `(team_id, year)`;
   - `academic_periods`: CHECKs `end_date >= start_date` e `weight > 0`, unique `(academic_year_id, position)`, `academic_periods_no_overlap` rejeitando sobreposição (inclusive borda igual) e aceitando períodos adjacentes;
   - `calendar_events`: CHECKs de `type`, `effect`, `end_date >= start_date` e `follows_weekday` (rejeitando quando `effect != 'instructional'`, `start_date != end_date` ou fora de `1..7`);
   - `school_days`: CHECK `follows_weekday BETWEEN 1 AND 7`, uniques parciais (`classroom_id IS NULL` e `IS NOT NULL`), `restrictOnDelete` ao apagar `CalendarEvent` ou `AcademicYear` referenciados por `school_days`.
6. **Isolamento multi-tenant da Etapa 3:** `BelongsToTeam`/`TeamScope` em `AcademicYear`, `AcademicPeriod`, `CalendarEvent` e `SchoolDay`, execução de `SyncSchoolDays` sem afetar outra escola (inclusive com `CurrentTeam` inicialmente vazio), e bloqueio de `academic_year_id` de outra escola (após correção de `F3-01`).

---

## Pontos a Confirmar e Dúvidas

### Pontos a confirmar (de `docs/revisao/prompt-revisao-etapas-1-5.md`)
- **`academic_periods`, `calendar_events` e `school_days` usam FK simples para `academic_years`: o banco aceitaria o ano de outra escola?** **Confirmado** (`F3-01`). Nas três tabelas (`2026_12_09_225810` linha 17, `2026_12_09_225842` linha 17 e `2026_12_09_225921` linha 17), a FK para `academic_years` é simples em `academic_year_id`; a FK composta adicionada em `2026_12_13_000005` protege apenas linhas com `classroom_id IS NOT NULL`, deixando `academic_periods`, eventos gerais e `school_days` gerais vulneráveis no banco.
- **"Toda FK tem índice" e "índice começa por `team_id`" valem em `school_days`, inclusive nas linhas de turma?** **Confirmado como falha / não vale** (`F3-02`). A FK `team_id` em `school_days` não tem nenhum índice completo (apenas um índice único parcial `WHERE classroom_id IS NULL`), as linhas de turma não têm índice começando por `team_id` (`school_days_classroom_date_unique` começa por `classroom_id`), e `academic_year_id` / `calendar_event_id` usam índices simples sem `team_id`.

### Dúvidas
1. **Regra do CHECK de `follows_weekday` em `calendar_events` (`2026_12_09_225842`, linhas 38–41):** o plano (`02-cadastros.md`, linha 20) diz `"follows_weekday só quando effect = instructional, e então start_date = end_date"`. O CHECK atual (`follows_weekday IS NULL OR (follows_weekday BETWEEN 1 AND 7 AND effect = 'instructional' AND start_date = end_date)`) permite evento `effect = 'instructional'` com `start_date != end_date` se `follows_weekday` for `NULL` (coerente com o laço `CarbonPeriod::create` em `SyncSchoolDays`, linha 55). Confirmar na criação da Action de `CalendarEvent` se eventos `instructional` com `follows_weekday` nulo também devem exigir `start_date = end_date`.
2. **Evento `instructional` fora de períodos letivos:** `SyncSchoolDays::expectedDays()` (linhas 55–71) cria linha em `school_days` para evento `instructional` mesmo que a data esteja fora de qualquer `AcademicPeriod`. Quando as Actions de `CalendarEvent` forem criadas, confirmar se um `makeup_day`/`instructional` precisa cair dentro de um `AcademicPeriod` (já que chamadas e avaliações pertencem a um período na Etapa 8).

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-1-5.md`
- `docs/revisao/fase-0.md`
- `docs/revisao/fase-2.md`
- `docs/plano/README.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/02-cadastros.md`
- `docs/plano/03-grade-e-frequencia.md`
- `docs/plano/04-avaliacao-e-fechamento.md`
- `docs/notas-de-implementacao.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_04_204100_enable_postgres_extensions.php`
- `database/migrations/2026_12_08_000002_create_school_signatories_table.php`
- `database/migrations/2026_12_09_225416_create_academic_years_table.php`
- `database/migrations/2026_12_09_225810_create_academic_periods_table.php`
- `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
- `database/migrations/2026_12_09_225921_create_school_days_table.php`
- `database/migrations/2026_12_11_000001_create_subjects_table.php`
- `database/migrations/2026_12_13_000002_create_classrooms_table.php`
- `database/migrations/2026_12_13_000003_create_classroom_subjects_table.php`
- `database/migrations/2026_12_13_000004_create_teaching_assignments_table.php`
- `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
- `app/Actions/Calendar/SyncSchoolDays.php`
- `app/Enums/CalendarEventEffect.php`
- `app/Enums/CalendarEventType.php`
- `app/Models/AcademicYear.php`
- `app/Models/AcademicPeriod.php`
- `app/Models/CalendarEvent.php`
- `app/Models/SchoolDay.php`
- `app/Models/Classroom.php`
- `app/Models/Team.php`
- `app/Models/Concerns/BelongsToTeam.php`
- `app/Models/Scopes/TeamScope.php`
- `app/Support/CurrentTeam.php`
- `database/factories/AcademicYearFactory.php`
- `database/factories/AcademicPeriodFactory.php`
- `database/factories/CalendarEventFactory.php`
- `database/factories/ClassroomFactory.php`
- `database/seeders/DatabaseSeeder.php`
- `config/database.php`
- `routes/web.php`
- `composer.json`
- `tests/Unit/ArchitectureTest.php`
- `tests/Feature/Tenancy/BelongsToTeamTest.php`
- `tests/Feature/Calendar/SyncSchoolDaysTest.php`
