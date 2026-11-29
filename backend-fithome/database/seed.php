<?php
/**
 * FitHome - Database Migration & Seeder Script
 * Dapat dijalankan via CLI: php database/seed.php
 * Atau via Browser: http://localhost/backend-fithome/database/seed.php
 */

require_once __DIR__ . '/../config/database.php';

// Atur header jika dibuka via browser
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
    echo "<pre style='font-family: monospace; background: #0f172a; color: #38bdf8; padding: 20px; border-radius: 8px;'>";
}

function logMsg($msg) {
    echo "[ " . date('Y-m-d H:i:s') . " ] " . $msg . "\n";
}

try {
    logMsg("Memulai migrasi & seeder FitHome Database...");

    // Coba koneksi database (buat database jika belum ada)
    $pdo = getDbConnection(true);
    $driver = DB_DRIVER;
    logMsg("Koneksi database berhasil menggunakan driver: {$driver}");

    // 1. BUAT TABEL USERS
    logMsg("Membuat tabel users...");
    if ($driver === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'user',
                avatar TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_address TEXT NOT NULL,
                email TEXT NOT NULL,
                attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                is_success INTEGER NOT NULL DEFAULT 0
            );
            CREATE INDEX IF NOT EXISTS idx_login_ip ON login_attempts (ip_address, attempted_at);
            CREATE INDEX IF NOT EXISTS idx_login_email ON login_attempts (email, attempted_at);
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `users` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(100) NOT NULL,
                `email` VARCHAR(150) NOT NULL UNIQUE,
                `password` VARCHAR(255) NOT NULL,
                `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
                `avatar` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `login_attempts` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `ip_address` VARCHAR(45) NOT NULL,
                `email` VARCHAR(150) NOT NULL,
                `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `is_success` TINYINT(1) NOT NULL DEFAULT 0,
                INDEX `idx_login_ip` (`ip_address`, `attempted_at`),
                INDEX `idx_login_email` (`email`, `attempted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    // 2. BUAT TABEL EXERCISES
    logMsg("Membuat tabel exercises...");
    if ($driver === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exercises (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                name_id TEXT DEFAULT '',
                muscle_group TEXT NOT NULL,
                muscle_group_label TEXT DEFAULT '',
                secondary_muscles TEXT DEFAULT NULL,
                difficulty TEXT NOT NULL,
                difficulty_label TEXT DEFAULT '',
                equipment TEXT NOT NULL,
                equipment_label TEXT DEFAULT '',
                sets INTEGER DEFAULT 3,
                reps TEXT DEFAULT '10-12',
                rest_seconds INTEGER DEFAULT 60,
                duration TEXT DEFAULT '8-10 menit',
                image TEXT DEFAULT NULL,
                description TEXT DEFAULT NULL,
                instructions TEXT DEFAULT NULL,
                common_mistakes TEXT DEFAULT NULL,
                tips TEXT DEFAULT NULL,
                easier TEXT DEFAULT NULL,
                harder TEXT DEFAULT NULL,
                tags TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `exercises` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `slug` VARCHAR(100) NOT NULL UNIQUE,
                `name` VARCHAR(150) NOT NULL,
                `name_id` VARCHAR(150) DEFAULT '',
                `muscle_group` VARCHAR(50) NOT NULL,
                `muscle_group_label` VARCHAR(50) DEFAULT '',
                `secondary_muscles` TEXT DEFAULT NULL,
                `difficulty` VARCHAR(50) NOT NULL,
                `difficulty_label` VARCHAR(50) DEFAULT '',
                `equipment` VARCHAR(50) NOT NULL,
                `equipment_label` VARCHAR(50) DEFAULT '',
                `sets` INT DEFAULT 3,
                `reps` VARCHAR(50) DEFAULT '10-12',
                `rest_seconds` INT DEFAULT 60,
                `duration` VARCHAR(50) DEFAULT '8-10 menit',
                `image` TEXT DEFAULT NULL,
                `description` TEXT DEFAULT NULL,
                `instructions` TEXT DEFAULT NULL,
                `common_mistakes` TEXT DEFAULT NULL,
                `tips` TEXT DEFAULT NULL,
                `easier` TEXT DEFAULT NULL,
                `harder` TEXT DEFAULT NULL,
                `tags` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    // 3. BUAT TABEL PROGRAMS
    logMsg("Membuat tabel programs...");
    if ($driver === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS programs (
                id TEXT PRIMARY KEY,
                slug TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                subtitle TEXT DEFAULT '',
                description TEXT DEFAULT NULL,
                target TEXT DEFAULT NULL,
                difficulty TEXT NOT NULL,
                difficulty_label TEXT DEFAULT '',
                days_per_week INTEGER DEFAULT 3,
                session_duration TEXT DEFAULT '30-40 menit',
                total_weeks INTEGER DEFAULT 4,
                image TEXT DEFAULT NULL,
                tags TEXT DEFAULT NULL,
                goals TEXT DEFAULT NULL,
                schedule TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `programs` (
                `id` VARCHAR(100) NOT NULL PRIMARY KEY,
                `slug` VARCHAR(100) NOT NULL UNIQUE,
                `name` VARCHAR(150) NOT NULL,
                `subtitle` VARCHAR(255) DEFAULT '',
                `description` TEXT DEFAULT NULL,
                `target` TEXT DEFAULT NULL,
                `difficulty` VARCHAR(50) NOT NULL,
                `difficulty_label` VARCHAR(50) DEFAULT '',
                `days_per_week` INT DEFAULT 3,
                `session_duration` VARCHAR(50) DEFAULT '30-40 menit',
                `total_weeks` INT DEFAULT 4,
                `image` TEXT DEFAULT NULL,
                `tags` TEXT DEFAULT NULL,
                `goals` TEXT DEFAULT NULL,
                `schedule` LONGTEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    // 4. BUAT TABEL ARTICLES
    logMsg("Membuat tabel articles...");
    if ($driver === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS articles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                category TEXT NOT NULL,
                category_label TEXT DEFAULT '',
                title TEXT NOT NULL,
                summary TEXT DEFAULT NULL,
                image TEXT DEFAULT NULL,
                read_time TEXT DEFAULT '4 menit',
                content TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `articles` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `slug` VARCHAR(100) NOT NULL UNIQUE,
                `category` VARCHAR(50) NOT NULL,
                `category_label` VARCHAR(50) DEFAULT '',
                `title` VARCHAR(255) NOT NULL,
                `summary` TEXT DEFAULT NULL,
                `image` TEXT DEFAULT NULL,
                `read_time` VARCHAR(50) DEFAULT '4 menit',
                `content` LONGTEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    // SEED USERS
    logMsg("Memeriksa / menyisipkan akun pengguna...");
    $stmtUser = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    
    // Default Admin
    $stmtUser->execute([':email' => 'admin@fithome.id']);
    if ($stmtUser->fetchColumn() == 0) {
        $insertUser = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
        $insertUser->execute([
            ':name' => 'Administrator FitHome',
            ':email' => 'admin@fithome.id',
            ':password' => password_hash('admin123', PASSWORD_DEFAULT),
            ':role' => 'admin'
        ]);
        logMsg("✔ Akun Admin dibuat: admin@fithome.id (password: admin123)");
    }

    // Admin Akhsan
    $stmtUser->execute([':email' => 'akhsankeduaa@gmail.com']);
    if ($stmtUser->fetchColumn() == 0) {
        $insertUser = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
        $insertUser->execute([
            ':name' => 'Akhsan (Admin)',
            ':email' => 'akhsankeduaa@gmail.com',
            ':password' => password_hash('admin123', PASSWORD_DEFAULT),
            ':role' => 'admin'
        ]);
        logMsg("✔ Akun Admin dibuat: akhsankeduaa@gmail.com (password: admin123)");
    }

    // Default User
    $stmtUser->execute([':email' => 'user@fithome.id']);
    if ($stmtUser->fetchColumn() == 0) {
        $insertUser = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
        $insertUser->execute([
            ':name' => 'User FitHome',
            ':email' => 'user@fithome.id',
            ':password' => password_hash('user123', PASSWORD_DEFAULT),
            ':role' => 'user'
        ]);
        logMsg("✔ Akun User dibuat: user@fithome.id (password: user123)");
    }

    // LOAD SEED DATA JSON
    $seedFile = __DIR__ . '/../seed_data.json';
    if (!file_exists($seedFile)) {
        throw new Exception("File seed_data.json tidak ditemukan di {$seedFile}");
    }
    $seedJson = json_decode(file_get_contents($seedFile), true);

    // SEED EXERCISES
    $exCount = $pdo->query("SELECT COUNT(*) FROM exercises")->fetchColumn();
    if ($exCount == 0 && !empty($seedJson['exercises'])) {
        logMsg("Menyisipkan " . count($seedJson['exercises']) . " exercises...");
        $stmtEx = $pdo->prepare("
            INSERT INTO exercises (
                slug, name, name_id, muscle_group, muscle_group_label, secondary_muscles,
                difficulty, difficulty_label, equipment, equipment_label, sets, reps,
                rest_seconds, duration, image, description, instructions, common_mistakes,
                tips, easier, harder, tags
            ) VALUES (
                :slug, :name, :name_id, :muscle_group, :muscle_group_label, :secondary_muscles,
                :difficulty, :difficulty_label, :equipment, :equipment_label, :sets, :reps,
                :rest_seconds, :duration, :image, :description, :instructions, :common_mistakes,
                :tips, :easier, :harder, :tags
            )
        ");

        foreach ($seedJson['exercises'] as $ex) {
            $stmtEx->execute([
                ':slug' => $ex['slug'],
                ':name' => $ex['name'],
                ':name_id' => $ex['nameId'] ?? $ex['name'],
                ':muscle_group' => $ex['muscleGroup'],
                ':muscle_group_label' => $ex['muscleGroupLabel'] ?? '',
                ':secondary_muscles' => is_array($ex['secondaryMuscles'] ?? null) ? json_encode($ex['secondaryMuscles'], JSON_UNESCAPED_UNICODE) : null,
                ':difficulty' => $ex['difficulty'],
                ':difficulty_label' => $ex['difficultyLabel'] ?? '',
                ':equipment' => $ex['equipment'] ?? 'none',
                ':equipment_label' => $ex['equipmentLabel'] ?? 'Tanpa Alat',
                ':sets' => $ex['sets'] ?? 3,
                ':reps' => $ex['reps'] ?? '10-12',
                ':rest_seconds' => $ex['restSeconds'] ?? 60,
                ':duration' => $ex['duration'] ?? '8-10 menit',
                ':image' => $ex['image'] ?? '',
                ':description' => $ex['description'] ?? '',
                ':instructions' => is_array($ex['instructions'] ?? null) ? json_encode($ex['instructions'], JSON_UNESCAPED_UNICODE) : null,
                ':common_mistakes' => is_array($ex['commonMistakes'] ?? null) ? json_encode($ex['commonMistakes'], JSON_UNESCAPED_UNICODE) : null,
                ':tips' => is_array($ex['tips'] ?? null) ? json_encode($ex['tips'], JSON_UNESCAPED_UNICODE) : null,
                ':easier' => is_array($ex['easier'] ?? null) ? json_encode($ex['easier'], JSON_UNESCAPED_UNICODE) : null,
                ':harder' => is_array($ex['harder'] ?? null) ? json_encode($ex['harder'], JSON_UNESCAPED_UNICODE) : null,
                ':tags' => is_array($ex['tags'] ?? null) ? json_encode($ex['tags'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }
        logMsg("✔ Berhasil menyisipkan data exercises.");
    } else {
        logMsg("ℹ Exercises sudah memiliki {$exCount} data, melewati seeder exercises.");
    }

    // SEED PROGRAMS
    $prCount = $pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn();
    if ($prCount == 0 && !empty($seedJson['programs'])) {
        logMsg("Menyisipkan " . count($seedJson['programs']) . " programs...");
        $stmtPr = $pdo->prepare("
            INSERT INTO programs (
                id, slug, name, subtitle, description, target, difficulty, difficulty_label,
                days_per_week, session_duration, total_weeks, image, tags, goals, schedule
            ) VALUES (
                :id, :slug, :name, :subtitle, :description, :target, :difficulty, :difficulty_label,
                :days_per_week, :session_duration, :total_weeks, :image, :tags, :goals, :schedule
            )
        ");

        foreach ($seedJson['programs'] as $pr) {
            $stmtPr->execute([
                ':id' => $pr['id'] ?? $pr['slug'],
                ':slug' => $pr['slug'],
                ':name' => $pr['name'],
                ':subtitle' => $pr['subtitle'] ?? '',
                ':description' => $pr['description'] ?? '',
                ':target' => $pr['target'] ?? '',
                ':difficulty' => $pr['difficulty'] ?? 'beginner',
                ':difficulty_label' => $pr['difficultyLabel'] ?? '',
                ':days_per_week' => $pr['daysPerWeek'] ?? 3,
                ':session_duration' => $pr['sessionDuration'] ?? '30-40 menit',
                ':total_weeks' => $pr['totalWeeks'] ?? 4,
                ':image' => $pr['image'] ?? '',
                ':tags' => is_array($pr['tags'] ?? null) ? json_encode($pr['tags'], JSON_UNESCAPED_UNICODE) : null,
                ':goals' => is_array($pr['goals'] ?? null) ? json_encode($pr['goals'], JSON_UNESCAPED_UNICODE) : null,
                ':schedule' => is_array($pr['schedule'] ?? null) ? json_encode($pr['schedule'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }
        logMsg("✔ Berhasil menyisipkan data programs.");
    } else {
        logMsg("ℹ Programs sudah memiliki {$prCount} data, melewati seeder programs.");
    }

    // SEED ARTICLES
    $arCount = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    if ($arCount == 0 && !empty($seedJson['articles'])) {
        logMsg("Menyisipkan " . count($seedJson['articles']) . " articles...");
        $stmtAr = $pdo->prepare("
            INSERT INTO articles (
                slug, category, category_label, title, summary, image, read_time, content
            ) VALUES (
                :slug, :category, :category_label, :title, :summary, :image, :read_time, :content
            )
        ");

        foreach ($seedJson['articles'] as $ar) {
            $stmtAr->execute([
                ':slug' => $ar['slug'],
                ':category' => $ar['category'],
                ':category_label' => $ar['categoryLabel'] ?? ucfirst($ar['category']),
                ':title' => $ar['title'],
                ':summary' => $ar['summary'] ?? '',
                ':image' => $ar['image'] ?? '',
                ':read_time' => $ar['readTime'] ?? $ar['read_time'] ?? '4 menit',
                ':content' => is_array($ar['content'] ?? null) ? json_encode($ar['content'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }
        logMsg("✔ Berhasil menyisipkan data articles.");
    } else {
        logMsg("ℹ Articles sudah memiliki {$arCount} data, melewati seeder articles.");
    }

    logMsg("==================================================");
    logMsg("🎉 Migrasi dan Seeder FitHome BERHASIL SELESAI!");
    logMsg("==================================================");

} catch (Throwable $e) {
    logMsg("❌ ERROR: " . $e->getMessage());
    if (php_sapi_name() === 'cli') {
        exit(1);
    }
}

if (php_sapi_name() !== 'cli') {
    echo "</pre>";
    echo "<div style='font-family: sans-serif; margin-top: 15px;'>";
    echo "<a href='../admin/' style='padding: 10px 20px; background: #0284c7; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;'>Buka Panel Admin FitHome &rarr;</a> ";
    echo "<a href='../' style='padding: 10px 20px; background: #334155; color: white; text-decoration: none; border-radius: 6px; margin-left: 10px;'>Buka Dokumentasi API &rarr;</a>";
    echo "</div>";
}
