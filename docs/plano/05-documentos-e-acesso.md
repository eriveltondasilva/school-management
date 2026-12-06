# Documentos oficiais e acesso público

> Parte do plano do sistema de gestão escolar. Índice, decisões fechadas e regras de manutenção: `README.md`.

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
