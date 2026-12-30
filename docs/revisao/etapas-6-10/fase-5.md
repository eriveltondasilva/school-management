# Revisão — Fase 5: Auditoria e Documentos (Etapa 10)

## Resumo

Revisão das tabelas `audit_logs` e `issued_documents`, seus models, enums, factories, morph map e testes contra `docs/plano/01-fundacao.md` e `docs/plano/05-documentos-e-acesso.md`. A estrutura de banco, trigger append-only, constraints `CHECK`, FKs compostas, índices e geração de `verification_code` estão aderentes ao plano; as Actions de gravação de auditoria, emissão de PDF e rota pública seguem como pendências conhecidas.

**Contagem por severidade:** Crítico: 0 | Importante: 0 | Menor: 0

---

## Cobertura

| Item do plano | Status | Evidência |
| --- | --- | --- |
| `audit_logs`: colunas (`team_id`, `user_id` nullable, `ip_address`, `auditable_type/id`, `action`, `before`/`after` `jsonb`, `created_at` `timestamptz`), `restrictOnDelete`, `down()` | OK | `database/migrations/2026_12_18_000001_create_audit_logs_table.php:12-24,62-66` |
| `audit_logs`: índices começando por `team_id` e cobertura de FKs | OK | `database/migrations/2026_12_18_000001_create_audit_logs_table.php:26-29` (`['team_id', 'auditable_type', 'auditable_id']`, `['team_id', 'created_at']`, `['team_id', 'user_id']`, `['user_id']`) |
| `audit_logs`: trigger append-only (recusa `UPDATE`, `DELETE`, `TRUNCATE`) | OK | `database/migrations/2026_12_18_000001_create_audit_logs_table.php:43-58`; testado em `tests/Feature/Database/AuditLogConstraintsTest.php:22-30` |
| `AuditAction` e `audit_logs_action_check`: todos os 19 eventos do plano (`01-fundacao.md:63`) | OK | `app/Enums/AuditAction.php:7-28` e `database/migrations/2026_12_18_000001_create_audit_logs_table.php:32-40`; testado em `tests/Feature/Database/AuditLogConstraintsTest.php:32-46` |
| `Relation::enforceMorphMap` com todos os models da aplicação | OK | `app/Providers/AppServiceProvider.php:82-120` (33 models); testado em `tests/Feature/Database/AuditLogConstraintsTest.php:78-84` |
| Model `AuditLog` (`BelongsToTeam`, `UPDATED_AT = null`, `fillable`, casts, relações) e `AuditLogFactory` | OK | `app/Models/AuditLog.php:28-65`; `database/factories/AuditLogFactory.php:18-32` |
| Gravação de auditoria nas Actions (incluindo `super_admin` e remoção de campos cifrados/`justified_reason` em `before`/`after`) | Pendente conhecido | `docs/notas-de-implementacao.md:13`; `docs/plano/01-fundacao.md:62` |
| `issued_documents`: colunas, `timestampsTz()`, `file_path` obrigatório, `restrictOnDelete`, `down()` | OK | `database/migrations/2026_12_18_000002_create_issued_documents_table.php:12-26,61-65` |
| `issued_documents`: FKs compostas com `team_id` (`students`, `enrollments`, `academic_periods`) e alvos `UNIQUE` | OK | `database/migrations/2026_12_18_000002_create_issued_documents_table.php:28-41`; alvos em `students:35`, `enrollments:53`, `academic_periods:32` |
| `issued_documents`: índices cobrindo FKs na ordem e começando por `team_id` | OK | `database/migrations/2026_12_18_000002_create_issued_documents_table.php:44-46` (`['team_id', 'student_id', 'enrollment_id']`, `['team_id', 'academic_period_id']`, `['issued_by']`) |
| `issued_documents`: `CHECK`s por `type` (`report_card` exige `enrollment_id` e aceita `academic_period_id`; `transcript` proíbe ambos) | OK | `database/migrations/2026_12_18_000002_create_issued_documents_table.php:48-57`; `app/Enums/IssuedDocumentType.php:7-10`; testado em `tests/Feature/Database/IssuedDocumentConstraintsTest.php:47-69` |
| `verification_code`: 12 caracteres Base32 de Crockford, unique global e gerado no model (fora de `fillable`) | OK | `database/migrations/2026_12_18_000002_create_issued_documents_table.php:24,52`; `app/Support/VerificationCode.php:7-23`; `app/Models/IssuedDocument.php:28-30,68-75` |
| Model `IssuedDocument` (`BelongsToTeam`, casts, relações) e `IssuedDocumentFactory` (`reportCard`) | OK | `app/Models/IssuedDocument.php:30-92`; `database/factories/IssuedDocumentFactory.php:24-65` |
| Emissão de PDFs (validação de período vs ano letivo da matrícula, bloqueio de `pending` no histórico, marcação `imported`, lote em fila) e rota pública (`public_token`) | Pendente conhecido | `docs/plano/05-documentos-e-acesso.md:5-23` (Actions, controllers, jobs e rotas ainda não implementados) |
| Alinhamento de `docs/database/schema.md` com as migrations da etapa 10 | OK | `docs/database/schema.md:99-117,353-373` conferem com as migrations |

