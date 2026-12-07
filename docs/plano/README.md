# Sistema de gestão escolar: plano (v4)

_Ensino Fundamental (4º ao 9º ano), Brasil. Plano dividido por domínio. Itens com **\[decidido\]** indicam decisões já fechadas._

## Mapa do plano

| Arquivo                        | Seções                                                                                                                                                |
| ------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| `README.md` (este)             | Decisões fechadas, Entidades, Ordem das migrations, Em aberto, regras de manutenção                                                                   |
| `01-fundacao.md`               | Stack, Ambiente de desenvolvimento, Adaptação do starter kit, Multi-tenancy, Papéis e permissões, Convenções, Auditoria, Privacidade (LGPD)           |
| `02-cadastros.md`              | Alunos e responsáveis, Período letivo e calendário, Séries e matriz curricular, Professores e turmas, Chave do aluno nas tabelas por turma, Matrícula |
| `03-grade-e-frequencia.md`     | Grade de horários, Frequência                                                                                                                         |
| `04-avaliacao-e-fechamento.md` | Esquema de avaliação, Avaliações e notas, Recuperação, Fechamento e resultado, Parecer descritivo                                                     |
| `05-documentos-e-acesso.md`    | Documentos oficiais, Acesso público (alunos/responsáveis)                                                                                             |

O estado do projeto (o que já foi feito e o próximo passo) fica em `docs/notas-de-implementacao.md`, fora do plano.

## Como manter este plano (regras para a IA)

O plano é dividido em arquivos para a IA consultar só o que precisa. Estas regras valem em todo chat deste projeto.

1. **Consultar sob demanda.** Antes de criar migration, model ou Action, ler o arquivo do domínio (ver "Mapa do plano"). Não decidir de memória.
2. **Avisar quando o plano precisar mudar.** Se uma decisão nova, uma descoberta ou uma correção alterar o que o plano diz, a IA avisa no fim da resposta, em um bloco próprio, e não altera nada em silêncio.
3. **Nunca devolver o arquivo completo do plano.** Devolver só o trecho certo, neste formato:

    > **Atualizar plano** em `docs/plano/<arquivo>.md`, seção "<título da seção>":
    >
    > - **Trocar** `<trecho antigo, o mínimo para localizar>` **por** `<trecho novo>`.
    > - **Acrescentar** `<texto novo>` depois de `<linha de referência>`.
    > - **Remover** `<trecho>`.

    Se a mudança atingir mais de metade da seção, devolver a seção inteira (título incluído) para substituir. Arquivo novo só quando uma seção nova não couber em nenhum existente.

4. **Mesma regra para os outros arquivos vivos:**
    - `docs/notas-de-implementacao.md`: avisar com "**Atualizar notas**", mesmo formato.
    - `.ai/guidelines/project.md`: avisar com "**Atualizar guidelines**" quando a mudança tocar algo que o resumo repete (convenções, invariantes, papéis, stack). O resumo nunca traz decisão que não esteja no plano.
5. **Onde cada coisa vive.** Decisão de negócio ou de arquitetura vai para o plano. Fato de ambiente, ferramenta ou comportamento do kit vai para as notas. Quando uma nota virar regra, sobe para o plano e sai das notas.
6. **Decisões marcadas [decidido] não se reabrem** sem pedido explícito. Se o código ou uma descoberta contradisser uma decisão, a IA aponta a divergência em vez de seguir em frente.
7. **Os arquivos do projeto no Claude são somente leitura para a IA.** Mudanças só existem depois de o usuário aplicá-las no repositório e atualizar o arquivo no projeto. Em caso de divergência entre o arquivo e o que o usuário disser no chat, vale o que o usuário disser, e a IA aponta a diferença.

## Decisões fechadas

