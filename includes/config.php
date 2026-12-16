<?php
// config.php - يُضاف في أول كل صفحة: جلسة + اتصال بقاعدة البيانات + دوال مساعدة
session_start();

// الجلسة تنتهي بعد 30 دقيقة بدون نشاط (NFR-7)
if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 1800) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_active'] = time();

// ---------- الاتصال بقاعدة البيانات (SQLite: ملف واحد، ما بدو تثبيت) ----------
$db = new PDO('sqlite:' . __DIR__ . '/../data/pawhome.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA foreign_keys = ON');

// ---------- إنشاء الجداول أول مرة ----------
$db->exec("CREATE TABLE IF NOT EXISTS users (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    name     TEXT NOT NULL,
    email    TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role     TEXT NOT NULL DEFAULT 'user'      -- user أو admin
)");
$db->exec("CREATE TABLE IF NOT EXISTS pets (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    type        TEXT NOT NULL,                 -- Dog / Cat / Bird
    breed       TEXT,
    age         TEXT,
    gender      TEXT,
    image_url   TEXT,
    description TEXT,
    status      TEXT NOT NULL DEFAULT 'Available'   -- Available أو Adopted
)");
$db->exec("CREATE TABLE IF NOT EXISTS requests (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    pet_id     INTEGER NOT NULL REFERENCES pets(id),
    message    TEXT NOT NULL,
    status     TEXT NOT NULL DEFAULT 'Pending', -- Pending / Approved / Rejected / Cancelled
    created_at TEXT NOT NULL
)");

// ---------- بيانات تجريبية (تنضاف مرة وحدة بس) ----------
if ($db->query('SELECT COUNT(*) FROM users')->fetchColumn() == 0) {
    $ins = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $ins->execute(['Admin', 'admin@paws.com', password_hash('admin', PASSWORD_DEFAULT), 'admin']);
    $ins->execute(['Sara',  'user@paws.com',  password_hash('user',  PASSWORD_DEFAULT), 'user']);

    $ins = $db->prepare('INSERT INTO pets (name, type, breed, age, gender, description) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute(['Max',     'Dog',  'Golden Retriever', '2 yrs', 'Male',   'Friendly and playful. Loves long walks and fetch.']);
    $ins->execute(['Luna',    'Cat',  'Siamese',          '1 yr',  'Female', 'Calm and cuddly. Perfect for a quiet home.']);
    $ins->execute(['Charlie', 'Dog',  'Beagle',           '8 mo',  'Male',   'A curious puppy full of energy.']);
    $ins->execute(['Kiwi',    'Bird', 'Budgerigar',       '6 mo',  'Female', 'A cheerful little bird that loves to sing.']);
}

// ---------- دوال مساعدة ----------

// تحويل النص لشكل آمن قبل عرضه (يمنع هجمات <script>) (NFR-6)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function is_logged_in() { return isset($_SESSION['user']); }
function is_admin()     { return is_logged_in() && $_SESSION['user']['role'] === 'admin'; }

// يسمح فقط للمستخدم العادي، غير هيك يرجّعه لصفحة Login (FR-9)
function require_user() {
    if (!is_logged_in() || $_SESSION['user']['role'] !== 'user') {
        header('Location: index.php');
        exit;
    }
}

// يسمح فقط للأدمن (NFR-5)
function require_admin() {
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

// رسالة تظهر مرة وحدة بعد إعادة التوجيه
function set_flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function get_flash() {
    if (!isset($_SESSION['flash'])) return '';
    [$msg, $type] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="msg ' . e($type) . '">' . e($msg) . '</div>';
}

// ايموجي حسب نوع الحيوان (يُستخدم كصورة بديلة) (FR-16)
function pet_emoji($type) {
    return ['Dog' => '🐶', 'Cat' => '🐱', 'Bird' => '🐦'][$type] ?? '🐾';
}

// يرسم صورة الحيوان، وإذا الرابط ما اشتغل يظهر الايموجي بداله
function pet_image($pet) {
    $emoji = pet_emoji($pet['type']);
    $html  = '<div class="pet-img">';
    if (!empty($pet['image_url'])) {
        $html .= '<img src="' . e($pet['image_url']) . '" alt="' . e($pet['name']) . '" '
               . 'onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\'">'
               . '<span class="emoji" style="display:none">' . $emoji . '</span>';
    } else {
        $html .= '<span class="emoji">' . $emoji . '</span>';
    }
    return $html . '</div>';
}

// لون/شكل الـ badge حسب الحالة
function badge($status) {
    return '<span class="badge ' . strtolower(e($status)) . '">' . e($status) . '</span>';
}
