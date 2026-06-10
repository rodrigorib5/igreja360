---
slug: member-registration
created: 2026-06-09
status: pending
---

# Cadastro de Membros — Estrutura de Banco de Dados (SaaS)

Implementar o cadastro de membros com isolamento por tenant (church_id) para o SaaS de igrejas.
**Escopo:** somente banco de dados (migrations, models, factories, testes). Sem telas por enquanto.

## Referência

Baseado em `~/git/1ipc`, adaptado para multi-tenancy com as seguintes diferenças:
- `members` recebe `church_id` (uuid FK → `churches.id`)
- Tabelas auxiliares (`ministerios`, `work_areas`, `skills`, `sociedades_internas`) também recebem `church_id`
- Member model usa o trait `Tenantable` para isolamento automático
- JSON columns `ministerios`/`liderancas` substituídas por tabela normalizada + pivot

---

## Decisões de design

| Campo | Decisão |
|---|---|
| PK de members | bigint auto-increment (padrão Laravel) |
| FK church_id | uuid NOT NULL — todo membro pertence a uma igreja |
| ministerios/liderancas | tabela `ministerios` normalizada + pivot `member_ministerio` com coluna `lideranca boolean` |
| work_areas | por church (Tenantable) + pivot `member_work_area` |
| skills | por church (Tenantable) + pivot `member_skill` com nível |
| sociedades_internas | por church (Tenantable), FK de members |
| user_id | nullable — liga membro a conta de usuário (opcional) |
| Self-refs (conjuge/pai/mae) | FK para `members.id`, intra-church garantido pela app |
| Soft deletes | sim em `members` |
| Número de membresia | string nullable (cada church define seu próprio formato) |

---

## Tasks

### 1. Migration: `create_members_table`

Campos do 1ipc adaptados para SaaS:

```
id                         bigint PK
church_id                  uuid NOT NULL FK → churches.id (cascade delete)
user_id                    bigint nullable FK → users.id (set null)

-- Dados Pessoais
nome_completo              string NOT NULL
nome_preferencia           string nullable
data_nascimento            date nullable
sexo                       enum('M','F') nullable
estado_civil               enum('solteiro','casado','divorciado','viuvo','uniao_estavel') nullable
profissao                  string nullable

-- Contato
telefone                   string nullable
celular                    string nullable
email                      string nullable
endereco                   string nullable
cidade                     string nullable
estado                     string(2) nullable
cep                        string nullable

-- Membresía
numero_membresia           string(50) nullable
data_membresia             date nullable
data_conversao             date nullable
status_membro              enum('ativo','inativo','transferido','disciplinado','falecido') default('ativo')
situacao_espiritual        enum('membro','congregado','visitante','amigo') default('congregado')
igreja_origem              string nullable

-- Batismo
batizado                   boolean default(false)
batismo_data               date nullable
batismo_igreja             string nullable

-- Profissão de fé
profissao_fe               boolean default(false)
profissao_fe_data          date nullable
profissao_fe_igreja        string nullable

-- Formação
formacao_profissional      string nullable

-- Família (self-refs, intra-church)
conjuge_id                 bigint nullable FK → members.id (set null)
pai_id                     bigint nullable FK → members.id (set null)
mae_id                     bigint nullable FK → members.id (set null)

-- Foto e observações
foto                       string nullable
observacoes                text nullable
ativo                      boolean default(true)

timestamps
softDeletes

indexes: [church_id, status_membro], [church_id, situacao_espiritual], [church_id, data_nascimento], [church_id, user_id]
```

### 2. Migration: `create_ministerios_table`

Catálogo de ministérios por church. Substitui JSON `ministerios`/`liderancas` de 1ipc.

```
id          bigint PK
church_id   uuid NOT NULL FK → churches.id (cascade)
nome        string NOT NULL
descricao   text nullable
ativo       boolean default(true)
timestamps

unique: [church_id, nome]
```

### 3. Migration: `create_member_ministerio_table` (pivot)

```
id                  bigint PK
member_id           bigint NOT NULL FK → members.id (cascade)
ministerio_id       bigint NOT NULL FK → ministerios.id (cascade)
eh_lideranca        boolean default(false)   -- true = exerce liderança neste ministério
timestamps

unique: [member_id, ministerio_id]
```

### 4. Migration: `create_work_areas_table`

```
id          bigint PK
church_id   uuid NOT NULL FK → churches.id (cascade)
nome        string NOT NULL
descricao   text nullable
ativo       boolean default(true)
timestamps

unique: [church_id, nome]
```

### 5. Migration: `create_member_work_area_table` (pivot)

