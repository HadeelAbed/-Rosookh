# النشر والتطوير الآمن | رُسوخ

هذا الدليل يجيب على سؤال واحد: **كيف أرفع الموقع على سيرفر وأكمل التطوير محلياً دون أن يتأثر الموقع الحقيقي؟**

القاعدة الذهبية: **الموقع الحقيقي لا يُعدَّل عليه مباشرة.** كل تعديل يبدأ محلياً، يُجرَّب، يُرفع إلى Git، ثم يُنشر بأمر واحد.

---

## 1) المتطلبات على السيرفر

| المتطلب | القيمة |
|---|---|
| PHP | 8.2 أو أحدث |
| إضافات PHP | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`, `curl` |
| قاعدة البيانات | MySQL 8 أو MariaDB 10.6+ |
| Composer | مثبّت على السيرفر (أو `composer.phar` في جذر المشروع) |
| الويب | Apache مع `mod_rewrite` (أو Nginx بإعداد `public/` كجذر) |
| SSL | شهادة HTTPS إلزامية، لأن `SESSION_SECURE_COOKIE=true` |
| مساحة | ~1 غيغا (بما فيها الأصوات والنسخ الاحتياطية) |

> **مهم:** جذر الموقع (DocumentRoot) يجب أن يكون مجلد `public/` لا جذر المشروع. ملف `.htaccess` في الجذر يحمي احتياطياً إذا حدث خطأ في الضبط، لكنه ليس بديلاً عن الضبط الصحيح.

---

## 2) الفصل بين البيئات

| البيئة | مكانها | قاعدة البيانات | من يراها |
|---|---|---|---|
| التطوير | جهازك (XAMPP) | `rosookh` محلية | أنت فقط |
| التجربة (اختياري) | `staging.your-domain.com` | قاعدة منفصلة | أنت وفريق المراجعة |
| الإنتاج | `your-domain.com` | قاعدة الإنتاج | الزوار |

**ثلاث قواعد لا تُخترق:**
1. `.env` المحلي لا يحتوي أبداً بيانات اتصال قاعدة الإنتاج.
2. لا تُشغّل `migrate` أو `db:seed` على الإنتاج من جهازك عبر اتصال بعيد.
3. لا تُعدّل ملفات على السيرفر يدوياً؛ أي إصلاح عاجل يُكتب محلياً ويُرفع ككوميت.

---

## 3) أول نشر (مرة واحدة)

### 3.1 محلياً قبل الرفع

```bash
git status                 # لازم يكون نظيف
php artisan test           # كل الاختبارات ناجحة
./vendor/bin/pint --test   # التنسيق نظيف
npm run build              # يبني public/build
```

بعد `npm run build` أضف مجلد `public/build` إلى الكوميت — ملفات الواجهة متتبَّعة في Git عمداً، حتى ينشر الموقع بلا حاجة إلى Node على السيرفر. أداة الفحص تتأكد أن كل ملف في `manifest.json` موجود فعلاً.

> `php artisan rosookh:production-check` **يفشل على جهازك عمداً** لأن `APP_ENV=local` و`APP_DEBUG=true`، ولا تعمل قاعدة MySQL المحلية أحياناً. هذا هو السلوك الصحيح: الأداة مصممة لتفحص سيرفر الإنتاج.

### 3.2 على السيرفر

```bash
# 1. جلب الكود (Git أو رفع أرشيف)
git clone https://github.com/HadeelAbed/-Rosookh.git .
git checkout master

# 2. ملف البيئة: من القالب وليس من .env المحلي
cp .env.production .env
nano .env
```

اضبط في `.env` على الأقل:

```dotenv
APP_NAME="رُسوخ"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rosookh
DB_USERNAME=rosookh_user
DB_PASSWORD=كلمة-مرور-قوية

MAIL_MAILER=smtp
MAIL_HOST=smtp.your-host.com
MAIL_PORT=587
MAIL_USERNAME=no-reply@your-domain.com
MAIL_PASSWORD=كلمة-مرور-البريد
MAIL_FROM_ADDRESS="no-reply@your-domain.com"
FEEDBACK_NOTIFY_EMAIL=your@email.com

