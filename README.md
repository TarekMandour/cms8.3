# قالب لوحة التحكم (CMS Starter Kit)

قالب Laravel 13 جاهز لبدء أي مشروع: لوحة تحكم + API للتطبيقات، بأسلوب MVC بسيط **بدون طبقة خدمات**.

- **لوحة التحكم:** Blade + jQuery + DataTables على قالب Metronic، بالعربية والإنجليزية (اللغات المفعّلة تُحدَّد من الإعدادات).
- **المديرون والصلاحيات:** Spatie Permission (دور `super admin` يتجاوز كل الصلاحيات).
- **وحدات جاهزة:** المستخدمون، المديرون، الأدوار، الصفحات، الإشعارات، الإعدادات، وموديول Categories كمثال حي.
- **الإشعارات:** جرس داخل اللوحة (أساسي) + بريد وFCM اختياريان.
- **API (`/api/v1`):** تسجيل ذاتي بالهاتف أو الإيميل، دخول بكلمة مرور أو OTP، الملف الشخصي، الإعدادات، الصفحات، الإشعارات، الأجهزة. توكنات Sanctum.
- **مولّد الوحدات:** `php artisan make:module` ينشئ وحدة CRUD كاملة باختباراتها.

## المتطلبات
PHP 8.3 (امتدادات Laravel المعتادة وGD لرفع الصور)، Composer، MySQL، وNode فقط إن عدّلت ملفات Vite (الواجهة الإدارية جاهزة في `public/dash`).

## التثبيت
```bash
composer install
cp .env.example .env          # ثم اضبط اسم قاعدة البيانات وبيانات الاتصال
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```
- الدخول: `/ar/admin/login` أو `/en/admin/login`.
- بيانات المدير التجريبية: `admin@admin.com` / `password` (**غيّرها قبل أي نشر**).
- القاعدة تجريبية: لإعادة بنائها `php artisan migrate:fresh --seed`.
- العناوين دائماً بالشكل `/{اللغة}/admin/...`؛ العنوان بدون لغة يُحوَّل تلقائياً.

## إنشاء وحدة جديدة
```bash
php artisan make:module Product \
  --fields="name:string,sku:string,price:decimal,notes:text?,in_stock:boolean,released_at:date?" \
  --label-en=Products --label-ar=المنتجات
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```
- أنواع الحقول: `string text integer decimal boolean date email`، وعلامة `?` تجعل الحقل اختيارياً، والحقل الأول إلزامي دائماً.
- `--pages` ينشئ صفحات إضافة وتعديل منفصلة بدل النوافذ المنبثقة. `--icon` لأيقونة القائمة. `--force` يعيد كتابة الملفات.
- `--label-ar` اختياري؛ بدونه يظهر الاسم الإنجليزي في الواجهة العربية حتى تعدّله في `lang/ar/lang.php`.
- الأمر يسجّل المسارات والصلاحيات والقائمة والترجمة تلقائياً، ويمكن تكراره دون تكرار التسجيل.

## الإشعارات
- جرس اللوحة يعمل دائماً. من قسم **الإشعارات** ترسل رسالة لمستخدمي التطبيق أو المديرين أو الجميع.
- **البريد:** `NOTIFICATIONS_MAIL=true` مع إعدادات `MAIL_*` حقيقية.
- **FCM (إشعارات الهاتف):** `composer require kreait/laravel-firebase`، ثم `NOTIFICATIONS_FCM=true` و`FIREBASE_CREDENTIALS=<مسار ملف الخدمة>`. التطبيق يسجّل رمز جهازه عبر `POST /api/v1/devices`.
- الإرسال عبر الـ Queue: على الخادم شغّل `php artisan queue:work` (والإشعارات لن تصل بدونه عندما يكون `QUEUE_CONNECTION=database`).

## الـ API
- المسار الأساسي `/api/v1`، والرد دائماً `{status, message, data}` (مع `meta` للقوائم و`errors` لأخطاء التحقق). اللغة من الترويسة `Accept-Language`.
- التسجيل: `auth/register` يرسل رمز OTP، ثم `auth/otp/verify` يؤكد الحساب ويعيد التوكن.
- الدخول: `auth/login` (كلمة مرور) أو `auth/otp/request` + `auth/otp/verify` (رمز فقط). الاستعادة: `auth/password/forgot` + `auth/password/reset`.
- البقية بتوكن (`Authorization: Bearer ...`): `me`، `me/password`، `notifications`، `devices`، `auth/logout`. العامة: `settings`، `pages`.
- **إرسال الـ OTP:** افتراضياً يُكتب في `storage/logs/laravel.log` فقط. لتفعيل مزود رسائل نفّذ الواجهة `App\Contracts\OtpSender` وغيّر ربطها في `AppServiceProvider`.

## الاختبارات والتنسيق
```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

## قائمة تجهيز مشروع جديد
1. انسخ القالب، وغيّر `APP_NAME` وقاعدة البيانات و`APP_URL` في `.env`.
2. غيّر بيانات المدير التجريبي (`database/seeders/AdminSeeder.php`) وأزل المستخدم التجريبي من `DatabaseSeeder` قبل النشر.
3. من لوحة التحكم > الإعدادات: الاسم والشعار والاتصال، واللغات المفعّلة واللغة الافتراضية.
4. موديول Categories مثال فقط: احذفه (الموديل والهجرة والكنترولر والعرض والاختبار والمسار والصلاحية وعنصر القائمة) إن لم يلزمك.
5. فعّل البريد و/أو FCM إن احتاجهما المشروع، وحدّد مزود OTP.
6. شغّل `queue:work` على الخادم، واضبط `APP_ENV=production` و`APP_DEBUG=false`.
7. أنشئ وحدات المشروع بـ `make:module`.

## توثيق المشروع للمطورين والمساعدات الذكية
قواعد البنية والأسلوب في مجلد [`.ai/rules`](.ai/rules/index.md) (بالإنجليزية): ابدأ من `index.md` ثم `overview.md`. وقراءتها واجبة قبل تعديل المشروع.
