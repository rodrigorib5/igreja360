---
slug: super-admin-support
created: 2026-06-01
---

# Super Admin Support

Add Super Admin role to the multi-tenant Laravel application.

## Rules
- Super Admin has no church (`church_id = null`, `is_super_admin = true`)
- Super Admin can view and manage all churches
- Regular users only access their own church's data
- TenantScope must bypass filters for Super Admin
- Appropriate Policy and Middleware must be created
- A screen where Super Admin can enable/disable features per church

## Tasks

- [ ] 1. Migration: add `is_super_admin` boolean to users table
- [ ] 2. Update User model: add fillable, isSuperAdmin() helper, cast
- [ ] 3. Update TenantScope: bypass filter when auth user is super admin
- [ ] 4. Update Tenantable trait: skip auto church_id assignment for super admins
- [ ] 5. Update UserFactory: add superAdmin() state
- [ ] 6. Create EnsureSuperAdmin middleware
- [ ] 7. Create ChurchPolicy with super admin bypass
- [ ] 8. Migration: create church_features table
- [ ] 9. Create ChurchFeature model + factory
- [ ] 10. Create Admin\ChurchController (list all churches)
- [ ] 11. Create Admin\ChurchFeatureController (toggle features per church)
- [ ] 12. Create admin routes file + include in web.php
- [ ] 13. Create React pages: admin/churches/index + admin/churches/show (features)
- [ ] 14. Write tests: SuperAdminTest + ChurchFeatureTest
- [ ] 15. Run Pint + run tests