SESSION_SECURE_COOKIE=true
```

ثم:

```bash
# 3. مفتاح التطبيق (مرة واحدة فقط لكل بيئة — لا تنسخه من جهازك)
php artisan key:generate --force

# 4. التبعيات
composer install --no-dev --prefer-dist --optimize-autoloader

# 5. قاعدة البيانات
php artisan migrate --force
php artisan db:seed --force        # أول مرة فقط: الأدوار والسور والآيات والتلاوات
php artisan quran:import-kids-content --force   # أول مرة: حكايات السور وتفسير الأطفال (قابل للتكرار)

# 6. التخزين والصلاحيات
php artisan storage:link
chmod -R ug+rwX storage bootstrap/cache
chmod 640 .env

# 7. التخزين المؤقت
php artisan config:cache
php artisan view:cache
php artisan event:cache

# 8. فحص الجاهزية
php artisan rosookh:production-check
```

### 3.3 حساب الإدارة

سجّل حساباً عادياً، ثم ارفع صلاحيته من قاعدة البيانات:

```sql
UPDATE users SET type = 'admin' WHERE email = 'your@email.com';
```

ثم من `/admin/security` فعّل المصادقة الثنائية (إلزامية للوحة الإدارة).
**احذف `admin-password.txt` من جذر المشروع إن كان موجوداً — لا يجب أن يصل السيرفر.**

---

## 4) التحديثات بعد ذلك (كل مرة)

```bash
bash scripts/deploy.sh
```

ما يفعله السكربت بالترتيب:

1. يتحقق من PHP و`.env`.
2. **نسخة احتياطية لقاعدة البيانات** إلى `storage/backups/` (يحتفظ بآخر 14 يوماً).
3. يفعّل وضع الصيانة (الزوار يرون صفحة «نعود بعد قليل»).
4. `git pull --ff-only` للفرع `master`.
5. `composer install --no-dev`.
6. `php artisan migrate --force`.
7. `storage:link` وتنظيف/إعادة بناء الكاش.
8. ضبط الصلاحيات.
9. `rosookh:production-check`.
10. يعيد الموقع للعمل حتى لو فشل أي شيء (`artisan up`).

خيارات:

```bash
BRANCH=main bash scripts/deploy.sh
APP_DIR=/home/user/public_html bash scripts/deploy.sh
PHP_BIN=/usr/bin/php8.3 COMPOSER_BIN=/usr/local/bin/composer bash scripts/deploy.sh
```

### بدون SSH (استضافة cPanel)

نفّذ نفس الخطوات يدوياً من Terminal في cPanel، أو ارفع ملفات `app/`, `resources/`, `routes/`, `database/`, `public/build` فقط ثم:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan view:cache
```

---

## 5) الاستضافة المجانية تماماً (بلا أي دفع)

الاستضافة المجانية التي تشغّل Laravel فعلاً ليست كثيرة. هذه الخيارات الحقيقية مرتبة من الأفضل للأسوأ، والاختيار بينها يعتمد على شيئين: هل تقبل بطاقة للتحقق؟ وهل تحتاج بريداً يعمل؟

| الخيار | مساحة | MySQL | طرفية/SSH | بريد | الملاحظة |
|---|---|---|---|---|---|
| **Oracle Cloud Always Free** | 200GB | نعم (داخل Docker) | نعم (root) | عبر SMTP خارجي | الأفضل لموقع حقيقي. بطاقة للتحقق فقط، بلا خصم |
| **HelioHost (Johnny)** | 1GB | نعم | لا (لكن Plesk Cron ينفّذ artisan) | نعم | تسجيل محدود يومياً، موارد متواضعة |
| **Byet / InfinityFree** | 5GB | نعم | لا | لا في Byet | الأسهل بلا بطاقة، لكن رفع يدوي وبلا بريد |

### 5.1 الأفضل: Oracle Cloud Always Free

يعطيك سيرفر ARM دائماً مجاناً (4 أنوية، 24GB ذاكرة، 200GB قرص) — يكفي الموقع لسنوات. يحتاج بطاقة للتحقق من الهوية فقط (بلا أي خصم)، وقد لا تتوفر سعة ARM في بعض المناطق أوقات الذروة.

