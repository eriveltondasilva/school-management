# Revisão Consolidada — Etapas 6 a 10

## Resumo

Consolidação dos relatórios das Fases 0 a 5 (etapas 6 a 10), com todos os achados **Importantes** reverificados diretamente no código-fonte. Não há achados **Críticos**. Após remover duplicatas e uniformizar a severidade das FKs compostas sem índice, foram consolidados **4 achados Importantes** (um deles agrupando 5 tabelas com FKs compostas descobertas) e **6 achados Menores**, além de análises transversais entre etapas.

**Contagem por severidade (sem duplicatas):** Crítico: 0 | Importante: 4 | Menor: 6

---

## Cobertura Consolidada

| Fase / Domínio | Relatório | Status geral | Achados consolidados |
| --- | --- | --- | --- |
| Fase 0 — Visão geral e checks | [fase-0.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-0.md) | `composer check` (364 testes, 99,8% cobertura de tipos) e `bun run check` verdes; `composer security` falhou com 7 avisos; 8 de 9 itens de [consolidado.md](file:///D:/Code/laravel/school-management/docs/revisao/consolidado.md) corrigidos | `C2-01` (`E6-F0-01`) |
| Fase 1 — Alunos, responsáveis e matrícula (Etapa 6) | [fase-1.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-1.md) | `students` e `guardians` OK exceto `#[Hidden]`/`@property`; `enrollments` com lacuna de índice e CHECK `status`/`left_on` | `C2-01` (`E6-F1-01`), `C2-02`, `C2-04`, `C2-05`, `C2-06` |
| Fase 2 — Grade e exceções de aula (Etapa 7) | [fase-2.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-2.md) | `lesson_slots` e `classroom_timetables` OK; CHECK permissivo em `lesson_exceptions`, índice em `timetable_entries` e factory | `C2-01` (`E7-F2-02`), `C2-03`, `C2-07`, `C2-10` |
| Fase 3 — Chamada, avaliações e notas (Etapa 8) | [fase-3.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-3.md) | Parciais, CHECKs, `#[Hidden(['justified_reason'])]` e `restrictOnDelete` OK; faltam índices com `classroom_id` | `C2-01` (`E8-F3-01`, `E8-F3-02`), `C2-05` (`E8-F3-03`), `C2-10` |
| Fase 4 — Fechamento, resultados e parecer (Etapa 9) | [fase-4.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-4.md) | Migrations, CHECKs, enums, models e `schema.md` aderentes ao plano; ajustes apenas em factories e testes | `C2-08`, `C2-09`, `C2-10` |
| Fase 5 — Auditoria e documentos (Etapa 10) | [fase-5.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-5.md) | Trigger append-only, 19 `AuditAction`, `enforceMorphMap` (33 models), `issued_documents` e `VerificationCode` OK | `C2-10` |

*(Pendências registradas em [notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md) e itens de "Em aberto" em [README.md](file:///D:/Code/laravel/school-management/docs/plano/README.md) constam como `Pendente conhecido` nas fases e não foram contabilizados como achados.)*

---

## Achados (ordenados por severidade, sem duplicatas)

### Importantes

| ID | Origem | Reverificado | Resumo e evidência | Regra do plano |
| --- | --- | --- | --- | --- |
| **C2-01** | `E6-F0-01`, `E6-F1-01`, `E7-F2-02`*, `E8-F3-01`, `E8-F3-02` | Confirmado | **6 FKs compostas sem índice cobrindo as colunas na ordem em 5 tabelas.** Ver detalhamento por tabela abaixo. | [01-fundacao.md](file:///D:/Code/laravel/school-management/docs/plano/01-fundacao.md#L24); `AGENTS.md` |
| **C2-02** | `E6-F1-02` | Confirmado | **`enrollments` permite matrícula `active` com `left_on` preenchido e matrícula encerrada com `left_on` nulo.** Os CHECKs (`dates` e `result_only_when_active`, [2026_12_14_000003_create_enrollments_table.php:59-72](file:///D:/Code/laravel/school-management/database/migrations/2026_12_14_000003_create_enrollments_table.php#L59-L72)) não vinculam `status` a `left_on`. | [02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L64-L68) |
| **C2-03** | `E7-F2-01` | Confirmado | **CHECK `substitute` em `lesson_exceptions` aceita `substitute_user_id` preenchido em aulas `cancelled` ou `extra`.** Em [2026_12_15_000004_create_lesson_exceptions_table.php:51](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L51), a regra `type <> 'substituted' OR substitute_user_id IS NOT NULL` permite gravar substituto fora do tipo `substituted`, poluindo o índice de acesso `['team_id', 'substitute_user_id', 'date']` (L41). | [03-grade-e-frequencia.md](file:///D:/Code/laravel/school-management/docs/plano/03-grade-e-frequencia.md#L12-L15); [02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L60) |
| **C2-04** | `E6-F1-03` | Confirmado | **`Student` expõe `cpf_hash` e `public_token` na serialização (sem `#[Hidden]`).** [Student.php:17-30](file:///D:/Code/laravel/school-management/app/Models/Student.php#L17-L30) não possui `#[Hidden]` nem `$hidden`, e a pendência em [notas-de-implementacao.md:15](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md#L15) cita apenas os campos cifrados de `Student` e `Guardian`. | [01-fundacao.md](file:///D:/Code/laravel/school-management/docs/plano/01-fundacao.md#L14); [05-documentos-e-acesso.md](file:///D:/Code/laravel/school-management/docs/plano/05-documentos-e-acesso.md#L17-L23) |

*\*Nota de consolidação (`C2-01`): `E7-F2-02` foi originalmente classificado como **Menor** na Fase 2, mas trata exatamente da mesma violação da regra "Toda FK tem índice" de `E6-F0-01`, `E6-F1-01`, `E8-F3-01` e `E8-F3-02` (e de `C-06`/`C-08b` na revisão anterior), sendo uniformizado como **Importante** nesta consolidação.*

#### Detalhamento de `C2-01` (FKs compostas sem índice na ordem)

| Origem | Tabela e local | FK composta | Índices existentes (inadequados para a FK) | Índice faltante |
| --- | --- | --- | --- | --- |
| `E6-F0-01` | `calendar_events` ([create:34-36](file:///D:/Code/laravel/school-management/database/migrations/2026_12_09_225842_create_calendar_events_table.php#L34-L36), [add_fks:18-24](file:///D:/Code/laravel/school-management/database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php#L18-L24)) | `['team_id', 'academic_year_id', 'classroom_id']` -> `classrooms` | `['team_id', 'academic_year_id', 'start_date']`, `['classroom_id']`, `['created_by']` | `['team_id', 'academic_year_id', 'classroom_id']` |
| `E6-F1-01` | `enrollments` ([create:42-45,52-55](file:///D:/Code/laravel/school-management/database/migrations/2026_12_14_000003_create_enrollments_table.php#L42-L55)) | `['team_id', 'academic_year_id', 'classroom_id']` -> `classrooms` | `['team_id', 'student_id', 'academic_year_id']`, `['team_id', 'classroom_id', 'status']` | `['team_id', 'academic_year_id', 'classroom_id']` |
| `E7-F2-02` | `timetable_entries` ([create:27-30,41-44](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000003_create_timetable_entries_table.php#L27-L44)) | `['team_id', 'classroom_id', 'timetable_id']` -> `classroom_timetables` | `unique(['timetable_id', 'weekday', 'lesson_slot_id'])`, `['team_id', 'lesson_slot_id']`, `['team_id', 'classroom_id', 'subject_id']` | `['team_id', 'classroom_id', 'timetable_id']` |
| `E8-F3-01` | `attendances` ([create:28-31,38-41](file:///D:/Code/laravel/school-management/database/migrations/2026_12_16_000001_create_attendances_table.php#L28-L41)) | `['team_id', 'classroom_id', 'enrollment_id']` -> `enrollments` | `['team_id', 'classroom_id', 'date']`, `['team_id', 'enrollment_id', 'date']`, `['team_id', 'classroom_id', 'subject_id']`, parciais por `enrollment_id` | `['team_id', 'classroom_id', 'enrollment_id']` |
| `E8-F3-02` | `assessment_results` ([create:25-32,38-41](file:///D:/Code/laravel/school-management/database/migrations/2026_12_16_000003_create_assessment_results_table.php#L25-L41)) | `['team_id', 'classroom_id', 'assessment_id']` -> `assessments` e `['team_id', 'classroom_id', 'enrollment_id']` -> `enrollments` | `unique(['assessment_id', 'enrollment_id'])`, `['team_id', 'enrollment_id']`, `['team_id', 'concept_id']` | `['team_id', 'classroom_id', 'assessment_id']` e `['team_id', 'classroom_id', 'enrollment_id']` |

---

### Menores

| ID | Origem | Resumo e evidência |
| --- | --- | --- |
| **C2-05** | `E6-F1-04`, `E8-F3-03` | **`EnrollmentFactory` usa `today()` em `enrolled_on`, gerando matrícula posterior às datas fixas de 2026 das demais factories.** Em [EnrollmentFactory.php:32](file:///D:/Code/laravel/school-management/database/factories/EnrollmentFactory.php#L32), `enrolled_on` usa `today()`, enquanto [AttendanceFactory.php:31](file:///D:/Code/laravel/school-management/database/factories/AttendanceFactory.php#L31) fixa `'2026-03-02'` e [AssessmentFactory.php:42-44](file:///D:/Code/laravel/school-management/database/factories/AssessmentFactory.php#L42-L44) usa `academic_periods.start_date` (`2026-02-02`), fazendo chamadas e avaliações padrão nascerem antes da matrícula. |
| **C2-06** | `E6-F1-05` | **`Student`, `Guardian` e `Enrollment` sem `@property` no PHPDoc e com casts mutáveis de data/hora.** Diferentemente de `AcademicPeriod` e `Classroom`, [Student.php:28,64](file:///D:/Code/laravel/school-management/app/Models/Student.php#L28-L67), [Guardian.php:24](file:///D:/Code/laravel/school-management/app/Models/Guardian.php#L24-L27) e [Enrollment.php:31,75-81](file:///D:/Code/laravel/school-management/app/Models/Enrollment.php#L31-L86) não trazem `@property` e usam `'date'`/`'datetime'` em vez de `'immutable_date'`/`'immutable_datetime'`. |
| **C2-07** | `E7-F2-03` | **`TimetableEntryFactory` colide no unique de `lesson_slots` ao criar duas entradas na mesma escola.** [TimetableEntryFactory.php:39-41](file:///D:/Code/laravel/school-management/database/factories/TimetableEntryFactory.php#L39-L41) chama `LessonSlot::factory()->create(['team_id' => ...])`, mas [LessonSlotFactory.php:24-25](file:///D:/Code/laravel/school-management/database/factories/LessonSlotFactory.php#L24-L25) fixa `shift = Shift::Morning` e `lesson_number = 1`, violando `lesson_slots_team_id_shift_lesson_number_unique` a partir do segundo registro na mesma escola. |
| **C2-08** | `E9-F4-01` | **`PeriodResultFactory` e `SubjectResultFactory` no estado `concept()` (e `conceptDraft()`) criam conceito em esquema diferente do da turma.** [PeriodResultFactory.php:51-59](file:///D:/Code/laravel/school-management/database/factories/PeriodResultFactory.php#L51-L59) e [SubjectResultFactory.php:42-50](file:///D:/Code/laravel/school-management/database/factories/SubjectResultFactory.php#L42-L50) criam um novo `GradingSchemeConcept` (e novo `GradingScheme` de conceito) desvinculado do `grading_scheme_id` da turma da matrícula (que na `definition()` nasce `numeric`). |
| **C2-09** | `E9-F4-03` | **Factories criam usuários autores/substitutos fora da escola do registro.** [PeriodResultFactory.php:57,71](file:///D:/Code/laravel/school-management/database/factories/PeriodResultFactory.php#L57-L71), [SubjectResultFactory.php:48](file:///D:/Code/laravel/school-management/database/factories/SubjectResultFactory.php#L48), [ClassroomPeriodClosureFactory.php:34](file:///D:/Code/laravel/school-management/database/factories/ClassroomPeriodClosureFactory.php#L34) e [EnrollmentPeriodRemarkFactory.php:35](file:///D:/Code/laravel/school-management/database/factories/EnrollmentPeriodRemarkFactory.php#L35) usam `User::factory()`, que por padrão (`UserFactory::afterCreating`) cria uma escola separada em vez de vincular o usuário a `$attributes['team_id']`. O mesmo padrão ocorre em [ClassroomTimetableFactory.php:31](file:///D:/Code/laravel/school-management/database/factories/ClassroomTimetableFactory.php#L31), [LessonExceptionFactory.php:36,57](file:///D:/Code/laravel/school-management/database/factories/LessonExceptionFactory.php#L36-L57), [AttendanceFactory.php:36](file:///D:/Code/laravel/school-management/database/factories/AttendanceFactory.php#L36), [AssessmentFactory.php:47](file:///D:/Code/laravel/school-management/database/factories/AssessmentFactory.php#L47), [AssessmentResultFactory.php:34](file:///D:/Code/laravel/school-management/database/factories/AssessmentResultFactory.php#L34) e [IssuedDocumentFactory.php:32](file:///D:/Code/laravel/school-management/database/factories/IssuedDocumentFactory.php#L32). |
| **C2-10** | `E9-F4-02` | **Ausência de testes de isolamento multi-tenant (`BelongsToTeam` / `CurrentTeam`) para 13 models das etapas 6 a 10.** [AcademicModelsIsolationTest.php:40,54](file:///D:/Code/laravel/school-management/tests/Feature/Tenancy/AcademicModelsIsolationTest.php#L40-L54) (assim como `StudentTest`, `EnrollmentTest` e `AuditLogConstraintsTest`) não cobre `Guardian`, `LessonSlot`, `ClassroomTimetable`, `TimetableEntry`, `LessonException`, `Attendance`, `Assessment`, `AssessmentResult`, `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult`, `EnrollmentPeriodRemark` e `IssuedDocument`. |

---

## Falsos Positivos / Itens Descartados

Nenhum achado **Crítico** ou **Importante** das Fases 0 a 5 foi descartado na reverificação desta Fase 6 — todos foram confirmados nos arquivos-fonte. Duas suspeitas levantadas no roteiro já haviam sido descartadas na Fase 5 e permanecem descartadas após conferência:

- **`enforceMorphMap` quebrando models de pacotes (`Passkey`, notificações):** descartado na Fase 5 (`passkeys` usa FK direta `user_id` sem relação polimórfica; notificações têm como único `Notifiable` o model `User`, mapeado em [AppServiceProvider.php:117](file:///D:/Code/laravel/school-management/app/Providers/AppServiceProvider.php#L117)).
- **Ausência de trigger append-only em `issued_documents`:** descartado na Fase 5 (a exigência de trigger append-only em [01-fundacao.md:60](file:///D:/Code/laravel/school-management/docs/plano/01-fundacao.md#L60) aplica-se a `audit_logs`; em [05-documentos-e-acesso.md:11](file:///D:/Code/laravel/school-management/docs/plano/05-documentos-e-acesso.md#L11), "reemitir com assinantes novos gera novo registro" é regra da Action).

---

## Problemas que só aparecem entre etapas (inclusive com as etapas 1 a 5)

### 1. Coerência de escola (`team_id`), ano (`academic_year_id`), turma (`classroom_id`) e disciplina (`subject_id`) ao longo das FKs

1. **Etapa 5 × Etapas 6, 7 e 8 (`C2-01` — FKs compostas sem índice na ordem):** cinco tabelas com FKs compostas introduzidas entre a etapa 5 (`2026_12_13_000005`) e a etapa 8 (`2026_12_16_000003`) não têm índices cobrindo as colunas da FK na ordem (`calendar_events`, `enrollments`, `timetable_entries`, `attendances`, `assessment_results`).
2. **Etapas 3 e 5 × Etapas 8, 9 e 10 (`academic_year_id` não travado pelo banco em `academic_period_id`):** `assessments` ([2026_12_16_000002:32-35](file:///D:/Code/laravel/school-management/database/migrations/2026_12_16_000002_create_assessments_table.php#L32-L35)), `period_results` ([2026_12_17_000001:41-44](file:///D:/Code/laravel/school-management/database/migrations/2026_12_17_000001_create_period_results_table.php#L41-L44)), `classroom_period_closures` ([2026_12_17_000002:27-30](file:///D:/Code/laravel/school-management/database/migrations/2026_12_17_000002_create_classroom_period_closures_table.php#L27-L30)), `enrollment_period_remarks` ([2026_12_17_000004:27-30](file:///D:/Code/laravel/school-management/database/migrations/2026_12_17_000004_create_enrollment_period_remarks_table.php#L27-L30)) e `issued_documents` ([2026_12_18_000002:39-42](file:///D:/Code/laravel/school-management/database/migrations/2026_12_18_000002_create_issued_documents_table.php#L39-L42)) apontam apenas para `academic_periods(team_id, id)`. O banco garante a mesma escola, mas não que o período pertence ao `academic_year_id` da turma/matrícula — responsabilidade já delegada às Actions em [04-avaliacao-e-fechamento.md:85,89](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md#L85-L89) e [05-documentos-e-acesso.md:10](file:///D:/Code/laravel/school-management/docs/plano/05-documentos-e-acesso.md#L10).
3. **Etapa 5 × Etapa 9 (`subject_id` em `period_results` e `subject_results` vs remoção em `classroom_subjects`):** diferente das etapas 7 e 8 (`timetable_entries`, `lesson_exceptions`, `attendances`, `assessments`), que referenciam `classroom_subjects(team_id, classroom_id, subject_id)`, `period_results` e `subject_results` referenciam `enrollments(team_id, id)` e `subjects(team_id, id)` separadamente. Isso gera dois riscos entre etapas:
   - [04-avaliacao-e-fechamento.md:85,89-91](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md#L85-L91) exige "disciplina da matriz da turma" apenas em "Avaliação e nota", omitindo essa menção em "Fechamento e resultado" (embora o mesmo valha para `period_results` importados/conceitos e `subject_results`).
   - [02-cadastros.md:59](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L59) lista que remover disciplina de `classroom_subjects` é bloqueado se houver "avaliação, atribuição, grade, chamada, exceção". Se houver apenas `period_results` (`imported`, `exempt` ou rascunho de conceito sem avaliação) ou `subject_results`, a FK de `period_results`/`subject_results` para `subjects` **não** impedirá o `DELETE` em `classroom_subjects` — a Action de remoção da disciplina da turma precisa checar essas duas tabelas também.
4. **Etapa 1 × Etapas 6 a 10 (`users` com `restrictOnDelete` e acesso por `team_members`):** todas as colunas de usuário das etapas 6–10 (`outcome_override_by`, `created_by`, `substitute_user_id`, `recorded_by`, `imported_by`, `closed_by`, `written_by`, `user_id` de auditoria, `issued_by`) apontam para `users(id)` com `restrictOnDelete`. A pertença do usuário ao team atual fica a cargo das Actions; em especial, se `E7-F2-01` não for corrigido no banco, um `substitute_user_id` gravado em aula `cancelled`/`extra` combinaria índice de acesso (`['team_id', 'substitute_user_id', 'date']`) com falha de regra de negócio na Policy futura.
5. **Etapa 6 × Etapas 8 e 9 (`C2-02` — `enrollments.status` × `left_on`):** o cálculo de frequência (Etapa 8) e a apuração de pendências de avaliação/fechamento (Etapas 8 e 9) dependem do intervalo `[enrolled_on, left_on]` da matrícula. Sem o CHECK `(status = 'active') = (left_on IS NULL)`, registros inconsistentes passam pelo banco e corrompem a janela de elegibilidade.

### 2. Dados que fechamento e documentos precisam

1. **Nenhuma tabela ou coluna estrutural faltante:** todas as informações exigidas para fechamento de período/ano ([04-avaliacao-e-fechamento.md](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md)), boletim, histórico e rota pública ([05-documentos-e-acesso.md](file:///D:/Code/laravel/school-management/docs/plano/05-documentos-e-acesso.md)) já estão modeladas no schema atual (`teams`, `school_signatories`, `students`, `guardians`, `academic_years`, `academic_periods`, `school_days`, `grade_levels`, `subjects`, `classroom_subjects`, `enrollments`, `classroom_timetables`, `timetable_entries`, `lesson_exceptions`, `attendances`, `grading_schemes`, `grading_scheme_concepts`, `assessments`, `assessment_results`, `period_results`, `classroom_period_closures`, `subject_results`, `enrollment_period_remarks`, `issued_documents`).
2. **Atenção na integração de `Troca de turma` (Etapa 6) × `Parecer` e `Escola anterior` (Etapas 9 e 10):** `enrollment_period_remarks` é ligado a `enrollment_id`, não a `student_id`, e `enrollments.origin_school_name` / `imported_attendance_*` ficam na matrícula em que o aluno ingressou. Como `Troca de turma` ([02-cadastros.md:69-70](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L69-L70)) prevê copiar `period_results` fechados (`carried_over`) para a matrícula ativa seguinte e somar frequência por aluno, a Action de geração de boletim (`issued_documents` aponta para um `enrollment_id`) precisará ler pareceres (`enrollment_period_remarks`) e `origin_school_name` ao longo de todas as matrículas do aluno no mesmo `academic_year_id` (ou `ChangeClassroom` deverá definir como `origin_school_name` e pareceres anteriores são expostos/migrados).

---

## Plano de Ação

### 1. Corrigir antes das Actions

1. **`C2-01` (`E6-F0-01`, `E6-F1-01`, `E7-F2-02`, `E8-F3-01`, `E8-F3-02`)** — Adicionar os 6 índices faltantes que cobrem as FKs compostas na ordem:
   - `calendar_events`: `index(['team_id', 'academic_year_id', 'classroom_id'])`
   - `enrollments`: `index(['team_id', 'academic_year_id', 'classroom_id'])`
   - `timetable_entries`: `index(['team_id', 'classroom_id', 'timetable_id'])`
   - `attendances`: `index(['team_id', 'classroom_id', 'enrollment_id'])`
   - `assessment_results`: `index(['team_id', 'classroom_id', 'assessment_id'])` e `index(['team_id', 'classroom_id', 'enrollment_id'])`
2. **`C2-02` (`E6-F1-02`)** — Adicionar `CHECK ((status = 'active') = (left_on IS NULL))` na migration de `enrollments` ([2026_12_14_000003_create_enrollments_table.php](file:///D:/Code/laravel/school-management/database/migrations/2026_12_14_000003_create_enrollments_table.php)).
3. **`C2-03` (`E7-F2-01`)** — Alterar `lesson_exceptions_substitute_check` para `(type = 'substituted') = (substitute_user_id IS NOT NULL)` ([2026_12_15_000004_create_lesson_exceptions_table.php:51](file:///D:/Code/laravel/school-management/database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php#L51)).
4. **`C2-04` (`E6-F1-03`)** — Adicionar `#[Hidden(['cpf', 'cpf_hash', 'birth_certificate_number', 'public_token'])]` em `Student` (e `#[Hidden(['phone', 'cpf'])]` em `Guardian`, já previsto nas notas).

### 2. Corrigir depois (junto às Actions, factories ou testes)

1. **`C2-05` (`E6-F1-04`, `E8-F3-03`)** — Alinhar `EnrollmentFactory` (`enrolled_on => '2026-02-02'`) às datas fixas de 2026 das demais factories.
2. **`C2-06` (`E6-F1-05`)** — Padronizar `@property` e casts `immutable_date` / `immutable_datetime` em `Student`, `Guardian` e `Enrollment`.
3. **`C2-07` (`E7-F2-03`)** — Ajustar `TimetableEntryFactory` / `LessonSlotFactory` para variar `lesson_number` quando múltiplos slots forem criados na mesma escola/turno.
4. **`C2-08` (`E9-F4-01`)** — Ajustar os estados `concept()` de `PeriodResultFactory` e `SubjectResultFactory` para usar conceito de um esquema de conceito vinculado à turma da matrícula.
5. **`C2-09` (`E9-F4-03` + etapas 7, 8 e 10)** — Associar os usuários autores/substitutos das factories à escola `$attributes['team_id']` (em vez de `User::factory()` avulso que cria outro team).
6. **Segurança de dependências (`composer security`, Fase 0)** — Avaliar e atualizar os 5 pacotes com 7 avisos reportados pelo `composer audit` (`egulias/email-validator`, `league/commonmark`, `nesbot/carbon`, `nette/utils`, `spomky-labs/pki-framework`).
7. **Testes faltando consolidados:**
   - **Isolamento multi-tenant (`C2-10` / `E9-F4-02`):** adicionar `Guardian`, `LessonSlot`, `ClassroomTimetable`, `TimetableEntry`, `LessonException`, `Attendance`, `Assessment`, `AssessmentResult`, `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult`, `EnrollmentPeriodRemark` e `IssuedDocument` a testes de isolamento com `CurrentTeam`.
   - **Etapa 6 (`EnrollmentTest` / `GuardianTest`):** CHECK `(status = 'active') = (left_on IS NULL)` e `restrictOnDelete` de `users` em `enrollments.outcome_override_by`.
   - **Etapa 7 (`TimetableConstraintsTest` / `TimetableFactoriesTest`):** CHECK `(type = 'substituted') = (substitute_user_id IS NOT NULL)` recusando substituto em `cancelled`/`extra`; `restrictOnDelete` de `classrooms` (`classroom_timetables`, `lesson_exceptions`) e de `users` (`created_by`, `substitute_user_id`); criação múltipla de `TimetableEntry` na mesma escola via factory.
   - **Etapa 8 (`AttendanceConstraintsTest`, `AssessmentConstraintsTest`, `AssessmentResultConstraintsTest`):** `attendances_status_check`, `attendances_lesson_number_check`, `assessments_type_check`, FK composta cross-team em `assessment_results`, e `restrictOnDelete` em `enrollments`, `classroom_subjects`, `academic_periods`, `grading_scheme_concepts` e `users` (`recorded_by`, `created_by`).
   - **Etapa 9 (`ResultConstraintsTest`):** FKs compostas cross-team (`subject_id`, `academic_period_id`, `concept_id`), `restrictOnDelete` (`enrollments`, `subjects`, `grading_scheme_concepts`, `classrooms`, `users`), `period_results_draft_check` recusando `closed_at = NULL` em `imported`/`exempt`/`carried_over`, e estados fechados de `concept()`/`carriedOver()`.
   - **Etapa 10 (`IssuedDocumentConstraintsTest`):** `issued_documents_type_check` e `restrictOnDelete` de `users` (`issued_by`).

### 3. Atualizar o plano ou as notas

1. **`C2-02` em [02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L64-L68):** registrar na seção "Matrícula" o CHECK `(status = 'active') = (left_on IS NULL)`.
2. **`C2-04` em [notas-de-implementacao.md:15](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md#L15):** enquanto não for resolvido (ou ao resolver), incluir `cpf_hash` e `public_token` de `Student` junto à menção dos campos cifrados em `#[Hidden]` (e remover a pendência assim que `C2-04` for aplicado).
3. **Coerência entre etapas em [02-cadastros.md:59,69-70](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md#L59-L70) e [04-avaliacao-e-fechamento.md:89-91](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md#L89-L91):**
   - Em `02-cadastros.md`: incluir `period_results` e `subject_results` na lista de bloqueios ao remover disciplina de `classroom_subjects`, e explicitar como `enrollment_period_remarks` e `origin_school_name` de matrícula anterior (`changed_classroom`) aparecem no boletim da matrícula ativa.
   - Em `04-avaliacao-e-fechamento.md` ("Actions: o que o banco não garante -> Fechamento e resultado"): incluir que a Action garante também "disciplina da matriz da turma" em `period_results` e `subject_results`.

---

## Arquivos Lidos na Fase 6

- [docs/revisao/prompt-revisao-etapas-6-10.md](file:///D:/Code/laravel/school-management/docs/revisao/prompt-revisao-etapas-6-10.md)
- [docs/plano/README.md](file:///D:/Code/laravel/school-management/docs/plano/README.md)
- [docs/plano/01-fundacao.md](file:///D:/Code/laravel/school-management/docs/plano/01-fundacao.md)
- [docs/plano/02-cadastros.md](file:///D:/Code/laravel/school-management/docs/plano/02-cadastros.md)
- [docs/plano/03-grade-e-frequencia.md](file:///D:/Code/laravel/school-management/docs/plano/03-grade-e-frequencia.md)
- [docs/plano/04-avaliacao-e-fechamento.md](file:///D:/Code/laravel/school-management/docs/plano/04-avaliacao-e-fechamento.md)
- [docs/plano/05-documentos-e-acesso.md](file:///D:/Code/laravel/school-management/docs/plano/05-documentos-e-acesso.md)
- [docs/notas-de-implementacao.md](file:///D:/Code/laravel/school-management/docs/notas-de-implementacao.md)
- [docs/database/schema.md](file:///D:/Code/laravel/school-management/docs/database/schema.md)
- [docs/revisao/consolidado.md](file:///D:/Code/laravel/school-management/docs/revisao/consolidado.md)
- [docs/revisao/etapas-6-10/fase-0.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-0.md)
- [docs/revisao/etapas-6-10/fase-1.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-1.md)
- [docs/revisao/etapas-6-10/fase-2.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-2.md)
- [docs/revisao/etapas-6-10/fase-3.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-3.md)
- [docs/revisao/etapas-6-10/fase-4.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-4.md)
- [docs/revisao/etapas-6-10/fase-5.md](file:///D:/Code/laravel/school-management/docs/revisao/etapas-6-10/fase-5.md)
- **Reverificação no código e análise transversal:**
  - `database/migrations/2026_01_27_000001_create_teams_table.php`
  - `database/migrations/2026_12_08_000002_create_school_signatories_table.php`
  - `database/migrations/2026_12_09_225842_create_calendar_events_table.php`
  - `database/migrations/2026_12_11_000002_create_grading_schemes_table.php`
  - `database/migrations/2026_12_13_000002_create_classrooms_table.php`
  - `database/migrations/2026_12_13_000003_create_classroom_subjects_table.php`
  - `database/migrations/2026_12_13_000005_add_classroom_foreign_keys_to_calendar_tables.php`
  - `database/migrations/2026_12_14_000001_create_students_table.php`
  - `database/migrations/2026_12_14_000002_create_guardians_table.php`
  - `database/migrations/2026_12_14_000003_create_enrollments_table.php`
  - `database/migrations/2026_12_15_000001_create_lesson_slots_table.php`
  - `database/migrations/2026_12_15_000002_create_classroom_timetables_table.php`
  - `database/migrations/2026_12_15_000003_create_timetable_entries_table.php`
  - `database/migrations/2026_12_15_000004_create_lesson_exceptions_table.php`
  - `database/migrations/2026_12_16_000001_create_attendances_table.php`
  - `database/migrations/2026_12_16_000002_create_assessments_table.php`
  - `database/migrations/2026_12_16_000003_create_assessment_results_table.php`
  - `database/migrations/2026_12_17_000001_create_period_results_table.php`
  - `database/migrations/2026_12_17_000002_create_classroom_period_closures_table.php`
  - `database/migrations/2026_12_17_000003_create_subject_results_table.php`
  - `database/migrations/2026_12_17_000004_create_enrollment_period_remarks_table.php`
  - `database/migrations/2026_12_18_000001_create_audit_logs_table.php`
  - `database/migrations/2026_12_18_000002_create_issued_documents_table.php`
  - `app/Models/Team.php`
  - `app/Models/Classroom.php`
  - `app/Models/Student.php`
  - `app/Models/Guardian.php`
  - `app/Models/Enrollment.php`
  - `app/Models/Attendance.php`
  - `app/Models/PeriodResult.php`
  - `app/Models/SubjectResult.php`
  - `app/Models/AuditLog.php`
  - `app/Models/IssuedDocument.php`
  - `app/Providers/AppServiceProvider.php`
  - `app/Support/VerificationCode.php`
  - `database/factories/EnrollmentFactory.php`
  - `database/factories/LessonSlotFactory.php`
  - `database/factories/ClassroomTimetableFactory.php`
  - `database/factories/TimetableEntryFactory.php`
  - `database/factories/LessonExceptionFactory.php`
  - `database/factories/AttendanceFactory.php`
  - `database/factories/AssessmentFactory.php`
  - `database/factories/AssessmentResultFactory.php`
  - `database/factories/PeriodResultFactory.php`
  - `database/factories/ClassroomPeriodClosureFactory.php`
  - `database/factories/SubjectResultFactory.php`
  - `database/factories/EnrollmentPeriodRemarkFactory.php`
  - `database/factories/IssuedDocumentFactory.php`
  - `database/factories/AuditLogFactory.php`
  - `tests/Feature/Tenancy/AcademicModelsIsolationTest.php`
