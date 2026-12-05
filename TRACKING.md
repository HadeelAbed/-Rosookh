# رُسوخ — ملف التتبع (Tracking)

> آخر تحديث: 5 كانون الأول 2026 (commit `3fdd71e`، فرع `master`)
> رابط الموقع: https://rosookh.byethost5.com
> GitHub: https://github.com/HadeelAbed/-Rosookh.git

---

## 1. نظرة عامة

**رُسوخ** — منصة Laravel (PHP 8.4) لمساعدة الأطفال والكبار على حفظ القرآن ومراجعته، مع:
- حكايات للأطفال (قصص مبسّطة + صوت)
- تفسير مبسّط للأطفال
- تسميع (تلاوة + مراجعة)
- لوحات تحكم (مدير / والد / معلّم / طفل)

**الاستضافة:** Byet (free) — `b5_43618615` — بدون SSH، رفع عبر FTP + فكّ ضغط مجزّأ.
**قاعدة البيانات:** MariaDB — `b5_43618615_ROSOOKH` على `sql304.byethost5.com`.

---

## 2. حالة البيانات (على السيرفر)

| جدول | العدد | ملاحظة |
|---|---|---|
| users | 1 | أدمن فقط (تم تنظيف الحسابات التجريبية) |
| surahs | 114 | كامل |
| ayahs | 6,236 | كامل |
| recitations | 4 | |
| audio_files | 24,944 | روابط تلاوة |
| surah_stories | 38 | **جزء عمّ كامل (78–114)** |
| ayah_tafsirs | 6,807 | تفسير أطفال (Juz Amma كامل: 564 آية + 7 من الفاتحة) |
| roles | 4 | |
| permissions | 20 | |

**ملفات صوت الحكايات:** 121 mp3 في `public/audio/stories/` (جميع الحكايات الـ38 بصوت).

---

## 3. ما تم إنجازه (كود)

### 3.1 النشر والبنية (commits: abe7d8f … 6479981)
- رفع حزمة 9,733 ملفاً إلى Byet.
- `config/session.php`: جدول `app_sessions` (بدلاً من `sessions`).
- `InstallController::finish`: تخطّي `storage:link` (symlink معطّل على Byet).
- إصلاح حلقة `.htaccess` على `/public/` (RewriteCond).
- `.env` / `.htaccess` مرفوعان، صلاحيات storage مُعيّنة.

### 3.2 خدمة ملفات التخزين بدون symlink (6a8c8cc)
- `config/filesystems.php`: `local` و `public` بـ `serve => false`.
- `app/Http/Controllers/StorageFileController.php`: يخدم `storage/app/public` على `/storage/{path}`.
- مسار `storage.file` في `routes/web.php` + فحص الامتدادات ومنع `..`.
- 4 اختبارات (`StorageFileTest`) — ناجحة.

### 3.3 صفحات خطأ عربية (ccba145)
- `resources/views/errors/419.blade.php`: "انتهت صلاحية النموذج" + زر رجوع.
- `resources/views/errors/500.blade.php`: "تعذّر تحميل الصفحة الآن" (لأعطال DB/خادم).

### 3.4 الحكايات (8c90a01)
- أضيفت 18 حكاية (78–93، 96، 98) → **38 = جزء عمّ كامل**.
- `SurahStoryTest` يقارن بعدد سور ملف المحتوى (وليس 20 ثابتاً).

### 3.5 الصوت (574bb5d)
- 121 mp3 جديداً بـ `edge-tts` (مجاني، بلا مفتاح).
- كل الحكايات الـ38 بصوت (تحقق: عدد الأسطر = عدد الملفات).
- رُفعت (70 + 1 + 50) واستُجيب لعدة ملفات بـ HTTP 200.

### 3.6 تنظيف البيانات
- مستخدم واحد (الأدمن) + حذف 35 صف `app_sessions`.
- 2FA (email) مفعّلة للأدمن؛ TOTP (QR) بانتظار الإكمال.

### 3.7 تفسير الأطفال — Juz Amma (a2e4663)
- أضيف 524 تفسير جديد (batch 1–4) → **6,807** إجمالي.
- تغطية كاملة: كل آيات جزء عمّ (37 سورة، 564 آية) + 7 من الفاتحة.
- استيراد على السيرفر: 524 حُفظ، 47 تُخطّي (موجود).

