# Sistema de gestão escolar: plano (v6)

Ensino Fundamental (4º ao 9º ano), Brasil. Plano dividido por domínio. **Tudo no plano é decisão fechada, exceto o que estiver em "Em aberto".**

## Arquivos

| Arquivo | Assunto | Models |
|---|---|---|
| `01-fundacao.md` | stack, estrutura do código, multi-tenancy, papéis, convenções, auditoria, LGPD | `Team`, `Membership`, `TeamInvitation`, `SchoolSignatory`, `AuditLog` |
| `02-cadastros.md` | alunos, calendário, séries e matriz, turmas, matrícula | `Student`, `Guardian`, `AcademicYear`, `AcademicPeriod`, `CalendarEvent`, `SchoolDay`, `GradeLevel`, `Subject`, `GradeLevelSubject`, `Classroom`, `ClassroomSubject`, `TeachingAssignment`, `Enrollment` |
| `03-grade-e-frequencia.md` | grade de horários, chamada, frequência | `LessonSlot`, `ClassroomTimetable`, `TimetableEntry`, `LessonException`, `Attendance` |
| `04-avaliacao-e-fechamento.md` | esquema de avaliação, notas, recuperação, fechamento, parecer | `GradingScheme`, `GradingSchemeConcept`, `Assessment`, `AssessmentResult`, `PeriodResult`, `ClassroomPeriodClosure`, `SubjectResult`, `EnrollmentPeriodRemark` |
| `05-documentos-e-acesso.md` | boletim, histórico, rota pública | `IssuedDocument` |

- `../notas-de-implementacao.md`: estado do projeto, ambiente, descobertas.
- `../ideias-v1.md`: ideias candidatas, ainda fora do plano.
- `../database/schema.md`: colunas, FKs e índices (gerado por `composer db:schema`). Não mostra CHECKs nem o `WHERE` dos índices parciais; para isso valem os arquivos do plano.

## Regras para a IA

1. Antes de criar migration, model ou Action, usar o arquivo do domínio. Se ele não estiver no contexto, pedi-lo antes de propor schema; não decidir de memória.
2. Decisões do plano não se reabrem sem pedido explícito. Se o código ou uma descoberta contradisser o plano, apontar a divergência.
3. Onde cada coisa vive: decisão de negócio ou arquitetura no plano; fato de ambiente, ferramenta ou comportamento do kit nas notas. Nota que vira regra sobe para o plano. Cada regra e cada item em aberto ficam em um lugar só. O `.ai/guidelines/project.md` só resume o plano, nunca traz decisão nova.

## Glossário

| Termo | No código |
|---|---|
| Escola | `Team` |
| Ano ou série ("4º ano") | `GradeLevel` |
| Ano letivo | `AcademicYear` |
| Período (bimestre etc.) | `AcademicPeriod` |
| Turma | `Classroom` |
| Regente | `classrooms.homeroom_teacher_id` |
| Disciplina | `Subject` |
| Matriz | `GradeLevelSubject` (modelo da série), `ClassroomSubject` (da turma) |
| Matrícula | `Enrollment` |
| Número de matrícula | `students.registration_number` |
| Grade (de horários) | `ClassroomTimetable`; nunca significa nota nem série |
| Nota | linha de `AssessmentResult` (não há model `Grade`) |
| Parecer | `EnrollmentPeriodRemark` |
| Ano aberto ou fechado | `classrooms.closed_at` nulo ou preenchido (`academic_years` não tem fechamento) |

## Ordem das migrations

Falta a etapa 10, a última: `audit_logs`, `issued_documents`.

## Em aberto

**Fundação**
- Validade do convite: 3 dias (padrão do kit). Confirmar com o uso real.
- "Entrar como" para o super_admin: futuro.
- Excluir ou arquivar escola (super_admin): não implementado. Definir quando for necessário, já que a escola com dados escolares não pode ser apagada (`restrictOnDelete`).
- Professor continua vendo e-mails dos membros em `settings/teams/{team}`?
- Etapa 10, `audit_logs`: `team_id` pode ser nulo? O model usa `BelongsToTeam`? Append-only por trigger ou por permissão?

**Cadastros**
- Esquema padrão no ano letivo (pré-preencher turmas): futuro.
- Evento `instructional` sem `follows_weekday`: exige `start_date = end_date`? Precisa cair dentro de um período?
- Chave do HMAC do `cpf_hash`: `APP_KEY` (trocá-la invalida os hashes) ou chave própria?
- Os uniques de `cpf_hash` e `registration_number` devem ignorar aluno com soft delete?

**Grade**
- Horário diferente em algum dia da semana (ex.: sexta mais curta): confirmar com a escola piloto; exigiria weekday opcional em `lesson_slots`.

**Avaliação e fechamento**
- Soma de pontos por período (prova 6 + trabalho 4): validar com escola real. `points_sum` fica fora de `averaging_method` até lá; ponto de extensão: `assessments.max_score`.
- `excused` aceita `score` ou `concept_id`? O banco aceita.
- `failure_reason` quando o admin sobrescreve `failed` para `approved`: mantém ou zera?
- Reabrir o ano descarta `subject_results` e apaga o conceito anual escolhido pelo professor. Alternativa: conceito volta a rascunho (`closed_at` nulo).

**Documentos**
- Frequência: casas decimais na exibição, e se `final_attendance_percentage` é gravado já truncado para baixo.
- Bibliotecas de PDF e de QR Code.
- Haverá rota pública para conferir o código de verificação?