```bash
# 1) على السيرفر بعد الدخول بـSSH
sudo apt update && sudo apt install -y docker.io docker-compose-v2 git
sudo systemctl enable --now docker

# 2) الكود
sudo git clone https://github.com/HadeelAbed/-Rosookh.git /srv/rosookh
cd /srv/rosookh

# 3) إعدادات السيرفر
cp .env.example .env.server
nano .env.server
```

اضبط في `.env.server`:

```dotenv
DOMAIN=rosookh.example.com
DB_DATABASE=rosookh
DB_USERNAME=rosookh
DB_PASSWORD=كلمة-مرور-قوية
DB_ROOT_PASSWORD=كلمة-مرور-أقوى
SEED_DATABASE=false
```

```bash
# 4) التشغيل (يبني الصورة ويجلب شهادة SSL تلقائياً)
sudo docker compose -f docker-compose.server.yml up -d --build

# 5) أول مرة فقط: إنشاء الجداول والبيانات
sudo sed -i 's/^SEED_DATABASE=.*/SEED_DATABASE=true/' .env.server
sudo docker compose -f docker-compose.server.yml up -d
# بعد نجاح الاستيراد أرجعه false ثم: docker compose -f docker-compose.server.yml up -d

# 6) نسخة احتياطية
sudo docker compose -f docker-compose.server.yml exec -T mysql \
  sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' | gzip > backup-$(date +%F).sql.gz
```

**لا تنسَ:**
- افتح المنفذين 80 و443 في Security List/Firewall في لوحة Oracle **وأيضاً** داخل السيرفر:
  `sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT` (وكذلك 443)، أو استخدم `ufw`.
- وجّه سجل DNS من نوع `A` للدومين إلى IP العام للسيرفر قبل التشغيل، حتى ينجح Caddy في إصدار الشهادة.
- `APP_KEY` يُولَّد ويُحفظ في الحجم الدائم تلقائياً — لا تضبطه يدوياً.

### 5.2 بلا بطاقة: Byet / InfinityFree

هذه الاستضافة تعطيك PHP 8.3 وMySQL 8 و5GB، لكن **بلا SSH** وحد رفع 10MB وسقف 50 ألف زيارة يومياً، وفي Byet **لا بريد** في الخطة المجانية.

هذه الاستضافة بلا SSH، لذلك أضفت **معهد تركيب من المتصفح** ينفّذ الهجرات والاستيراد بدل الطرفية.

**1) محلياً — ابنِ حزمة الرفع:**

```bash
php scripts/build-release.php
# الناتج: var/releases/rosookh-free-*.zip (كود + vendor + public/build)
```

**2) على الاستضافة:**

1. أنشئ قاعدة MySQL من اللوحة.
2. ارفع الحزمة بـ**FTP** (مدير الملفات محدود بـ10MB) ثم فُكّ الضغط داخل مجلد الموقع. إن كان جذر الموقع هو المجلد الرئيسي، فملف `.htaccess` في الجذر يوجّه كل الطلبات إلى `public/`.
3. انسخ `.env.example` إلى `.env` واضبط:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-subdomain.example.com
APP_KEY=base64:...            # من جهازك: php artisan key:generate --show

DB_HOST=sqlXXX.byetcluster.com
DB_DATABASE=if0_xxxxx_rosookh
DB_USERNAME=if0_xxxxx
DB_PASSWORD=...
SESSION_TABLE=app_sessions

# مفتاح عشوائي 32 حرفاً على الأقل، لمرة واحدة
INSTALL_TOKEN=ضع-هنا-مفتاحاً-عشوائياً-طويلاً-32
```

4. افتح `https://نطاقك/install?token=المفتاح` واضغط «ابدأ التركيب». الخطوات تمشي وحدها: الجداول ← الأدوار والسور ← استيراد الآيات من Quran.com ← روابط الصوت ← الحكايات ← الكاش. الاستيراد يحتاج إنترنت صادراً إلى `api.quran.com`، وقد يستغرق دقيقتين.
5. بعد رسالة الاكتمال: **احذف `INSTALL_TOKEN` من `.env`** (الصفحة تُقفل تلقائياً وتصبح 404 بعد إنشاء `storage/app/installed.lock`).
6. أنشئ حسابك من الموقع، ثم ارفع صلاحيته إلى `admin` عبر phpMyAdmin:

```sql
UPDATE users SET type = 'admin' WHERE email = 'your@email.com';
```

