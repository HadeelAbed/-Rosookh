# مخطط قاعدة البيانات - ERD

## نظرة عامة

قاعدة بيانات رُسوخ مبنية على MySQL 8.0 مع 16 جدولاً رئيسياً تغطي:
- المستخدمين والأدوار
- المحتوى القرآني (سور، آيات، تلاوات، ملفات صوتية)
- الحفظ والمراجعة (خطط، جلسات، قائمة مراجعة)
- التحفيز (إنجازات، نقاط، شارات)
- العلاقات الأسرية (ولي الأمر ↔ الأطفال)

---

## الجداول والعلاقات

### 1. المستخدمون والهوية

```
users
├── id (PK)
├── name
├── email (UNIQUE)
├── password
├── type (adult|child|parent|admin)
├── avatar
├── preferences (JSON)
├── email_verified_at
├── last_login_at
├── is_active
├── remember_token
└── timestamps
```

**العلاقات:**
- `users` 1:1 `profiles`
- `users` 1:1 `adult_profiles` (if type=adult)
- `users` 1:1 `child_profiles` (if type=child)
- `users` 1:1 `parent_profiles` (if type=parent)
- `users` N:M `users` via `parent_child` (parent_id, child_id)

---

### 2. الملفات الشخصية

```
profiles
├── id (PK)
├── user_id (FK → users.id, UNIQUE)
├── birth_date
├── gender
├── country
├── city
├── timezone
├── preferred_reciter
├── preferred_riwayah
├── preferred_script
├── notification_preferences (JSON)
├── privacy_settings (JSON)
└── timestamps
```

```
adult_profiles
├── id (PK)
├── user_id (FK → users.id, UNIQUE)
├── goal_type
├── goal_target (JSON)
├── daily_target_ayahs
├── weekly_target_sessions
├── preferred_review_time
├── reminder_enabled
├── reminder_time
├── current_streak
├── longest_streak
├── total_sessions
├── total_ayahs_memorized
├── last_session_at
└── timestamps
```

```
child_profiles
├── id (PK)
├── user_id (FK → users.id, UNIQUE)
├── nickname
├── birth_year
├── avatar_id
├── theme_color
├── companion_id
├── current_level
├── total_points
├── total_stars
├── current_streak
├── longest_streak
├── last_activity_at
├── parent_notes
└── timestamps
```

```
parent_profiles
├── id (PK)
├── user_id (FK → users.id, UNIQUE)
├── notification_preferences (JSON)
├── weekly_report_day
├── weekly_report_time
└── timestamps
```

---

### 3. المحتوى القرآني

```
surahs
├── id (PK)
├── number (UNIQUE, 1-114)
├── name_ar
├── name_en
├── name_transliteration
├── revelation_type (meccan|medinan)
├── ayah_count
├── page_start
├── page_end
├── juz_start
├── juz_end
├── hizb_start
├── hizb_end
├── rub_el_hizb_start
├── rub_el_hizb_end
├── bismillah_pre
├── ruku_count
└── timestamps
```

```
ayahs
├── id (PK)
├── surah_id (FK → surahs.id)
├── number_in_surah
├── number_in_quran (UNIQUE, 1-6236)
├── text_uthmani
├── text_simple
├── text_imlaei
├── page_number
├── juz_number
├── hizb_number
├── rub_el_hizb (1-8)
├── sajdah (boolean)
├── sajdah_type (recommended|obligatory)
├── ruku_number
├── manzil_number (1-7)
├── juz_start_ayah (boolean)
├── hizb_start_ayah (boolean)
├── page_start_ayah (boolean)
└── timestamps
```

**فهارس مهمة:**
- `(surah_id, number_in_surah)` UNIQUE
- `number_in_quran` UNIQUE
- `page_number`, `juz_number`, `hizb_number`, `sajdah`

---

### 4. التلاوات والصوتيات

```
recitations
├── id (PK)
├── slug (UNIQUE)
├── name
├── name_ar
├── style (murattal|mujawwad|teaching)
├── quality
├── source_url
├── license_info
├── is_active
├── is_default
├── sort_order
└── timestamps
```

```
audio_files
├── id (PK)
├── recitation_id (FK → recitations.id)
├── surah_id (FK → surahs.id)
├── ayah_id (FK → ayahs.id, NULLABLE)
├── file_path
├── duration_ms
├── file_size
├── format (mp3)
├── quality
├── checksum
└── timestamps
```

**فهرس فريد:** `(recitation_id, surah_id, ayah_id)` — ملف واحد لكل آية/سورة لكل قارئ

---

### 5. الحفظ والجلسات

```
memorization_plans
├── id (PK)
├── user_id (FK → users.id)
├── name
├── description
├── type (surah|juz|page_range|custom)
├── target_surah_id (FK → surahs.id, NULLABLE)
├── target_juz (NULLABLE)
├── start_page (NULLABLE)
├── end_page (NULLABLE)
├── start_ayah_id (FK → ayahs.id, NULLABLE)
├── end_ayah_id (FK → ayahs.id, NULLABLE)
├── daily_target_ayahs
├── weekly_target_sessions
├── start_date
├── target_end_date
├── actual_end_date
├── status (active|paused|completed|abandoned)
├── settings (JSON)
└── timestamps
```

```
plan_items
├── id (PK)
├── plan_id (FK → memorization_plans.id)
├── surah_id (FK → surahs.id)
├── ayah_start
├── ayah_end
├── ayahs_count
├── target_date
├── order_index
├── status (pending|in_progress|done|needs_review)
├── completed_at
├── session_id (FK → sessions.id, NULLABLE)
└── timestamps
```

**فهرس فريد:** `(plan_id, order_index)`

