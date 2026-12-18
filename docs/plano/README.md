# Sistema de gestão escolar: plano (v5)

Ensino Fundamental (4º ao 9º ano), Brasil. Plano dividido por domínio. **Tudo no plano é decisão fechada, exceto o que estiver em "Em aberto".**

## Arquivos

- `01-fundacao.md`: stack, adaptação do kit, multi-tenancy, papéis, convenções, auditoria, LGPD.
- `02-cadastros.md`: alunos, responsáveis, ano letivo, calendário, séries e matriz, turmas, matrícula.
- `03-grade-e-frequencia.md`: grade de horários, frequência.
- `04-avaliacao-e-fechamento.md`: esquema de avaliação, notas, recuperação, fechamento, parecer.
- `05-documentos-e-acesso.md`: boletim, histórico, rota pública.
- `../notas-de-implementacao.md`: estado do projeto, ambiente, descobertas.
- `../ideias-v1.md`: ideias candidatas, ainda fora do plano.

## Regras para a IA

1. Antes de criar migration, model ou Action, usar o arquivo do domínio. Se ele não estiver no contexto, pedi-lo antes de propor schema; não decidir de memória.
2. Decisões do plano não se reabrem sem pedido explícito. Se o código ou uma descoberta contradisser o plano, apontar a divergência.
3. Se algo exigir mudar o plano, as notas ou `.ai/guidelines/project.md`, avisar no fim da resposta, em bloco "Atualizar plano" / "Atualizar notas" / "Atualizar guidelines", com arquivo, seção e **Trocar** / **Acrescentar** / **Remover**. Nunca devolver o arquivo inteiro (a seção inteira só se a mudança passar de metade dela). Nada muda em silêncio.
4. Onde cada coisa vive: decisão de negócio ou arquitetura no plano; fato de ambiente, ferramenta ou comportamento do kit nas notas. Nota que vira regra sobe para o plano. O `project.md` só resume o plano, nunca traz decisão nova.
5. Os arquivos do projeto no Claude são somente leitura para a IA e só valem depois de o usuário aplicá-los no repositório. Em divergência, vale o que o usuário disser no chat, e a IA aponta a diferença.
6. Ao criar ou alterar arquivos, terminar a resposta com a lista "Onde colocar": o caminho de cada arquivo a partir da raiz, indicando se é novo ou substitui um existente.
7. Uma etapa só termina quando o usuário confirma o `composer test` verde. Nesse momento, avisar para abrir um chat novo e entregar: os blocos "Atualizar" pendentes, os arquivos a atualizar ou anexar no projeto e o texto de abertura do próximo chat, pronto para colar, com o próximo passo e as pendências que o afetam.
8. Antes de qualquer tarefa, avaliar se o nível médio de esforço basta (regras que cruzam vários arquivos do plano, cálculos com muitas combinações, concorrência ou integridade difícil, refatorações grandes). O padrão do usuário é o modelo Sonnet 5.5 no nível Médio; os níveis são Baixo, Médio, Alto, Extra e Máx. Se o modelo da conversa for outro, avisar. Se houver dúvida sobre o nível em uso, perguntar antes de avaliar. Se o Médio bastar, começar a resposta com "Nível médio basta." e seguir. Se não bastar, a resposta inteira é só o aviso: o menor nível que resolve (Alto, Extra ou Máx) e o motivo em uma frase, sem executar nada. Recomendar Máx só quando Extra não bastar, por consumir 5× ou mais do limite de uso. Se o usuário responder "prossiga assim mesmo", executar no nível atual.

## Convenção de nomes

Ano/série = `GradeLevel`. A nota é a linha de `AssessmentResult` (não há model `Grade`).

## Ordem das migrations

Etapa 1 concluída (kit adaptado: `teams` com colunas da escola, `team_members.role` admin/teacher, `users.is_super_admin`, `timestampsTz()`).

2. `grade_levels` + seed, `school_signatories`.
3. `academic_years`, `academic_periods`, `calendar_events`, `school_days` (`calendar_events` antes, por causa da FK de `school_days.calendar_event_id`).
4. `subjects`, `grading_schemes`, `grading_scheme_concepts`.
5. `grade_level_subjects`, `classrooms`, `classroom_subjects`, `teaching_assignments`. Inclui as FKs de `classroom_id` em `calendar_events` e `school_days`.
6. `students`, `guardians`, `enrollments`.
7. `lesson_slots`, `classroom_timetables`, `timetable_entries`, `lesson_exceptions`.
8. `attendances`, `assessments`, `assessment_results`.
9. `period_results`, `classroom_period_closures`, `subject_results`, `enrollment_period_remarks`.
10. `audit_logs`, `issued_documents`.

## Em aberto

- Validade do convite: 3 dias (padrão do kit), com reenvio gerando código novo. Confirmar com o uso real.
- Remoção do `owner`: confirmar que nenhuma tela do kit (teams/settings) depende dele antes de apagar o case.
- Esquema padrão no ano letivo (pré-preencher turmas): futuro.
- "Entrar como" para o super_admin: futuro.
- Soma de pontos por período (prova 6 + trabalho 4): validar com escola real; ponto de extensão: `assessments.max_score`.
- Horário diferente em algum dia da semana (ex.: sexta mais curta): confirmar com a escola piloto; exigiria weekday opcional em `lesson_slots`.
- Copiar a grade do ano anterior e trocar aulas entre professores: futuro.
- Excluir ou arquivar escola (super_admin): não implementado. Definir quando for necessário, já que a escola com dados escolares não pode ser apagada (\restrictOnDelete).
