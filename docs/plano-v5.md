# Sistema de gestão escolar: plano revisado (v5)

*Ensino Fundamental (4º ao 9º ano), Brasil. Consolida a v3 com a inspeção do starter kit (branch `teams`) e inclui a grade de horários na v1. Itens com **\[decidido\]** indicam decisões já fechadas.*

## Stack

- Laravel 13 + PostgreSQL 18, Inertia + React/TS, Tailwind + shadcn/ui.
- Base: `laravel/react-starter-kit`, **branch `teams`** (a `main` não tem teams), inspecionada no commit `e3eebe8`. Ver "Adaptação do starter kit".
- Adaptar o kit: papéis `admin`/`teacher`, sem team pessoal e sem registro público.

## Decisões fechadas

1. **Isolamento entre escolas.** Decidido: validação por team em toda Action/Rule, unique `(team_id, id)` e FK composta nas tabelas sensíveis (`enrollments`, `attendances`, `assessment_results`), e teste de isolamento entre duas escolas.
2. **Team atual.** Derivado da rota, nunca de estado persistido no usuário (duas abas em escolas diferentes gravariam no team errado). O current\_team\_id serve só para redirecionar após o login, e a pertença ao team é validada no route binding. O `EnsureTeamMembership` do kit chama `switchTeam()` (grava `current_team_id`) a cada requisição: remover essa chamada.
3. **`school_days`.** Materializado: uma Action gera os dias úteis dentro dos períodos; o admin marca os não letivos. Ao mudar as datas de um período, a Action faz merge (mantém as marcações do admin) e recusa a mudança que exclua dia com chamada.
4. **Responsável por disciplina.** Atribuição; senão regente; senão "sem professor", visível no painel de pendências. Cobre os anos iniciais (o regente atende tudo) e os finais (a atribuição é obrigatória).
5. **Conceito antes do fechamento.** Linha rascunho em `period_results` (`closed_at` nulo) que o professor edita; o fechamento a trava. Reabrir volta ao rascunho, mantendo o conceito.
6. **`pending` e `exempt`.** Adotar os dois: pending = aluno com período sem resultado; exempt = período dispensado, fora da média anual. Detalhes em "Fechamento e resultado".
7. **Reabertura e `carried_over`.** Ao fechar de novo um período, as cópias `carried_over` são atualizadas na mesma transação; a cópia nunca é editada diretamente.
8. **LGPD.** A escola é a controladora e o sistema, o operador: contrato simples (finalidades, segurança, devolução dos dados), encarregado indicado por cada escola e coleta mínima. Validar com advogado (ver "Privacidade").
9. **Grade de horários.** Incluída na v1 por pedido da escola piloto: só para turmas por aula, com aulas previstas calculadas na hora (sem materializar), versões por vigência e exceções em tabela própria. Detalhes em "Grade de horários". Decidido: um quadro de horários por turno.

## Adaptação do starter kit

Achados da inspeção (branch `teams`, Laravel 13, PHP 8.3). Tabelas do kit: `teams` (name, slug, is_personal, soft deletes), `team_members` (team, user, role), `team_invitations` (code, team, email, role, invited_by, expires_at, accepted_at) e `users.current_team_id`. Também vem com Fortify, passkeys e 2FA.

- **Papéis.** `TeamRole` tem `owner`/`admin`/`member`. Trocar por `admin`/`teacher`, remover `owner` e `assignable()`, e reescrever `TeamPermission` (hoje inclui `DeleteTeam`, que não faz sentido para a escola; criar e remover escola é do super\_admin).
- **Team pessoal.** Remover `is_personal`, a criação em `CreateNewUser`, `personalTeam()` e o fallback em `RedirectsToCurrentTeam`. Revisar `fallbackTeam()`.
- **Registro público.** Desligar o registro do Fortify (rota e view `auth/register`).
- **Convites.** `accept` exige usuário autenticado, então convidado sem conta não entra com o registro desligado. Criar o fluxo "aceitar convite e definir senha", validando o `code` e o e-mail do convite. Validade padrão do kit: 3 dias.
- **Team atual.** Tirar o `switchTeam()` de `EnsureTeamMembership` (decisão 2). `SetTeamUrlDefaults` pode continuar usando `currentTeam` só como padrão de URL. O middleware resolve o team por `current_team` ou `team`: o `CurrentTeam` singleton deve cobrir os dois parâmetros.
- **Slug.** `Team::boot` regenera o slug quando o nome muda, o que quebra as URLs `/{slug}/...`. Congelar: gerar só na criação; trocar de slug passa a ser ação explícita do admin.
- **Exclusão.** `Team` tem soft delete e `team_members` usa `cascadeOnDelete`. Bloquear a exclusão da escola com dados escolares (`restrictOnDelete`), em linha com as convenções.
- **Super\_admin.** Rotas próprias, fora do prefixo `{current_team}` e sem o middleware de pertença. O `EnsureTeamMembership` não deve deixar o super\_admin passar por membro.

