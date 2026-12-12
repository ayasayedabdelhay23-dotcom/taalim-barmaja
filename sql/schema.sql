-- ============================================================
--  تصميم موقع إلكتروني لتعليم البرمجة
--  بنية قاعدة البيانات (MySQL / MariaDB) + utf8mb4
--  الجداول مرتبة حسب مخازن البيانات في مخطط DFD (الفصل الثاني):
--    D1 المستخدمين   D2 الكورسات   D3 الدروس   D4 تسجيل الطلاب
--    D5 التمارين والنتائج   D6 الشهادات
--  طريقة الاستخدام: phpMyAdmin > Import > اختاري الملف > Go
-- ============================================================

CREATE DATABASE IF NOT EXISTS taalim_barmaja
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE taalim_barmaja;

-- D1: جدول بيانات المستخدمين (طلاب + مسؤول الموقع)
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(80)  NOT NULL,
    username      VARCHAR(40)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    address       VARCHAR(190) DEFAULT NULL,
    role          ENUM('student','admin') NOT NULL DEFAULT 'student',
    status        ENUM('active','blocked') NOT NULL DEFAULT 'active',
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D2: جدول الكورسات
CREATE TABLE IF NOT EXISTS courses (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    field_id     INT UNSIGNED DEFAULT NULL,
    name         VARCHAR(160) NOT NULL,
    slug         VARCHAR(80)  DEFAULT NULL,
    description  VARCHAR(400) NOT NULL,
    level        ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_courses_slug (slug),
    KEY idx_courses_level (level),
    KEY idx_courses_field (field_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D3: جدول الدروس ومحتواها
CREATE TABLE IF NOT EXISTS lessons (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id        INT UNSIGNED NOT NULL,
    module_id        INT UNSIGNED DEFAULT NULL,
    title            VARCHAR(160) NOT NULL,
    summary          VARCHAR(300) NOT NULL,
    video_url        VARCHAR(300) DEFAULT NULL,
    video_path       VARCHAR(255) DEFAULT NULL,
    youtube_id       VARCHAR(20) DEFAULT NULL,
    body             MEDIUMTEXT NOT NULL,
    objectives       TEXT DEFAULT NULL,
    example_code     MEDIUMTEXT DEFAULT NULL,
    exercise_text    TEXT DEFAULT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    position         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_published     TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_lessons_course (course_id),
    CONSTRAINT fk_lessons_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D4: جدول تسجيل الطلاب (الالتحاق بالكورس)
CREATE TABLE IF NOT EXISTS enrollments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    course_id   INT UNSIGNED NOT NULL,
    enrolled_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_enrollment (user_id, course_id),
    CONSTRAINT fk_enroll_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_enroll_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D4: تقدّم الطالب في الدروس
CREATE TABLE IF NOT EXISTS lesson_progress (
    user_id      INT UNSIGNED NOT NULL,
    lesson_id    INT UNSIGNED NOT NULL,
    completed_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, lesson_id),
    CONSTRAINT fk_progress_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D5: جدول التمارين والنتائج (أسئلة الاختيار من متعدد)
CREATE TABLE IF NOT EXISTS exercises (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    lesson_id      INT UNSIGNED NOT NULL,
    question       VARCHAR(400) NOT NULL,
    option_1       VARCHAR(200) NOT NULL,
    option_2       VARCHAR(200) NOT NULL,
    option_3       VARCHAR(200) NOT NULL,
    option_4       VARCHAR(200) NOT NULL,
    correct_option TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_exercises_lesson (lesson_id),
    CONSTRAINT fk_exercises_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D5: نتائج التمارين
CREATE TABLE IF NOT EXISTS exercise_results (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    lesson_id  INT UNSIGNED NOT NULL,
    score      SMALLINT UNSIGNED NOT NULL,
    total      SMALLINT UNSIGNED NOT NULL,
    taken_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_results_user_lesson (user_id, lesson_id),
    CONSTRAINT fk_results_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_results_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- D6: جدول الشهادات
CREATE TABLE IF NOT EXISTS certificates (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id   INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    code      VARCHAR(30) NOT NULL,
    issued_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_certificate (user_id, course_id),
    UNIQUE KEY uq_certificate_code (code),
    CONSTRAINT fk_cert_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_cert_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ملاحظة: حساب مسؤول الموقع بيتعمل من سطر الأوامر:
--   php install/cli-install.php
-- ومفيش أي كلمة سر افتراضية في الملف ده.

-- ------------------------------------------------------------
-- D2 (إضافة): مجالات البرمجة — كل مجال بيحتوي كورسات
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fields (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(120) NOT NULL,
    slug         VARCHAR(80)  NOT NULL,
    tagline      VARCHAR(200) NOT NULL,
    description  VARCHAR(500) NOT NULL,
    icon         VARCHAR(12)  DEFAULT NULL,
    position     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fields_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D7: مرجع لغات البرمجة
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS languages (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60) NOT NULL,
    slug        VARCHAR(60) NOT NULL,
    difficulty  VARCHAR(20) NOT NULL,
    use_case    VARCHAR(200) NOT NULL,
    description VARCHAR(400) NOT NULL,
    position    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_languages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D8: المسارات الوظيفية
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS career_paths (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title       VARCHAR(120) NOT NULL,
    slug        VARCHAR(80) NOT NULL,
    description VARCHAR(400) NOT NULL,
    steps       VARCHAR(500) NOT NULL,
    position    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_careers_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- D9: تمارين الكود (الطالب يكتب كود ويتنفّذ)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS code_exercises (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    lesson_id       INT UNSIGNED NOT NULL,
    prompt          VARCHAR(500) NOT NULL,
    starter_code    TEXT NOT NULL,
    expected_output VARCHAR(500) NOT NULL,
    language        ENUM('python','php') NOT NULL DEFAULT 'python',
    position        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_code_lesson (lesson_id),
    CONSTRAINT fk_code_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D10: تسليمات الكود ونتايجها
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS code_submissions (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    code_exercise_id INT UNSIGNED NOT NULL,
    code             TEXT NOT NULL,
    output           TEXT NOT NULL,
    passed           TINYINT(1) NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sub_user (user_id),
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_ex   FOREIGN KEY (code_exercise_id) REFERENCES code_exercises (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D11: رسايل صفحة اتصل بنا
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(80) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    subject    VARCHAR(160) NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_messages_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D12: وحدات الكورس (منهج مرتب)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS modules (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id INT UNSIGNED NOT NULL,
    title     VARCHAR(160) NOT NULL,
    summary   VARCHAR(300) NOT NULL,
    position  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_modules_course (course_id),
    CONSTRAINT fk_modules_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- D13: امتحان آخر الكورس + نتايجه
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS course_quiz_questions (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id      INT UNSIGNED NOT NULL,
    question       VARCHAR(400) NOT NULL,
    option_1       VARCHAR(200) NOT NULL,
    option_2       VARCHAR(200) NOT NULL,
    option_3       VARCHAR(200) NOT NULL,
    option_4       VARCHAR(200) NOT NULL,
    correct_option TINYINT UNSIGNED NOT NULL DEFAULT 1,
    explanation    VARCHAR(400) DEFAULT NULL,
    position       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_cq_course (course_id),
    CONSTRAINT fk_cq_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_quiz_results (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    course_id  INT UNSIGNED NOT NULL,
    score      SMALLINT UNSIGNED NOT NULL,
    total      SMALLINT UNSIGNED NOT NULL,
    taken_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cqr_user (user_id, course_id),
    CONSTRAINT fk_cqr_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id VARCHAR(64)  NOT NULL,
    user_id    INT UNSIGNED DEFAULT NULL,
    question   VARCHAR(500) NOT NULL,
    answer     TEXT DEFAULT NULL,
    sources    TEXT DEFAULT NULL,
    status     VARCHAR(20)  NOT NULL DEFAULT 'ok',
    reviewed   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_ai_status (status),
    KEY idx_ai_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_cache (
    question_hash CHAR(64) NOT NULL,
    question      VARCHAR(500) NOT NULL,
    answer        TEXT NOT NULL,
    sources       TEXT DEFAULT NULL,
    layer         VARCHAR(20) NOT NULL DEFAULT 'retrieval',
    hits          INT UNSIGNED NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (question_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_documents (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind       VARCHAR(20)  NOT NULL,
    source_id  INT UNSIGNED DEFAULT NULL,
    course_id  INT UNSIGNED DEFAULT NULL,
    title      VARCHAR(200) NOT NULL,
    url        VARCHAR(200) NOT NULL,
    content    MEDIUMTEXT   NOT NULL,
    content_norm MEDIUMTEXT NOT NULL,
    updated_at DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_doc_kind (kind),
    FULLTEXT KEY ft_doc (content_norm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_faq (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question     VARCHAR(300) NOT NULL,
    answer       TEXT NOT NULL,
    position     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    updated_at   DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