---

## Achados

Nenhum achado.

---

## Testes Faltando

- **Isolamento multi-tenant de `IssuedDocument`:** `tests/Feature/Database/IssuedDocumentConstraintsTest.php` e `tests/Feature/Tenancy/AcademicModelsIsolationTest.php` não testam que `IssuedDocument::query()` enxerga apenas registros da escola atual e não apaga registro de outra escola (diferente de `AuditLog`, testado em `tests/Feature/Database/AuditLogConstraintsTest.php:61-75`).
- **`CHECK` de `type` em `issued_documents`:** `IssuedDocumentConstraintsTest.php` não testa a rejeição de `type` inválido em `issued_documents_type_check`.
- **`restrictOnDelete` de `issued_by` em `issued_documents`:** `IssuedDocumentConstraintsTest.php` não testa que um `User` referenciado por `issued_documents.issued_by` não pode ser apagado.

---

## Dúvidas e Pontos a Confirmar

- **Dúvidas:** Nenhuma.
- **Pontos a confirmar:**
  1. **`enforceMorphMap` pode lançar `ClassMorphViolationException` para models de pacotes (ex.: passkeys, notificações)?** — **Descartado** para o estado atual:
     - Passkeys (`laravel/fortify` / `laravel/passkeys`) usam FK direta `user_id` na tabela `passkeys` (`database/migrations/2024_01_01_000000_create_passkeys_table.php:17`), sem relação polimórfica.
     - `Illuminate\Notifications\DatabaseNotification` usa `morphTo()` (`notifiable`), e o único model `Notifiable` do projeto é `App\Models\User` (`app/Models/User.php:43`), que está mapeado como `'user' => User::class` em `app/Providers/AppServiceProvider.php:117`.
     - Todos os 33 models em `app/Models/*.php` constam no `enforceMorphMap` (`AuditLogConstraintsTest.php:78-84`).
  2. **Nada impede alterar ou apagar um `issued_documents`. O plano exige isso?** — **Confirmado que não impede e o plano não exige:**
     - A exigência de tabela append-only por trigger em `docs/plano/01-fundacao.md:60` aplica-se a `audit_logs`.
     - Em `docs/plano/05-documentos-e-acesso.md:11`, a regra *"Cada emissão deixa rastro; reemitir com assinantes novos gera novo registro"* refere-se ao comportamento da Action de emissão (não sobrescrever registro anterior), não a um trigger de banco; `issued_documents` inclusive possui `timestampsTz()` (`2026_12_18_000002_create_issued_documents_table.php:26`).
  3. **A rota pública e a emissão de PDF ainda não existem: o schema atual já as suporta sem nova migration?** — **Confirmado:**
     - `students.public_token` (`uuid` unique em `2026_12_14_000001_create_students_table.php:19`), `enrollments`, `classrooms`, `academic_years`, `academic_periods`, `period_results`, `classroom_period_closures`, `subject_results`, `attendances`, `teams` (dados institucionais e `logo_path`), `school_signatories` e `issued_documents` (`snapshot`, `verification_code`, `file_path`) já existem com todas as colunas e FKs necessárias para emissão de boletim/histórico e consulta pública.

---

## Arquivos Lidos

- `docs/revisao/prompt-revisao-etapas-6-10.md`
- `docs/plano/README.md`
- `docs/notas-de-implementacao.md`
- `docs/plano/01-fundacao.md`
- `docs/plano/05-documentos-e-acesso.md`
- `docs/database/schema.md`
- `database/migrations/2026_12_18_000001_create_audit_logs_table.php`
- `database/migrations/2026_12_18_000002_create_issued_documents_table.php`
- `database/migrations/2024_01_01_000000_create_passkeys_table.php`
- `app/Enums/AuditAction.php`
- `app/Enums/IssuedDocumentType.php`
- `app/Models/AuditLog.php`
- `app/Models/IssuedDocument.php`
- `app/Models/User.php`
- `app/Models/Student.php`
- `app/Models/Team.php`
- `app/Models/SchoolSignatory.php`
- `app/Models/Concerns/BelongsToTeam.php`
- `app/Models/Scopes/TeamScope.php`
- `app/Providers/AppServiceProvider.php`
- `app/Support/VerificationCode.php`
- `database/factories/AuditLogFactory.php`
- `database/factories/IssuedDocumentFactory.php`
- `tests/Feature/Database/AuditLogConstraintsTest.php`
- `tests/Feature/Database/IssuedDocumentConstraintsTest.php`
- `tests/Feature/Tenancy/AcademicModelsIsolationTest.php`
- `tests/Unit/ArchitectureTest.php`
- `config/fortify.php`
- `composer.json`
- `vendor/laravel/fortify/src/PasskeyAuthenticatable.php`