## Multi-tenancy

- Team = escola (sem tabela `schools`). Usa o team do starter kit, sem lib de tenancy (o vínculo usuário-escola e os convites já existem: `team_members` e `team_invitations`); jobs e comandos recebem o team por um CurrentTeam singleton + job middleware. A UI exibe "Escola".
- Todo registro escolar tem `team_id` (global scope). Exceção: `grade_levels` (global).
- Trait `BelongsToTeam`: preenche `team_id` ao criar e lança exceção se não houver team. Nunca consulta sem escopo.
- Global scope exige team explícito em jobs, comandos, seeders e PDFs gerados em fila.
- Todo índice de consulta em tabela escolar começa por `team_id`. Toda FK tem índice (o Postgres não cria sozinho).
- Dados da escola em colunas de `teams`: name, `slug` (já existe; congelado, ver "Adaptação do starter kit"), `inep_code` (unique, nullable), cnpj, maintainer\_name, endereço (street, number, district, city, state, zip\_code), phone, email, authorization\_act (texto livre), logo\_path.
- `school_signatories` (team, position, name, registration\_number, is\_active). Sem coluna `role`, que conflitaria com o papel do team. Os PDFs usam os ativos no momento da emissão; o snapshot fica em `issued_documents`.

## Papéis e permissões

- **super\_admin:** flag global em `users`, fora de qualquer team, com rotas próprias (sem escopo de team). Cria escolas e convida o primeiro admin. Sem acesso a dados escolares na v1 ("entrar como" com `audit_logs`: futuro). Suas ações também são auditadas.
- **Entrada no sistema:** registro público desligado. Usuários entram por convite; escolas são criadas pelo super\_admin.
- **admin / teacher:** papel por team (tabela `team_members`, model `Membership`, enum `TeamRole`); o mesmo usuário pode ter papéis diferentes em escolas diferentes.
- **admin:** tudo na escola (cadastros, matrículas, fechamento de período e ano, reabertura, sobrescrita de resultado, grade de horários e exceções de aula).
- **teacher:** lança notas, chamada e parecer nas suas turmas. Vê os alunos delas sem CPF e documentos, a própria grade e as aulas do dia. Vê nome, parentesco e telefone do responsável como contato de emergência **\[decidido\]**.
- `homeroom_teacher_id` e `teaching_assignments.user_id` aceitam usuário com papel teacher **ou admin** naquele team **\[decidido\]**, para permitir diretor-regente em escola pequena (Action + Rule).
- Remover ou rebaixar um membro com atribuições ativas no ano aberto é bloqueado até reatribuir.
- Sem papéis student/guardian (ver "Acesso público").

## Entidades

Team, SchoolSignatory, AcademicYear, AcademicPeriod, SchoolDay, GradeLevel, Classroom, ClassroomPeriodClosure, Subject, GradeLevelSubject, ClassroomSubject, Student, Guardian, Enrollment, TeachingAssignment, LessonSlot, ClassroomTimetable, TimetableEntry, LessonException, Attendance, GradingScheme, GradingSchemeConcept, Assessment, AssessmentResult, PeriodResult, SubjectResult, EnrollmentPeriodRemark, AuditLog, IssuedDocument.

Ano/série = `GradeLevel`. A nota é a linha de `AssessmentResult` (não há model `Grade`).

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
- `school_days` materializado (team, academic\_year, `classroom_id` nullable, date, `is_instructional`, description, follows\_weekday). Nulo em `classroom_id` = escola toda; a exceção por turma (excursão, obra) é uma linha com `classroom_id`. Unique parcial por `(team_id, academic_year_id, date)` quando `classroom_id` é nulo, e por `(classroom_id, date)` quando não é. Em sábado letivo ou reposição de feriado, follows\_weekday indica qual dia da semana a grade segue e é obrigatório quando o dia da semana da data não tem grade (turmas por aula).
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