### 3.8 تشخيص Byet DB (3fdd71e)
- إضافة actions `dbhosts` و `pwinfo` إلى `_diag.php`.
- تشخيص: عقدة SQL `192.168.0.194` غير قابلة للوصول (عطل Byet) — تعافت لاحقاً.

---

## 4. Commits (master)

```
a2e4663 content(kids-tafsir): add Juz Amma batch 4 — surahs 93-102, 104, 109, 111 (117 ayahs)
59739e3 content(kids-tafsir): add Juz Amma batch 3 — surahs 88-92 (112 ayahs)
f8f78a8 content(kids-tafsir): add Juz Amma batch 2 — surahs 83-87 (119 ayahs)
5562e5d content(kids-tafsir): add Juz Amma batch 1 — surahs 78-82 (176 ayahs)
3fdd71e chore(deploy): add dbhosts and pwinfo diagnostic actions
ccba145 Show Arabic error pages for expired forms and database outages
574bb5d Narrate every story and explain an expired form
8c90a01 Finish the Juz Amma stories for children
79acaa2 Check every admin page from the login smoke test
6a8c8cc Serve storage files without symlink on hosts that block it
6479981 Normalize the deploy helper scripts
abe7d8f Deploy to the free host and fix what it exposed
```

---

## 5. بيانات / مسارات (غير سرية)

- **الأدمن:** `hadeeliug@gmail.com` (كلمة المرور في `var/deploy/admin-password.txt` — غير متتبَّعة).
- **FTP:** `b5_43618615@ftpupload.net:21`، جذر `htdocs`.
- **DB:** `b5_43618615_ROSOOKH` @ `sql304.byethost5.com:3306`.
- **توكن النشر:** `var/deploy/token.txt` (32 حرفاً).
- **INSTALL_TOKEN:** في `var/deploy/.env`.

---

## 6. اختبارات (آخر تشغيل)

- `StorageFileTest`: 4 ناجحة.
- `SurahStoryTest`: 6 ناجحة.
- مجموع (آخر تشغيل كامل): 135+ ناجحة + pint نظيف.

---

## 7. ملفات deploy (scripts/deploy/)

| ملف | الغرض |
|---|---|
| `deploy.sh` | upload / env / clean / status |
| `extract.php` | فكّ ضغط مجزّأ على السيرفر (يُرفع مؤقتاً) |
| `http.php` | عميل HTTP يتجاوز تحدي `__test` (AES) |
| `run-extract.php` | تشغيل فكّ الضغط دفعة بعد دفعة |
| `make-env.php` | إنشاء `.env` للسيرفر |
| `create-admin.php` | إنشاء حساب الأدمن (هاش bcrypt فقط) |
| `diag.php` | تشخيص (info / stats / lasterr / boot / cli / clean / fix2fa / sessionclear / admin / smtp / dbhosts / pwinfo) |
| `login-test.php` | اختبار دخول + صفحات admin |

---

## 8. ما تبقى /선택ي (اختياري)

- [ ] إكمال TOTP (QR) للأدمن من `/admin/security`.
- [ ] حكايات لسور خارج جزء عمّ (إذا رغب).
- [ ] تحسين سرعة التسميع (انتظار ملاحظات المستخدم).
- [ ] `_diag.php` مُعطَّل (404) على السيرفر — إعادة رفعه عند الحاجة.
- [ ] حذف `htdocs/public/_deploy.php` و `rosookh.zip` من السيرفر (clean) — تم.

---

## 9. كيفية الاستئناف (للمساعد / للمستخدم)

1. اقرأ `TRACKING.md` (هذا الملف).
2. تحقق من `git status` و `git log`.
3. للنشر: `bash scripts/deploy/deploy.sh upload` ثم `clean`.
4. لاختبار الدخول: `php scripts/deploy/login-test.php`.
5. لفحص DB: `php scripts/deploy/http.php "https://rosookh.byethost5.com/_diag.php?t=TOKEN&a=stats"` (إن был مرفوعاً).

---

## 10. ملاحظات أمنية

- `var/deploy/` (كلمة المرور، توكن، .env) — في `.gitignore`، **لا تُرفع**.
- `_diag.php` محمي بتوكن 32 حرفاً؛ مُعطَّل (404) حالياً.
- لا طباعة أسرار في الردود (الاستثناء: بيانات الأدمن أُعطيت صراحة).