---

### 6. الجلسات وآيات الجلسة

```
sessions
├── id (PK)
├── user_id (FK → users.id)
├── plan_id (FK → memorization_plans.id, NULLABLE)
├── type (memorize|recite|review|listen)
├── status (in_progress|completed|abandoned)
├── started_at
├── ended_at
├── duration_seconds
├── ayahs_count
├── perfect_count
├── mistakes_count
├── notes
├── audio_path
├── metadata (JSON)
└── timestamps
```

```
session_ayahs
├── id (PK)
├── session_id (FK → sessions.id)
├── ayah_id (FK → ayahs.id)
├── status (memorized|needs_review|skipped)
├── attempts
├── is_perfect (boolean)
├── audio_path
├── notes
├── review_due_at
└── timestamps
```

**فهرس فريد:** `(session_id, ayah_id)`

---

### 7. قائمة المراجعة

```
review_queue
├── id (PK)
├── user_id (FK → users.id)
├── ayah_id (FK → ayahs.id)
├── source_session_id (FK → sessions.id, NULLABLE)
├── source_plan_item_id (FK → plan_items.id, NULLABLE)
├── due_date
├── interval_days
├── ease_factor (decimal, default 2.5)
├── repetitions
├── last_reviewed_at
├── last_rating (0-5)
├── status (due|overdue|completed|suspended)
└── timestamps
```

**فهرس فريد:** `(user_id, ayah_id, source_session_id)`

---

### 8. الإنجازات والتحفيز

```
achievements
├── id (PK)
├── user_id (FK → users.id)
├── type (milestone|streak|completion|quality|fun|review|listening)
├── badge_key
├── title
├── description
├── icon
├── points_awarded
├── metadata (JSON)
├── earned_at
└── timestamps
```

**فهرس فريد:** `(user_id, badge_key, earned_at)` — منع التكرار

---

### 9. العلاقات الأسرية

```
parent_child
├── id (PK)
├── parent_id (FK → users.id)
├── child_id (FK → users.id)
├── status (pending|active|revoked)
├── invitation_token (UNIQUE)
├── approved_at
├── revoked_at
├── relationship (father|mother|guardian|teacher)
└── timestamps
```

**فهرس فريد:** `(parent_id, child_id)`

---

## مخطط العلاقات المرئي

```
users (1) ───── (1) profiles
  │
  ├── (1) ───── (1) adult_profiles
  ├── (1) ───── (1) child_profiles
  ├── (1) ───── (1) parent_profiles
  │
  ├── (N) ───── (M) users [parent_child]
  │      parent_id ──────────────────┐
  │      child_id ───────────────────┘
  │
  ├── (1) ───── (N) memorization_plans
  │                                    │
  │                                    ├── (1) ───── (N) plan_items
  │                                    │                        │
  │                                    │                        ├── (N) ───── (1) surahs
  │                                    │                        └── (N) ───── (1) ayahs
  │                                    │
  │                                    └── (1) ───── (N) sessions
  │                                                         │
  │                                                         ├── (N) ───── (1) session_ayahs
  │                                                         │                        └── (N) ───── (1) ayahs
  │                                                         │
  │                                                         └── (1) ───── (N) review_queue
  │                                                                      │
  │                                                                      └── (N) ───── (1) ayahs
  │
  ├── (N) ───── (N) achievements
  │
  └── (N) ───── (M) users [parent_child]
         parent_id ────────────────┐
         child_id ─────────────────┘

surahs (1) ───── (N) ayahs
  │
  └── (1) ───── (N) audio_files (surah-level)

ayahs (1) ───── (N) audio_files (ayah-level)

recitations (1) ───── (N) audio_files
```

---

## الفهارس الاستراتيجية

| الجدول | الفهرس | الغرض |
|---------|---------|-------|
| users | `email` (UNIQUE) | تسجيل الدخول |
| users | `type, is_active` | فلترة لوحة التحكم |
| ayahs | `surah_id, number_in_surah` (UNIQUE) | وصول سريع للآية |
| ayahs | `number_in_quran` (UNIQUE) | ترقيم قرآني |
| ayahs | `page_number, juz_number, hizb_number` | تنقل بالمصحف |
| audio_files | `recitation_id, surah_id, ayah_id` (UNIQUE) | ملف صوتي واحد |
| plan_items | `plan_id, order_index` (UNIQUE) | ترتيب الخطة |
| plan_items | `plan_id, status` | فلترة المهام |
| sessions | `user_id, type` | جلسات المستخدم |
| sessions | `user_id, status` | جلسات مكتملة/جارية |
| session_ayahs | `session_id, ayah_id` (UNIQUE) | آية واحدة لكل جلسة |
| review_queue | `user_id, status, due_date` | مراجعات مستحقة |
| review_queue | `user_id, ayah_id, source_session_id` (UNIQUE) | منع تكرار المراجعة |
| achievements | `user_id, badge_key, earned_at` (UNIQUE) | منع تكرار الشارة |
| parent_child | `parent_id, child_id` (UNIQUE) | علاقة واحدة |

---

## ملاحظات التصميم

1. **Soft Deletes:** غير مستخدمة - نستخدم `is_active` و `status` للحذف المنطقي
2. **JSON Columns:** للإعدادات المرنة (`preferences`, `settings`, `metadata`)
3. **Timestamps:** في جميع الجداول للمراجعة والتدقيق
4. **Foreign Keys:** مع `cascadeOnDelete` للسلامة المرجعية
5. **Indexes:** محسنة للاستعلامات الشائعة (dashboard, search, navigation)
6. **Unique Constraints:** تمنع البيانات المكررة على مستوى التطبيق