## Esquema de avaliação

- `grading_schemes`: catálogo por team. Campos: type (numeric | concept), `scale_min`, `scale_max`, `passing_score`, averaging\_method (arithmetic | weighted), annual\_method (simple\_average | weighted\_average), decimal\_places (0 a 2, padrão 1), minimum\_attendance\_percentage (padrão 75), justified\_absences\_count\_as\_absence, period\_recovery\_enabled, final\_recovery\_enabled, period\_recovery\_method e final\_recovery\_method (replace\_if\_higher | average | replace; enum `RecoveryMethod`).
- `points_sum` fica fora do enum até existir escola que precise.
- `grading_scheme_concepts` (scheme, name, position, `is_passing_threshold`). A aprovação compara a posição do conceito com a do limiar. Sem FK circular.
- CHECKs: numérico exige escala e `passing_score`; conceito exige conceitos.
- Cada turma aponta para um esquema. Mudar o sistema de notas = esquema novo para turmas novas.
- Campos de tipo, escala e conceitos travam na primeira avaliação lançada em qualquer turma que usa o esquema; o restante, no primeiro fechamento. Para mudar: duplicar e ajustar.
- Conceito: o professor escolhe o conceito do período (rascunho em `period_results`, `closed_at` nulo) e do ano. `annual_method` e métodos de recuperação só valem para numérico.

## Avaliações e notas

- `assessments` (team, classroom, subject, academic\_period, date, weight > 0, type regular | period\_recovery | final\_recovery, created\_by). A `date` deve estar dentro do período. Só `regular` entra na média.
- `assessment_results` (team, assessment, enrollment, score OU concept, `excused`, recorded\_by). Unique `(assessment_id, enrollment_id)`. CHECK impede `score` e `concept_id` juntos. Índice em `enrollment_id`.
- `excused` (dispensado, segunda chamada, matrícula tardia) sai da média e da pendência. Substitui o "lança 0" nesses casos.
- Pendência de nota = aluno matriculado na data da avaliação, sem linha ou com `score` nulo, e não `excused`. Linhas não são pré-criadas. O período não fecha com pendência.
- Valores em `decimal(5,2)`, entrada limitada a 2 casas e validada contra a escala do esquema.
- Cálculo exato com `brick/math` (nunca `float`). Arredonda só nos resultados (período e ano), meio para cima (6,95 vira 7,0 com 1 casa). A comparação com a mínima usa o valor arredondado.
- Um único calculador puro (`PeriodAverageCalculator`) serve à prévia, à elegibilidade da recuperação e ao fechamento.

## Recuperação

- Período e final são independentes (pode ter as duas, uma ou nenhuma).
- Unique parcial: uma recuperação de período por `(classroom, subject, period)` e uma final por `(classroom, subject)`. CHECK `(type = 'final_recovery') = (academic_period_id IS NULL)`. Não pode ser criada com a flag desligada.
- Só para quem está abaixo da mínima (validado na Action de lançamento). Pendência de recuperação só vale para alunos elegíveis.
- Se uma nota corrigida deixar o aluno inelegível, a recuperação já lançada é ignorada com aviso, não apagada.
- Cascata: recuperação do período sobre a média do período; média anual usa os períodos já recuperados; recuperação final, por disciplina, sobre a média anual de quem ainda está abaixo da mínima.

## Fechamento e resultado

