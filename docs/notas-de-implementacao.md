# Notas de implementação

Registro vivo do que muda entre chats: estado do projeto, ambiente e descobertas. As decisões de negócio e de arquitetura ficam em `docs/plano/`. Regras de manutenção: `docs/plano/README.md`.

**Entra aqui** só o que mudaria o próximo passo ou custaria uma rodada para redescobrir, com um fato e o impacto. **Não entra** o que já está no código, histórico do que foi feito nem especulação. Nota que vira regra sobe para o plano e sai daqui; nota obsoleta é apagada.

## Estado atual

- Projeto criado (Laravel 13.44, PHP 8.5, PostgreSQL 18). Banco `pgsql` (também nos testes, em banco separado) e extensões `unaccent`, `pg_trgm` e `btree_gist` habilitadas por migration.
- **Etapa 1 das migrations concluída.** `teams` com as colunas da escola (sem `is_personal`, `timestampsTz`), `team_members` e `team_invitations` com CHECK de papel (`admin`, `teacher`) e índices nas FKs, `users.is_super_admin`.
- **Kit adaptado** (ver "Adaptação do starter kit" em `docs/plano/01-fundacao.md`): papéis `admin`/`teacher`, sem team pessoal, registro público desligado, team atual resolvido pela rota e nunca gravado pelo middleware, slug congelado, último admin protegido contra remoção e rebaixamento, `TeamPolicy` com criação só para super_admin e saída/exclusão bloqueadas.
- **Testes em Pest adaptados:** 85 passando, incluindo a garantia de que o team da rota não altera `current_team_id`.
- **Pendências herdadas do kit:** código morto de criar, excluir e sair de escola (rotas, controller e telas); rótulos em PT-BR (hoje "Admin"/"Teacher"); fluxo de convite por link para usuário sem conta (decisão 10 do plano).
- **Próximo passo:** fluxo do super_admin (rotas próprias fora de `{current_team}`, `EnsureSuperAdmin`, criar escola e convidar o primeiro admin, aceitar convite por link com definição de senha, comando para marcar o primeiro super_admin e limpeza do código morto). Depois, etapa 2 das migrations (`grade_levels` + seed e `school_signatories`).

## Ambiente e ferramentas

- **Terminal:** Windows Terminal com Cmder. `sed` não está disponível (dá "O sistema não pode encontrar o caminho especificado"); `grep` e `cat` funcionam. Para edições em lote, usar um script PHP temporário (rodar com `php arquivo.php` e apagar depois) ou editar à mão. Um comando por linha: um `\` para quebrar linha não funciona.
- **Testes:** Pest, no estilo `test('descrição', function () { ... })`. O `php artisan test` imprime um JSON (`tool`, `result`, `tests`, `passed`, `error_details`), e as falhas com status 500 trazem a pilha inteira. Para diagnóstico, bastam `tests`, `passed` e os nomes e mensagens distintas das falhas.
- **Bancos:** `school_management` (dev) e `school_management_test` (testes, via `phpunit.xml`). O `RefreshDatabase` apaga tudo, então nunca apontar os testes para o banco de desenvolvimento.
- **Patches:** `git apply` só funciona se o arquivo do projeto for idêntico ao de referência. Os testes e alguns arquivos do projeto diferem do kit original (o installer gera Pest e remove o registro), então preferir arquivos completos por arquivo, ou comandos, em vez de patches.
- **Arquivos do projeto no Claude:** são somente leitura para a IA. O que ela altera só vale depois de o usuário aplicar no repositório e atualizar o arquivo no projeto.

## Descobertas do starter kit

- O installer removeu `CreateNewUser` e o `RegistrationTest`. A versão gerada (Laravel 13.44.1) coincide com a branch `teams` inspecionada nos arquivos de teams.
- `UserFactory` cria uma escola para cada usuário (`afterCreating`, com o usuário como admin) e define o team atual. Muitos testes dependem disso. Existe o estado `User::factory()->superAdmin()`.
- `EnsureTeamMembership` resolve o team pela rota só em memória (`setRelation`, `syncOriginalAttribute`, `URL::defaults`), sem gravar `users.current_team_id`. O campo só muda no login e na troca explícita (`teams.switch`).
- As rotas e telas de criar, excluir e sair de escola continuam registradas, mas bloqueadas pela policy (`create` só para super_admin; `delete` e `leave` sempre `false`). Limpar no fluxo do super_admin.
- A migration das extensões (`2026_12_04_204100_enable_postgres_extensions`) tem data posterior às migrations do kit. Está correta enquanto nenhuma migration anterior usar as extensões.
- Rótulos dos papéis vêm de `TeamRole::label()` em inglês ("Admin", "Teacher"). Traduzir na etapa da UI.
