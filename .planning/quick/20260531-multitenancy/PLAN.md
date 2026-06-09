---
slug: multitenancy
date: 2026-05-31
status: in-progress
---

# Quick Task: Multi-tenancy (Church SaaS)

## Goal
Implementar a camada de multi-tenancy completa para o SaaS de igrejas.

## Steps
1. Criar migration da tabela `churches` (UUID PK)
2. Criar migration `add_church_id_to_users_table`
3. Criar Church model (HasUuids, factory, seeder)
4. Criar TenantContext service
5. Criar TenantScope (global scope Eloquent)
6. Criar Tenantable trait
7. Criar ResolveTenant middleware
8. Criar migration RLS para PostgreSQL
9. Atualizar User model (church_id, belongsTo)
10. Registrar middleware em bootstrap/app.php
11. Criar testes de isolamento de tenant
12. Rodar migrations + testes + pint
13. Commit