- Fechamento por turma: `classroom_period_closures` (classroom, academic\_period, closed\_at, closed\_by), unique `(classroom_id, academic_period_id)`. `classrooms.closed_at` e `closed_by` para o ano. Só o admin fecha e reabre.
- Fechar o período roda síncrono, em transação com `lockForUpdate` na turma. As Actions de lançamento checam o fechamento na mesma transação. Antes de confirmar, a tela mostra uma prévia (ex.: "12 aprovados, 3 reprovados, 2 pendentes").
- Bloqueiam o período: nota pendente, chamada pendente (dia letivo ou aula prevista sem chamada) e recuperação pendente de elegível.
- Fechar o período grava `period_results` (média, recuperação, nota final ou conceito) com `source = calculated`.
- O ano só fecha com todos os períodos fechados. Fechar o ano grava `subject_results` (enrollment, subject, annual\_average, final\_recovery\_score, final\_score ou concept\_id) e congela `final_attendance_percentage`, `outcome` e `failure_reason`.
- Só a matrícula `active` entra no fechamento (a última, em caso de troca de turma, consolidando os `carried_over`). dropped, transferred e changed\_classroom ficam com `outcome` nulo.
- **`pending`:** depois do fechamento, é o aluno com algum período sem resultado (calculado, importado, copiado ou dispensado). Não trava a turma, mas o aluno não gera histórico até o admin resolver (importar, dispensar ou recalcular só ele).
- **`exempt`:** `period_results.source = exempt`, para matrícula tardia. Sai da média anual, que usa só os períodos com resultado, mantendo os pesos relativos.
- Aprovado = frequência ≥ mínimo (comparação bruta) E todas as disciplinas que contam para aprovação ≥ mínima. Sem dependência/progressão parcial. `failure_reason` (attendance | grades | both) para o boletim e o histórico.
- Sobrescrita pelo admin: motivo obrigatório (`outcome_override_reason`, `_by`, `_at`, os três juntos ou nenhum). O `calculated_outcome` é preservado; `outcome` é o efetivo. Não há conselho de classe.
- **Reabrir período** (admin, com o ano aberto): descarta os `calculated`, mantém `imported`, `carried_over` e `exempt`, e recalcula ao fechar de novo. Enquanto reaberto, o período some do boletim e da rota pública. Auditado.
- **Reabrir ano:** descarta `subject_results`, `outcome` e a sobrescrita (pede confirmação; snapshot do que foi descartado em `audit_logs`).
- Constraints: unique `(enrollment_id, subject_id, academic_period_id)` em `period_results`; unique `(enrollment_id, subject_id)` em `subject_results`; CHECK de `score` XOR `concept_id`; `origin_school_name` obrigatório quando houver `imported`.
- Painel de pendências por professor e disciplina (notas e chamadas), incluindo disciplinas "sem professor".

## Parecer descritivo

- `enrollment_period_remarks` (enrollment, período, text, written\_by). Unique `(enrollment_id, academic_period_id)`: um parecer geral por aluno e período, escrito pelo regente.
- Opcional, não bloqueia fechamento, não aparece na rota pública. Editável até o fechamento do período; sai no boletim das turmas de anos iniciais (early) **\[decidido\]**.

## Auditoria

- `audit_logs` (team, user\_id nullable, ip, auditable\_type/id com `morphMap`, ação, `before`/`after` em `jsonb`, quando). Tabela append-only (sem UPDATE/DELETE para a role da aplicação, ou trigger).
- Eventos: sobrescrita do resultado, reabrir período, reabrir ano, editar nota em período reaberto, alterar chamada passada, troca de papel ou remoção de membro, alteração de CPF e dados do aluno, regeneração do `public_token`, emissão de documento, mudança de esquema, nova versão da grade, cancelamento ou substituição de aula e ações do super\_admin.

## Documentos oficiais

- v1: boletim (por período e anual) e histórico escolar em PDF, gerados de `subject_results`, `period_results`, frequência, cadastros de aluno/responsáveis/escola e assinantes ativos.
- `issued_documents` (team, student/enrollment, tipo, issued\_by, issued\_at, snapshot `jsonb` da escola e dos assinantes, código de verificação). Cada emissão deixa rastro; reemitir com assinantes novos gera novo registro.
- O histórico é bloqueado para aluno com `pending`. Linhas `imported` saem marcadas como procedência de escola anterior.
- PDF síncrono para um aluno; fila só para lote da turma (com `team_id` explícito). Logo e PDFs em disco privado.
- Fora da v1: anos anteriores ao sistema, exportação Educacenso/INEP.

## Acesso público (alunos/responsáveis)

- Cartão impresso com QR → rota pública somente leitura via `students.public_token` (UUID v4, regenerável, regeneração auditada).
- Fora do escopo de team: `withoutGlobalScopes()` explícito, Resource com campos whitelisted, throttle por IP, sem listagem nem busca.
- Cabeçalhos: `Referrer-Policy: no-referrer`, `Cache-Control: no-store`, `X-Robots-Tag: noindex`. Token inválido e aluno com soft delete retornam o mesmo 404.
- Mostra só o ano letivo da matrícula ativa mais recente, com `period_results` de períodos fechados da turma dele, com identificação mínima (primeiro nome + turma). Sem parecer.