```
id              bigint PK
member_id       bigint NOT NULL FK → members.id (cascade)
work_area_id    bigint NOT NULL FK → work_areas.id (cascade)
timestamps

unique: [member_id, work_area_id]
```

### 6. Migration: `create_skills_table`

```
id          bigint PK
church_id   uuid NOT NULL FK → churches.id (cascade)
nome        string NOT NULL
descricao   text nullable
ativo       boolean default(true)
timestamps

unique: [church_id, nome]
```

### 7. Migration: `create_member_skill_table` (pivot)

```
id          bigint PK
member_id   bigint NOT NULL FK → members.id (cascade)
skill_id    bigint NOT NULL FK → skills.id (cascade)
nivel       enum('iniciante','intermediario','avancado','expert') nullable
timestamps

unique: [member_id, skill_id]
```

### 8. Migration: `create_sociedades_internas_table`

```
id          bigint PK
church_id   uuid NOT NULL FK → churches.id (cascade)
sigla       string(10) NOT NULL
nome        string NOT NULL
descricao   text nullable
ativo       boolean default(true)
timestamps

unique: [church_id, sigla]
```

### 9. Migration: `add_sociedade_interna_id_to_members_table`

```php
$table->foreignId('sociedade_interna_id')->nullable()->after('situacao_espiritual')
      ->constrained('sociedades_internas')->nullOnDelete();
```

### 10. Model: `Member`

- `use Tenantable, SoftDeletes, HasFactory;`
- `#[Fillable([...])]` ou `$fillable` com todos os campos do passo 1
- `protected function casts()` para datas, booleans, enums
- Relationships:
  - `church()` — via Tenantable
  - `user(): BelongsTo<User>`
  - `conjuge(): BelongsTo<Member>`
  - `pai(): BelongsTo<Member>`
  - `mae(): BelongsTo<Member>`
  - `filhos(): HasMany<Member>` (pelo pai_id ou mae_id)
  - `ministerios(): BelongsToMany<Ministerio>` com pivot `eh_lideranca`
  - `workAreas(): BelongsToMany<WorkArea>`
  - `skills(): BelongsToMany<Skill>` com pivot `nivel`
  - `sociedadeInterna(): BelongsTo<SociedadeInterna>`
- Scopes: `scopeAtivos()`, `scopeMembros()`, `scopeConvocaveis()`

### 11. Model: `Ministerio`

- `use Tenantable, HasFactory;`
- Fillable: `nome`, `descricao`, `ativo`
- Cast: `ativo → boolean`
- `members(): BelongsToMany<Member>` com pivot `eh_lideranca`

### 12. Model: `WorkArea`

- `use Tenantable, HasFactory;`
- Fillable: `nome`, `descricao`, `ativo`
- `members(): BelongsToMany<Member>`

### 13. Model: `Skill`

- `use Tenantable, HasFactory;`
- Fillable: `nome`, `descricao`, `ativo`
- `members(): BelongsToMany<Member>` com pivot `nivel`

### 14. Model: `SociedadeInterna`

- `use Tenantable, HasFactory;`
- Fillable: `sigla`, `nome`, `descricao`, `ativo`
- `members(): HasMany<Member>`

### 15. Factory: `MemberFactory`

- Gera membro completo com dados faker em pt_BR
- States: `ativo()`, `inativo()`, `membro()`, `congregado()`, `visitante()`
- Observar: `church_id` deve ser passado via `for(Church::factory())` ou estado explícito (não hardcoded)

### 16. Factories: `MinisterioFactory`, `WorkAreaFactory`, `SkillFactory`, `SociedadeInternaFactory`

- Cada uma com dados faker em pt_BR
- Estado `ativo()`/`inativo()`

### 17. Feature test: `MemberTenantIsolationTest`

Testa que:
- Membro criado na church A não aparece em query da church B
- Criação automática de `church_id` via Tenantable ao salvar dentro do contexto de tenant
- Soft delete funciona (member deletado não aparece em queries normais)
- Relationship `ministerios` retorna apenas ministérios da mesma church
- Relationship `workAreas` retorna apenas áreas da mesma church
- Super admin pode ver membros de qualquer church (TenantScope bypass)

### 18. Rodar migrations + testes + pint

```bash
./vendor/bin/sail artisan migrate:fresh
./vendor/bin/sail artisan test --compact tests/Feature/MemberTenantIsolationTest.php
./vendor/bin/sail exec laravel.test vendor/bin/pint --dirty --format agent
```

---

## Não está no escopo agora

- Controllers, Form Requests, Resources de API
- Páginas React/Inertia
- Importação de membros (CSV/Excel)
- Relatórios e dashboards
- Módulo de escalas
- Módulo de escola/EBD
- Worships (cultos) e frequências