**لو كان استيراد الآيات محجوباً:** جهّز القاعدة محلياً (`php artisan migrate --seed` و`quran:import-kids-content --force`)، ثم `bash scripts/backup-db.sh` واستورد نسخة `.sql.gz` عبر phpMyAdmin بدل خطوة الاستيراد.

**البريد (Brevo مجاناً، 300 رسالة يومياً):** التطبيق يتطلب تحقق بريد للتسجيل. من Brevo ← SMTP & API ← تبويب SMTP خذ القيم:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=          # قيمة Login من صفحة SMTP (غالباً xxxxx@smtp-brevo.com) وليست بريد حسابك
MAIL_PASSWORD=          # SMTP Key يبدأ بـ xsmtpsib-
MAIL_FROM_ADDRESS="your-address@gmail.com"   # يجب أن يكون موثّقاً في Senders & Domains
MAIL_FROM_NAME="رُسوخ"
```

- إن رفض Brevo الدخول (`535 5.7.8 Authentication failed`) فالسبب الأشهر أن `MAIL_USERNAME` بريد الحساب بدل قيمة Login.
- إن حجب المزوّد المنفذ 587 جرّب `MAIL_PORT=2525` أو `465` مع `MAIL_ENCRYPTION=ssl`.
- لا تعدّل `MAIL_*` من لوحة الإدارة؛ هذه القيم في `.env` فقط.

**تحديث الموقع لاحقاً (بلا SSH):**

1. محلياً: عدّل واختبر، ثم `/c/xampp/php/php.exe scripts/build-release.php` لبناء حزمة جديدة.
2. بـFTP ارفع المتغيّر فقط، مع الحفاظ على المسارات:
   - `app/` و`resources/` و`routes/` و`config/` و`database/`.
   - `public/build/` كاملة (أسماء الملفات فيها تحمل بصمة، فلا ترفع ملفاً واحداً).
   - `vendor/` فقط إذا تغيّرت حزمة Composer، و`public/` إذا أضفت صوراً أو صوتاً أو `build`.
3. ادخل بحساب المدير ← **النظام والتحديث** ← «تشغيل الهجرات» (إن ظهر عدد هجرات معلّقة) ← ثم «بناء الكاش».
4. لا ترفع `.env` ولا `storage/app/installed.lock` ولا `public/storage` — تُنشأ على السيرفر وتبقى كما هي.

هكذا لا تحتاج Git ولا طرفية: GitHub يبقى نسخة تاريخك، وFTP هو وسيلة النشر، ولوحة الإدارة تشغّل الهجرات.

### 5.3 الوسط: HelioHost

1GB فقط، لكن فيها Plesk وبريد وMySQL وPHP 8. لا SSH، لكن **Plesk → Scheduled Tasks** ينفّذ أوامر PHP، فيمكنك جدولة:

```bash
/usr/local/bin/php /home/USER/public_html/artisan migrate --force
```

بعدها أوقف المهمة. التسجيل مجاني لكن يُفتح في أوقات محددة ويمتلئ بسرعة.

## 6) بديل: Render + Docker (نشر تلقائي مع كل Push)

نعم، Laravel يعمل على Render داخل Docker، و"ارفع على Git فينشر" هو الوضع الافتراضي (`autoDeploy`). جهّزت لك الملفات، لكن افهم القيد الأساسي أولاً:

> **ريندر لا يوفّر MySQL مُداراً، والخطة المجانية بلا قرص دائم.** التطبيق يحفظ تسجيلات الحكايات و`generated-narration.json` على القرص؛ بدون قرص دائم تختفي مع كل إعادة نشر. الحل الافتراضي هنا: **قرص 1 غيغا + SQLite** على خطة `starter` (~7$ شهرياً). الخطة المجانية تصلح للتجربة فقط (تنام بعد خمول وتفقد الملفات).

### الملفات المضافة

| الملف | الوظيفة |
|---|---|
| `Dockerfile` | ثلاث مراحل: بناء أصول Vite بـNode ← تبعيات Composer ← صورة PHP-FPM + Nginx |
| `docker/entrypoint.sh` | يربط القرص الدائم، يولّد `APP_KEY` ويحفظه، ينشئ قاعدة SQLite، ينفّذ الهجرات والكاش |
| `docker/nginx.conf.template` | Nginx على منفذ Render، وخدمة الأصوات والصور مباشرة |
| `render.yaml` | تعريف الخدمة والقرص والمتغيرات — يكفي ربط المستودع |
| `docker-compose.prod.yml` | تجربة نفس الصورة محلياً قبل النشر |
| `.github/workflows/tests.yml` | اختبارات تلقائية على كل Push و Pull Request |

### الخطوات

1. ارفع هذا التحديث إلى `master`.
2. في Render: **New → Blueprint** واختر المستودع (سيقرأ `render.yaml`).
3. انتظر أول بناء. Health check على `/up`.
4. من **Environment** اضبط بريد SMTP فقط: `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, و`FEEDBACK_NOTIFY_EMAIL` (الأسرار تُدخل في لوحة Render، لا في Git).
5. أول نشر: اجعل `SEED_DATABASE=true`، أعد النشر لإنشاء الأدوار والسور والتلاوات ثم استيراد الحكايات تلقائياً، وبعد نجاحه أرجعها `false`.
6. أنشئ حسابك، ثم ارفع صلاحيته إلى `admin` (انظر 3.3) وفعّل المصادقة الثنائية.
7. أضف دومينك المخصص من **Settings → Custom Domain**؛ Render يضبط HTTPS تلقائياً. بعد ربط الدومين اضبط `APP_URL` في المتغيرات (وإلا استُخدم `RENDER_EXTERNAL_URL`).

