# Notas de implementação

Registro vivo do que muda entre chats: estado, ambiente e descobertas. Decisões de negócio e arquitetura ficam em `docs/plano/`; regras de manutenção em `docs/plano/README.md`.

**Entra aqui** só o que mudaria o próximo passo ou custaria uma rodada para redescobrir, com um fato e o impacto. **Não entra** o que já está no código, histórico do que foi feito nem especulação. Nota que vira regra sobe para o plano; nota obsoleta é apagada.

## Estado atual

- Laravel 13.44, PHP 8.5, PostgreSQL 18. Extensões `unaccent`, `pg_trgm` e `btree_gist` habilitadas por migration. Etapa 1 das migrations concluída; suíte Pest verde.
- **Pendências herdadas do kit:** código morto de criar, excluir e sair de escola (rotas, controller e telas; hoje bloqueados pela `TeamPolicy`); rótulos em PT-BR (`TeamRole::label()` devolve "Admin"/"Teacher"); fluxo de convite por link (ver `01-fundacao.md`).
- **Próximo passo:** fluxo do super_admin (rotas próprias fora de `{current_team}`, `EnsureSuperAdmin`, criar escola e convidar o primeiro admin, aceitar convite por link com definição de senha, comando para marcar o primeiro super_admin, limpeza do código morto). Depois, etapa 2 das migrations (`grade_levels` + seed e `school_signatories`).

## Ambiente e ferramentas

- **Máquina:** Windows com Windows Terminal + Cmder, Laravel servido pelo Herd (Composer 2.11). Projeto em `D:\Code\laravel\school-management`.
- **Terminal:** `sed` não existe; `grep` e `cat` funcionam. Edições em lote: script PHP temporário (`php arquivo.php`, apagar depois) ou à mão. Um comando por linha: `\` não quebra linha.
- **Testes:** Pest, estilo `test('descrição', function () { ... })`. `php artisan test` imprime um JSON (`tool`, `result`, `tests`, `passed`, `error_details`); falhas 500 trazem a pilha inteira. Para diagnóstico bastam `tests`, `passed` e as mensagens distintas das falhas.
- **Bancos:** `school_management` (dev) e `school_management_test` (via `phpunit.xml`). O `RefreshDatabase` apaga tudo: nunca apontar os testes para o banco de dev.
- **Patches:** `git apply` só funciona se o arquivo for idêntico ao de referência, e os testes e alguns arquivos diferem do kit. Preferir arquivos completos ou comandos.
- **Arquivos do projeto no Claude:** somente leitura para a IA; o que ela altera só vale depois de aplicado no repositório e atualizado no projeto.

## Descobertas do starter kit

- `UserFactory` cria uma escola para cada usuário (`afterCreating`, usuário como admin) e define o team atual; muitos testes dependem disso. Existe `User::factory()->superAdmin()`.
- `EnsureTeamMembership` resolve o team pela rota só em memória (`setRelation`, `syncOriginalAttribute`, `URL::defaults`), sem gravar `current_team_id`. Há teste garantindo isso.
- A migration das extensões (`2026_12_04_204100_enable_postgres_extensions`) tem data posterior às migrations do kit: correta enquanto nenhuma migration anterior usar as extensões.