1. **Isolamento entre escolas.** Decidido: validação por team em toda Action/Rule, unique `(team_id, id)` e FK composta nas tabelas sensíveis (`enrollments`, `attendances`, `assessment_results`), e teste de isolamento entre duas escolas.
2. **Team atual.** Derivado da rota, nunca de estado persistido no usuário (duas abas em escolas diferentes gravariam no team errado). O current\_team\_id serve só para redirecionar após o login, e a pertença ao team é validada no route binding. O `EnsureTeamMembership` do kit chama `switchTeam()` (grava `current_team_id`) a cada requisição: remover essa chamada.
3. **`school_days`.** Materializado: uma Action gera os dias úteis dentro dos períodos; o admin registra feriados, recessos e sábados letivos em `calendar_events`, e a Action `SyncSchoolDays` mantém `school_days` em sincronia (ver 11). Ao mudar as datas de um período, a Action faz merge (mantém as marcações do admin) e recusa a mudança que exclua dia com chamada.
4. **Responsável por disciplina.** Atribuição; senão regente; senão "sem professor", visível no painel de pendências. Cobre os anos iniciais (o regente atende tudo) e os finais (a atribuição é obrigatória).
5. **Conceito antes do fechamento.** Linha rascunho em `period_results` (`closed_at` nulo) que o professor edita; o fechamento a trava. Reabrir volta ao rascunho, mantendo o conceito.
6. **`pending` e `exempt`.** Adotar os dois: pending = aluno com período sem resultado; exempt = período dispensado, fora da média anual. Detalhes em "Fechamento e resultado".
7. **Reabertura e `carried_over`.** Ao fechar de novo um período, as cópias `carried_over` são atualizadas na mesma transação; a cópia nunca é editada diretamente.
8. **LGPD.** A escola é a controladora e o sistema, o operador: contrato simples (finalidades, segurança, devolução dos dados), encarregado indicado por cada escola e coleta mínima. Validar com advogado (ver "Privacidade").
9. **Grade de horários.** Incluída na v1 por pedido da escola piloto: só para turmas por aula, com aulas previstas calculadas na hora (sem materializar), versões por vigência e exceções em tabela própria. Detalhes em "Grade de horários". Decidido: um quadro de horários por turno.
10. **Convite para usuário sem conta.** Link enviado por e-mail: o convidado abre o link e define a senha (sem senha temporária, sem registro público). Decidido. Detalhes em "Adaptação do starter kit".
11. **Calendário.** `calendar_events` é a fonte editável (feriados, recessos, reuniões, eventos, sábados letivos, com `effect`); `school_days` continua materializado como resultado calculado, para o denominador e a pendência serem um `COUNT` indexado e para o histórico não mudar em silêncio. Detalhes em "Período letivo e calendário".

## Entidades

Team, SchoolSignatory, AcademicYear, AcademicPeriod, CalendarEvent, SchoolDay, GradeLevel, Classroom, ClassroomPeriodClosure, Subject, GradeLevelSubject, ClassroomSubject, Student, Guardian, Enrollment, TeachingAssignment, LessonSlot, ClassroomTimetable, TimetableEntry, LessonException, Attendance, GradingScheme, GradingSchemeConcept, Assessment, AssessmentResult, PeriodResult, SubjectResult, EnrollmentPeriodRemark, AuditLog, IssuedDocument.

Ano/série = `GradeLevel`. A nota é a linha de `AssessmentResult` (não há model `Grade`).

## Ordem das migrations

1. Kit adaptado (editar as migrations existentes `create_teams_table` e `add_current_team_id_to_users_table`, sem criar do zero): `teams` com colunas da escola e sem `is_personal`, `team_members.role` com `admin`/`teacher`, `users.is_super_admin`, `timestampsTz()`.
2. `grade_levels` + seed, `school_signatories`.
3. `academic_years`, `academic_periods`, `calendar_events`, `school_days` (`calendar_events` antes, por causa da FK de `school_days.calendar_event_id`).
4. `subjects`, `grading_schemes`, `grading_scheme_concepts`.
5. `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`.
6. `students`, `guardians`, `enrollments`.
7. `lesson_slots`, `classroom_timetables`, `timetable_entries`, `lesson_exceptions`.
8. `attendances`, `assessments`, `assessment_results`.
9. `period_results`, `classroom_period_closures`, `subject_results`, `enrollment_period_remarks`.
10. `audit_logs`, `issued_documents`.

## Em aberto

- Fluxo de convite por link (decidido): falta desenhar expiração, reenvio e convite para usuário que já tem conta. Desenhar junto com o fluxo do super\_admin.
- Remoção do `owner`: confirmar que nenhuma tela do kit (teams/settings) depende dele antes de apagar o case.
- Esquema padrão no ano letivo (pré-preencher turmas): futuro.
- "Entrar como" para o super\_admin: futuro.
- Soma de pontos por período (prova 6 + trabalho 4): validar com uma escola real; o ponto de extensão é `assessments.max_score`.
- Horário diferente em algum dia da semana (ex.: sexta mais curta): confirmar com a escola piloto; exigiria weekday opcional em lesson\_slots.
- Copiar a grade do ano anterior e trocar aulas entre professores: futuro.
