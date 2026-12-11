# رُسوخ | ROSOOKH

منصة ويب تعليمية قرآنية تساعد المستخدم على حفظ القرآن الكريم ومراجعته وتسميعه، وتنظيم رحلته ومتابعة تقدمه.

## التقنية

- **Backend:** Laravel 12
- **Frontend:** Laravel Blade + Tailwind CSS + Vanilla JS
- **Database:** MySQL 8.0
- **Auth:** Laravel Breeze + Spatie Permissions
- **Container:** Laravel Sail (Docker)

## الفئات المستهدفة

1. **الكبار** - تجربة هادئة ومنظمة للحفظ والمراجعة
2. **الأطفال** - قسم مستقل تفاعلي مبسط (7-12 سنة)
3. **أولياء الأمور** - متابعة تقدم الأبناء
4. **الإدارة** - إدارة المستخدمين والمحتوى

## التشغيل السريع

```bash
# نسخ ملف البيئة
cp .env.example .env

# تشغيل الحاويات
./vendor/bin/sail up -d

# تثبيت التبعيات
./vendor/bin/sail composer install
./vendor/bin/sail npm install

# بناء الأصول
./vendor/bin/sail npm run build

# تشغيل migrations و seeders
./vendor/bin/sail artisan migrate --seed

# توليد مفتاح التطبيق
./vendor/bin/sail artisan key:generate
```

## الوصول للتطبيق

- **التطبيق:** http://localhost
- **قاعدة البيانات:** localhost:3306
- **Mailpit (للإيميلات):** http://localhost:8025

## هيكل المسارات

| المسار | الوصف |
|--------|-------|
| `/` | الصفحة الرئيسية |
| `/register` | التسجيل (اختيار نوع المستخدم) |
| `/login` | تسجيل الدخول |
| `/dashboard` | لوحة تحكم الكبار |
| `/kids` | عالم الأطفال |
| `/parent` | لوحة ولي الأمر |
| `/admin` | لوحة الإدارة |

## النشر على سيرفر

- الدليل الكامل: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md)
- سيرفر مجاني (Oracle/VPS): `docker compose -f docker-compose.server.yml up -d --build`
- استضافة بلا SSH (Byet): `php scripts/build-release.php`
- نشر/تحديث آمن: `bash scripts/deploy.sh`
- نسخة احتياطية لقاعدة البيانات: `bash scripts/backup-db.sh`
- فحص الجاهزية قبل الإعلان: `php artisan rosookh:production-check`

## ملفات التوثيق

- `docs/DEPLOYMENT.md` - النشر والتطوير الآمن
- `outputs/ROSOOKH_Analysis.md` - التحليل الشامل والتصميم
- `outputs/PROJECT_PROGRESS.md` - تتبع التقدم والقرارات

## الترخيص

MIT License - للاستخدام التعليمي غير الربحي
