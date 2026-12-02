# Project Rules Index

Before planning or editing, find the row whose globs match the file's path and read that rule file.

| Applies to | Rule file |
| --- | --- |
| app/Http/Controllers/Admin/**, app/Http/Requests/*.php, app/Traits/**, app/Imports/**, app/Exports/**, app/Models/*.php | .ai/rules/admin-crud.md |
| resources/views/admin/**, public/dash/assets/js/** | .ai/rules/admin-views.md |
| routes/api.php, routes/api/**, app/Http/Controllers/Api/**, app/Http/Requests/Api/**, app/Http/Resources/**, app/Traits/ApiResponse.php, app/Models/OtpCode.php, app/Contracts/**, app/Support/**, config/otp.php, bootstrap/app.php | .ai/rules/api.md |
| **/* | .ai/rules/known-traps.md |
| lang/**, app/Http/Middleware/SetLocale.php, app/Http/Middleware/ApiLocale.php, app/Helpers/**, app/Models/Setting.php, app/Http/Controllers/Admin/SettingsController.php, database/seeders/SettingSeeder.php, resources/views/admin/settings/**, config/app.php | .ai/rules/localization.md |
| app/Console/**, stubs/module/**, tests/Feature/MakeModuleCommandTest.php | .ai/rules/make-module.md |
| public/dash/**, resources/views/admin/** | .ai/rules/metronic.md |
| app/Notifications/**, app/Jobs/**, app/Models/Broadcast.php, app/Models/Device.php, app/Models/Concerns/**, app/Http/Controllers/Admin/BroadcastsController.php, app/Http/Controllers/Admin/InboxController.php, config/notifications.php, resources/views/admin/notifications/**, resources/views/admin/layout/bell.blade.php | .ai/rules/notifications.md |
| **/* | .ai/rules/overview.md |
| database/seeders/PermissionSeeder.php, database/seeders/AdminSeeder.php, routes/admin.php, routes/web.php, app/Http/Middleware/**, app/Http/Controllers/Auth/**, app/Providers/**, app/Models/Admin.php, app/Http/Controllers/Admin/AdminsController.php, app/Http/Controllers/Admin/RolesController.php | .ai/rules/permissions-and-auth.md |
| app/Models/**, app/Support/Html.php, app/Http/Controllers/**, app/Http/Requests/**, resources/views/** | .ai/rules/security.md |
| tests/**, database/factories/**, phpunit.xml | .ai/rules/testing.md |