بعد ذلك: **كل `git push` إلى `master` = نشر تلقائي.**

### ما يحدث للبيانات

| البيانات | المكان | تبقى بعد النشر؟ |
|---|---|---|
| قاعدة البيانات (SQLite) | `/var/lib/rosookh/database/database.sqlite` | نعم |
| تسجيلات الحكايات | `/var/lib/rosookh/audio-stories` | نعم |
| `generated-narration.json` | `/var/lib/rosookh/storage-app` | نعم |
| `APP_KEY` | `/var/lib/rosookh/app.key` | نعم (تغيّره يفصل الجميع ويُفسد أسرار 2FA) |
| الكاش والسجلات | داخل الحاوية | لا (تُبنى عند كل تشغيل) |

### التبديل إلى MySQL خارجي

التطبيق لا يعتمد على ميزات MySQL خاصة، لكن إن أردت MySQL (Aiven / Railway / استضافتك):

```dotenv
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SESSION_TABLE=app_sessions
```

ثم أعد النشر. **لا تغيّر `SESSION_TABLE`** عن `app_sessions`؛ جدول `sessions` مستخدم لجلسات الحفظ والتسميع في التطبيق نفسه.

### قيود يجب معرفتها

- **نسخة واحدة فقط:** القرص لا يُشارك بين النسخ، فلا ترفع عدد الـInstances. للتوسّع لاحقاً: قاعدة مُدارة + تخزين كائنات (R2/S3) للأصوات.
- **إعادة النشر تقطع الاتصال لثوانٍ**؛ جدولة النشر خارج أوقات الذروة.
- **الرجوع:** Render → Deploys → Rollback، أو `git revert` ثم Push.
- **الاختبارات في CI لا تمنع النشر تلقائياً** إلا إذا فعّلت حماية الفرع (Branch protection → Require status checks) قبل الدمج.
- **قبل أول نشر:** جرّب الصورة محلياً إن كان Docker مثبّتاً:
  ```bash
  docker compose -f docker-compose.prod.yml up --build
  # http://localhost:8080
  ```

## 7) التطوير اليومي دون المساس بالموقع

```bash
# فرع لكل ميزة، لا تعمل على master مباشرة
git checkout -b feature/story-audio

# جرّب محلياً
php artisan test
npm run dev

# ارفع الفرع، راجعه، ثم ادمجه في master
git push -u origin feature/story-audio
```

- **master = ما على الموقع.** لا تدفع إليه تجربة غير مكتملة.
- **التجربة على staging** قبل الإنتاج إن توفر دومين فرعي: نفس خطوات النشر مع `.env` وقاعدة منفصلة.
- **الرجوع السريع (rollback):** ضع وسم قبل كل نشر (`git tag -a v1.2 -m "..." && git push --tags`)، وعند الحاجة:
  `git checkout v1.2 && bash scripts/deploy.sh` — والنسخة الاحتياطية للقاعدة موجودة.
