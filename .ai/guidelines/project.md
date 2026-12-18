# Sistema de gestão escolar

Ensino Fundamental (4º ao 9º ano), Brasil. Laravel 13 + PostgreSQL 18, Inertia + React/TS, Tailwind + shadcn/ui, base `laravel/react-starter-kit` (branch `teams`). Plano completo em `docs/plano/`; estado em `docs/notas-de-implementacao.md`. Consultar o arquivo do domínio antes de criar migration, model ou Action.

## Papéis

- `super_admin`: flag global em `users`, rotas próprias fora do team. Cria escolas e convida o primeiro admin. Sem acesso a dados escolares. Não entra em escola: o e-mail dele não pode ser convidado.
- `admin` / `teacher`: papel por team (enum `TeamRole`). Teacher só vê e lança nas suas turmas.
- Usuário sem escola é um estado, não um papel: vê os convites pendentes em `/dashboard`. Ninguém exclui a própria conta; o admin remove o membro da escola.

## Invariantes

- Team = escola. Todo registro escolar tem `team_id` (trait `BelongsToTeam`, global scope); `grade_levels` é global.
- Team atual vem da rota, nunca de estado persistido. `EnsureTeamMembership` roda antes do route model binding.
- Registro público desligado; entrada por convite.
- Lógica de negócio em Actions/Services, não em controllers. Autorização por Policies.

## Convenções

- Código e banco em inglês; UI e domínio em PT-BR.
- Enums: `string` + CHECK + PHP backed enum. `timestampsTz()`. Toda FK indexada. `down()` em toda migration.
- Dados acadêmicos com `restrictOnDelete`. Matrícula nunca é apagada.
- Cálculo de notas com `brick/math`, nunca `float`.
- Testes em Pest, só em PostgreSQL.
- Conexão `pgsql` com `'timezone' => 'UTC'` (`config/database.php`), igual ao app.