## Privacidade (LGPD)

- Dados de crianças e adolescentes: base legal, finalidade e retenção definidas. O histórico é de guarda permanente, o que limita pedidos de eliminação.
- Cada escola indica o seu encarregado (DPO); um contrato simples liga a escola (controladora) ao sistema (operador). Validar com advogado antes do lançamento.
- Backups cifrados; `APP_KEY` guardada à parte.

## Convenções

- Código e banco em inglês; UI e termos do domínio em PT-BR.
- Autorização: Policies + escopo por team. Regras de negócio em Actions/Services, fora de controllers.
- PK `bigint` + `public_token` onde há exposição externa.
- `timestampsTz()` (o `timestamps()` do Laravel no Postgres é sem fuso).
- Enums: `string` + CHECK, com PHP backed enum, no lugar do `enum()` do Laravel.
- Dados acadêmicos com `restrictOnDelete`; quem sai do team não apaga `recorded_by` nem `written_by`.
- `Model::shouldBeStrict()` em desenvolvimento. `down()` em toda migration.

## Ordem das migrations

1. Kit adaptado (editar as migrations existentes `create_teams_table` e `add_current_team_id_to_users_table`, sem criar do zero): `teams` com colunas da escola e sem `is_personal`, `team_members.role` com `admin`/`teacher`, `users.is_super_admin`, `timestampsTz()`.
2. `grade_levels` + seed, `school_signatories`.
3. `academic_years`, `academic_periods`, `school_days`.
4. `subjects`, `grading_schemes`, `grading_scheme_concepts`.
5. `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`.
6. `students`, `guardians`, `enrollments`.
7. `lesson_slots`, `classroom_timetables`, `timetable_entries`, `lesson_exceptions`.
8. `attendances`, `assessments`, `assessment_results`.
9. `period_results`, `classroom_period_closures`, `subject_results`, `enrollment_period_remarks`.
10. `audit_logs`, `issued_documents`.

## Em aberto

- Fluxo de convite para usuário novo (aceitar e definir senha): desenhar junto com a etapa 1.
- Remoção do `owner`: confirmar que nenhuma tela do kit (teams/settings) depende dele antes de apagar o case.
- Esquema padrão no ano letivo (pré-preencher turmas): futuro.
- "Entrar como" para o super\_admin: futuro.
- Soma de pontos por período (prova 6 + trabalho 4): validar com uma escola real; o ponto de extensão é `assessments.max_score`.
- Horário diferente em algum dia da semana (ex.: sexta mais curta): confirmar com a escola piloto; exigiria weekday opcional em lesson\_slots.
- Copiar a grade do ano anterior e trocar aulas entre professores: futuro.

## Estado atual

- Projeto criado (Laravel 13.44, PHP 8.5, PostgreSQL 18). Banco `pgsql` (também nos testes, em banco separado) e extensões `unaccent`, `pg_trgm` e `btree_gist` habilitadas por migration.
- **Etapa 1 das migrations concluída.** `teams` com as colunas da escola (sem `is_personal`, `timestampsTz`), `team_members` e `team_invitations` com CHECK de papel (`admin`, `teacher`) e índices nas FKs, `users.is_super_admin`.
- **Kit adaptado** (ver "Adaptação do starter kit"): papéis `admin`/`teacher`, sem team pessoal, registro público desligado, team atual resolvido pela rota e nunca gravado pelo middleware, slug congelado, último admin protegido contra remoção e rebaixamento, `TeamPolicy` com criação só para super_admin e saída/exclusão bloqueadas.
- **Testes em Pest adaptados:** 85 passando, incluindo a garantia de que o team da rota não altera `current_team_id`.
- **Pendências herdadas do kit:** código morto de criar, excluir e sair de escola (rotas, controller e telas); rótulos em PT-BR (hoje "Admin"/"Teacher"); fluxo de aceitar convite e definir senha para usuário sem conta.
- Próximo passo: fluxo do super_admin (rotas próprias fora de `{current_team}`, `EnsureSuperAdmin`, criar escola e convidar o primeiro admin, aceitar convite com definição de senha, comando para marcar o primeiro super_admin e limpeza do código morto). Depois, etapa 2 das migrations (`grade_levels` + seed e `school_signatories`).