- **أنت تعمل على MySQL محلي متوقف حالياً:** شغّل MySQL من XAMPP قبل أي اختبار يدوي.

### الملفات التي تُنتج على السيرفر

| الملف/المجلد | ملاحظة |
|---|---|
| `public/audio/stories/*` | تسجيلات أولياء الأمور للحكايات. `git pull` لا يحذفها، لكن إذا وصل كوميت بنفس اسم الملف يرفض Git السحب — نزّل التسجيلات الجديدة قبل توليد أصوات محلياً، أو احفظ نسخة منها. |
| `storage/app/generated-narration.json` | متتبَّع في Git: يحدد أي مشهد صوتُه آلي. لا تعدّله على السيرفر. |
| `storage/logs/laravel.log` | لا يُرفع ولا يُنسخ بين البيئات. |
| `storage/app/google-tts-key.txt` | سرّي: لا يُرفع إلى Git ولا يُنسخ إلى السيرفر إلا عند الحاجة. |
| `storage/backups/` | نسخ قاعدة البيانات، مستثناة من Git. |

---

## 8) النسخ الاحتياطي والاسترجاع

```bash
# نسخة يدوية
bash scripts/backup-db.sh

# جدولة يومية (cron) الساعة 3 فجراً
0 3 * * * cd /path/to/rosookh && bash scripts/backup-db.sh >> storage/logs/backup.log 2>&1
```

الاسترجاع:

```bash
gunzip < storage/backups/rosookh-20261205-030000.sql.gz | mysql -u USER -p DB_NAME
```

> انسخ ملفات `public/audio/stories` و`public/images/surah-stories` دورياً إلى مكان خارج السيرفر أيضاً؛ النسخة الاحتياطية للقاعدة لا تحتوي الملفات.

---

## 9) قائمة تحقق قبل الإعلان

- [ ] `php artisan rosookh:production-check` بلا أخطاء حمراء.
- [ ] `APP_ENV=production` و`APP_DEBUG=false`.
- [ ] `APP_URL` هو الدومين الحقيقي بـ`https`.
- [ ] HTTPS يعمل وكل الروابط والأصوات تُحمَّل بلا تحذير «محتوى مختلط».
- [ ] تسجيل الدخول، التسجيل، استعادة كلمة المرور تعمل.
- [ ] بريد التحقق يصل فعلاً.
- [ ] لوحة الإدارة محمية بمصادقة ثنائية.
- [ ] `admin-password.txt` و`.env` غير قابلين للوصول من المتصفح: جرّب `https://your-domain.com/.env` (يجب أن يرد 403 أو 404).
- [ ] نسخة احتياطية حديثة موجودة في `storage/backups`.
- [ ] `storage/logs/laravel.log` بلا أخطاء متكررة.
- [ ] صفحة الحكايات تعرض الحكايات العشرين، والتسميع يعمل بالميكروفون.

---

## 10) أعطال شائعة

| العَرَض | السبب المحتمل | الحل |
|---|---|---|
| 500 بعد النشر | صلاحيات `storage` أو `bootstrap/cache` | `chmod -R ug+rwX storage bootstrap/cache` |
| صفحة بيضاء / 404 لكل الروابط | DocumentRoot على جذر المشروع و`mod_rewrite` معطّل | فعّل `mod_rewrite` أو اضبط الجذر على `public` |
| تسجيل الدخول لا يثبت | `SESSION_SECURE_COOKIE=true` بدون HTTPS | ركّب SSL أو عطّل الخيار مؤقتاً |
| «محتوى مختلط» في الأصوات | `APP_URL` بـ`http` أو أصول مطلقة قديمة | صحّح `APP_URL` ثم `php artisan config:cache` |
| خطأ `Table 'sessions' doesn't exist` | `SESSION_DRIVER=database` والهجرات ناقصة | `php artisan migrate --force` |
| تعديلات لا تظهر | كاش الإعدادات/العروض | `php artisan optimize:clear` ثم أعد البناء |
| رفع صوت كبير يفشل | `upload_max_filesize` / `post_max_size` | ارفعهما إلى 25M في `php.ini` |
