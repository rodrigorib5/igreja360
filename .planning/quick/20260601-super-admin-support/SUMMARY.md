---
status: complete
---

# Super Admin Support — Complete

## What was built

- `is_super_admin` boolean column on `users` (nullable `church_id` means no church)
- `User::isSuperAdmin()` helper + `UserFactory::superAdmin()` state
- `TenantScope` bypasses all filters when auth user is super admin
- `Tenantable` trait skips auto `church_id` fill for super admins
- `EnsureSuperAdmin` middleware — aborts 403 for non-admins
- `ChurchPolicy` with `before()` hook granting super admins all permissions
- `Feature` enum (6 features: OnlineGiving, EventManagement, MemberDirectory, SmallGroups, WorshipPlanning, ChildCheckin)
- `church_features` table + `ChurchFeature` model (church_id, feature, is_enabled)
- `Admin\ChurchController` — lists all churches with feature state
- `Admin\ChurchFeatureController` — toggles features per church via PUT
- React page: `admin/churches/index.tsx` — table with checkboxes per feature
- Routes: `/admin/churches` and `/admin/churches/{church}/features`
- 15 passing tests (15/15)

## Commit
dfa1db2
