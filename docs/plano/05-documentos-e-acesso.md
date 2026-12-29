# Documentos oficiais e acesso público

## Documentos oficiais

- v1: boletim (por período e anual) e histórico escolar em PDF, gerados de `subject_results`, `period_results`, frequência, cadastros de aluno/responsáveis/escola e assinantes ativos.
- `issued_documents`: `team_id`, `type` (`report_card` | `transcript`), `student_id`, `enrollment_id` nullable, `academic_period_id` nullable, `issued_by`, `issued_at`, `snapshot` (`jsonb` da escola e dos assinantes), `verification_code` (unique global), `file_path`.
    - `report_card` exige `enrollment_id` e só tem `academic_period_id` quando é de um período. `transcript` é do aluno e não preenche os dois.
    - O PDF emitido é guardado, porque o snapshot não contém as notas.
    - `verification_code`: 12 caracteres em Base32 de Crockford, gerados no model, gravados sem hífens (CHECK) e exibidos como `XXXX-XXXX-XXXX`.
    - `file_path` é obrigatório: o registro é criado depois de o PDF ser salvo.
    - A matrícula é do mesmo aluno (FK composta `(team_id, student_id, enrollment_id)`). Só a Action garante que o período é do ano letivo da matrícula.
    - Cada emissão deixa rastro; reemitir com assinantes novos gera novo registro.
- O histórico é bloqueado para aluno com `pending`. Linhas `imported` saem marcadas como procedência de escola anterior.
- PDF síncrono para um aluno; fila só para lote da turma (com `team_id` explícito). Logo e PDFs em disco privado.
- Fora da v1: anos anteriores ao sistema, exportação Educacenso/INEP.

## Acesso público (alunos/responsáveis)

- Cartão impresso com QR → rota pública somente leitura via `students.public_token` (UUID v4, regenerável).
- A rota restringe o parâmetro com `whereUuid`: token malformado numa coluna `uuid` dá erro 500 no PostgreSQL, não 404.
- Fora do escopo de team, só para achar o aluno: `withoutGlobalScope(TeamScope::class)`. **Nunca `withoutGlobalScopes()`**, que também remove o soft delete. O restante é carregado dentro de `CurrentTeam::runAs($student->team_id, ...)`, com os escopos ativos. O arquivo entra na lista do `ArchitectureTest`.
- Resource com campos whitelisted (nenhum dado criptografado), throttle por IP, sem listagem nem busca.
- Cabeçalhos: `Referrer-Policy: no-referrer`, `Cache-Control: no-store`, `X-Robots-Tag: noindex`. Token inválido e aluno com soft delete retornam o mesmo 404.
- Mostra só o ano letivo da matrícula ativa mais recente, com `period_results` de períodos fechados da turma dele, com identificação mínima (primeiro nome + turma). Sem parecer.
