<?php
require_once __DIR__ . '/../config/security.php';
initSecureSession();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_middleware.php';

$currentUser = requireWebAdmin();
$pdo = getDbConnection();

// HELPER FUNCTION
function linesToJson($text) {
    if (empty(trim($text))) return null;
    $lines = array_filter(array_map('trim', explode("\n", $text)));
    return json_encode(array_values($lines), JSON_UNESCAPED_UNICODE);
}

function jsonToLines($jsonStr) {
    if (empty($jsonStr)) return '';
    $arr = json_decode($jsonStr, true);
    if (!is_array($arr)) return $jsonStr;
    return implode("\n", $arr);
}

// HELPER UPLOAD FOTO DARI FILE EXPLORER KE FOLDER /uploads/exercises/
function handleExerciseImageUpload($fileInputName = 'image_file') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileInputName];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
        return false;
    }

    $uploadDir = __DIR__ . '/../uploads/exercises/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $newFileName = 'ex_' . time() . '_' . substr($cleanName, 0, 20) . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return '/uploads/exercises/' . $newFileName;
    }

    return false;
}

// ─── PROSES AKSI POST (CREATE / UPDATE / DELETE) ─────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $_SESSION['flash_error'] = "Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman.";
        header('Location: exercises.php');
        exit();
    }

    $action = $_POST['action'] ?? '';

    // DELETE EXERCISE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM exercises WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_success'] = "Latihan berhasil dihapus.";
        }
        header('Location: exercises.php');
        exit();
    }

    // CREATE ATAU UPDATE
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug) && !empty($name)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    }

    $nameId = trim($_POST['name_id'] ?? $name);
    $muscleGroup = $_POST['muscle_group'] ?? 'chest';
    $muscleGroupLabel = $_POST['muscle_group_label'] ?? ucfirst($muscleGroup);
    $difficulty = $_POST['difficulty'] ?? 'beginner';
    $difficultyLabel = $_POST['difficulty_label'] ?? ucfirst($difficulty);
    $equipment = $_POST['equipment'] ?? 'none';
    $equipmentLabel = $_POST['equipment_label'] ?? 'Tanpa Alat';
    $sets = (int)($_POST['sets'] ?? 3);
    $reps = trim($_POST['reps'] ?? '10-12');
    $restSeconds = (int)($_POST['rest_seconds'] ?? 60);
    $duration = trim($_POST['duration'] ?? '8-10 menit');

    // Proses Foto: Prioritaskan upload dari File Explorer jika ada file yang dipilih
    $uploadedImage = handleExerciseImageUpload('image_file');
    if ($uploadedImage === false) {
        $_SESSION['flash_error'] = "Format file foto tidak didukung! Gunakan format JPG, PNG, WEBP, atau GIF.";
        $redir = ($action === 'create') ? 'exercises.php?action=create' : 'exercises.php?edit=' . (int)($_POST['id'] ?? 0);
        header('Location: ' . $redir);
        exit();
    } elseif ($uploadedImage !== null) {
        $image = $uploadedImage;
    } else {
        $image = trim($_POST['image'] ?? '');
        // Jika input URL kosong dan saat update ada foto lama, pertahankan foto lama
        if (empty($image) && !empty($_POST['existing_image'])) {
            $image = trim($_POST['existing_image']);
        }
    }

    $description = trim($_POST['description'] ?? '');

    $instructions = linesToJson($_POST['instructions'] ?? '');
    $commonMistakes = linesToJson($_POST['common_mistakes'] ?? '');
    $tips = linesToJson($_POST['tips'] ?? '');
    $secondaryMuscles = linesToJson($_POST['secondary_muscles'] ?? '');

    if ($action === 'create') {
        // Cek keunikan slug
        $chk = $pdo->prepare("SELECT id FROM exercises WHERE slug = :slug");
        $chk->execute([':slug' => $slug]);
        if ($chk->fetch()) {
            $_SESSION['flash_error'] = "Slug '{$slug}' sudah digunakan. Gunakan slug lain.";
            header('Location: exercises.php?action=create');
            exit();
        }

        $stmt = $pdo->prepare("
            INSERT INTO exercises (
                slug, name, name_id, muscle_group, muscle_group_label, secondary_muscles,
                difficulty, difficulty_label, equipment, equipment_label, sets, reps,
                rest_seconds, duration, image, description, instructions, common_mistakes, tips
            ) VALUES (
                :slug, :name, :name_id, :muscle_group, :muscle_group_label, :secondary_muscles,
                :difficulty, :difficulty_label, :equipment, :equipment_label, :sets, :reps,
                :rest_seconds, :duration, :image, :description, :instructions, :common_mistakes, :tips
            )
        ");
        $stmt->execute([
            ':slug' => $slug,
            ':name' => $name,
            ':name_id' => $nameId,
            ':muscle_group' => $muscleGroup,
            ':muscle_group_label' => $muscleGroupLabel,
            ':secondary_muscles' => $secondaryMuscles,
            ':difficulty' => $difficulty,
            ':difficulty_label' => $difficultyLabel,
            ':equipment' => $equipment,
            ':equipment_label' => $equipmentLabel,
            ':sets' => $sets,
            ':reps' => $reps,
            ':rest_seconds' => $restSeconds,
            ':duration' => $duration,
            ':image' => $image,
            ':description' => $description,
            ':instructions' => $instructions,
            ':common_mistakes' => $commonMistakes,
            ':tips' => $tips,
        ]);
        $_SESSION['flash_success'] = "Latihan '{$name}' berhasil ditambahkan!";
        header('Location: exercises.php');
        exit();

    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE exercises SET
                slug = :slug,
                name = :name,
                name_id = :name_id,
                muscle_group = :muscle_group,
                muscle_group_label = :muscle_group_label,
                secondary_muscles = :secondary_muscles,
                difficulty = :difficulty,
                difficulty_label = :difficulty_label,
                equipment = :equipment,
                equipment_label = :equipment_label,
                sets = :sets,
                reps = :reps,
                rest_seconds = :rest_seconds,
                duration = :duration,
                image = :image,
                description = :description,
                instructions = :instructions,
                common_mistakes = :common_mistakes,
                tips = :tips
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $id,
            ':slug' => $slug,
            ':name' => $name,
            ':name_id' => $nameId,
            ':muscle_group' => $muscleGroup,
            ':muscle_group_label' => $muscleGroupLabel,
            ':secondary_muscles' => $secondaryMuscles,
            ':difficulty' => $difficulty,
            ':difficulty_label' => $difficultyLabel,
            ':equipment' => $equipment,
            ':equipment_label' => $equipmentLabel,
            ':sets' => $sets,
            ':reps' => $reps,
            ':rest_seconds' => $restSeconds,
            ':duration' => $duration,
            ':image' => $image,
            ':description' => $description,
            ':instructions' => $instructions,
            ':common_mistakes' => $commonMistakes,
            ':tips' => $tips,
        ]);
        $_SESSION['flash_success'] = "Latihan '{$name}' berhasil diperbarui!";
        header('Location: exercises.php');
        exit();
    }
}

$pageTitle = 'Manajemen Latihan (Exercises)';
require_once __DIR__ . '/partials/header.php';

// ─── AMBIL DATA EDIT JIKA DIMINTA ────────────────────────────
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM exercises WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editItem = $stmt->fetch();
}
$isCreating = isset($_GET['action']) && $_GET['action'] === 'create';

// ─── QUERY DAFTAR LATIHAN ────────────────────────────────────
$filterMuscle = $_GET['muscle'] ?? 'all';
$filterDifficulty = $_GET['difficulty'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM exercises WHERE 1=1";
$params = [];

if ($filterMuscle !== 'all' && !empty($filterMuscle)) {
    $sql .= " AND muscle_group = :muscle";
    $params[':muscle'] = $filterMuscle;
}
if ($filterDifficulty !== 'all' && !empty($filterDifficulty)) {
    $sql .= " AND difficulty = :difficulty";
    $params[':difficulty'] = $filterDifficulty;
}
if (!empty($search)) {
    $sql .= " AND (name LIKE :s OR name_id LIKE :s OR description LIKE :s)";
    $params[':s'] = "%{$search}%";
}
$sql .= " ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exercises = $stmt->fetchAll();
?>

<!-- FORM MODAL / PANEL JIKA SEDANG TAMBAH ATAU EDIT -->
<?php if ($isCreating || $editItem): ?>
<div class="mb-8 bg-dark-900 border border-slate-700/80 rounded-2xl p-6 shadow-2xl">
    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-800">
        <div>
            <h2 class="text-lg font-black text-white flex items-center gap-2">
                <i data-lucide="<?= $editItem ? 'pencil' : 'plus-circle' ?>" class="w-5 h-5 text-emerald-400"></i>
                <?= $editItem ? 'Edit Latihan: ' . htmlspecialchars($editItem['name']) : 'Tambah Latihan Baru' ?>
            </h2>
            <p class="text-xs text-slate-400">Lengkapi formulir di bawah ini untuk menyimpan latihan ke database.</p>
        </div>
        <a href="exercises.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1 transition">
            <i data-lucide="x" class="w-4 h-4"></i> Batal
        </a>
    </div>

    <form method="POST" action="exercises.php" enctype="multipart/form-data" class="space-y-5">
        <?= getCsrfField() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?>
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Nama Latihan (EN) *</label>
                <input type="text" name="name" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required placeholder="Contoh: Diamond Push-Up"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Nama Indonesia</label>
                <input type="text" name="name_id" value="<?= htmlspecialchars($editItem['name_id'] ?? '') ?>" placeholder="Contoh: Push-Up Berlian"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Slug (URL) *</label>
                <input type="text" name="slug" value="<?= htmlspecialchars($editItem['slug'] ?? '') ?>" placeholder="diamond-push-up"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Kelompok Otot</label>
                <select name="muscle_group" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
                    <?php
                    $muscles = [
                        'chest' => 'Dada',
                        'back' => 'Punggung',
                        'shoulders' => 'Bahu',
                        'arms' => 'Lengan',
                        'core' => 'Perut (Core)',
                        'legs' => 'Kaki',
                        'glutes' => 'Bokong',
                        'cardio' => 'Kardio'
                    ];
                    $currentMuscle = $editItem['muscle_group'] ?? 'chest';
                    foreach ($muscles as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $currentMuscle === $val ? 'selected' : '' ?>><?= $lbl ?> (<?= $val ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Tingkat Kesulitan</label>
                <select name="difficulty" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
                    <?php
                    $diffs = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjutan'];
                    $currDiff = $editItem['difficulty'] ?? 'beginner';
                    foreach ($diffs as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $currDiff === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Peralatan</label>
                <select name="equipment" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
                    <?php
                    $eqs = ['none' => 'Tanpa Alat', 'dumbbell' => 'Dumbbell', 'band' => 'Resistance Band'];
                    $currEq = $editItem['equipment'] ?? 'none';
                    foreach ($eqs as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $currEq === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Sets / Reps / Istirahat</label>
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" name="sets" value="<?= htmlspecialchars($editItem['sets'] ?? 3) ?>" placeholder="Set" title="Sets"
                           class="w-full px-2 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-center text-white">
                    <input type="text" name="reps" value="<?= htmlspecialchars($editItem['reps'] ?? '10-12') ?>" placeholder="Reps" title="Reps"
                           class="w-full px-2 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-center text-white">
                    <input type="number" name="rest_seconds" value="<?= htmlspecialchars($editItem['rest_seconds'] ?? 60) ?>" placeholder="Detik" title="Rest (detik)"
                           class="w-full px-2 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-center text-white">
                </div>
            </div>
        </div>

        <!-- PENGATURAN FOTO LATIHAN (FILE EXPLORER / LOCAL UPLOAD & URL) -->
        <div class="bg-dark-950/70 p-4 rounded-2xl border border-slate-800 space-y-3">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-emerald-400">
                    Foto / Gambar Latihan
                </label>
                <p class="text-[11px] text-slate-400">
                    Pilih file foto dari File Explorer komputer Anda (otomatis disimpan ke folder <code class="text-emerald-400 font-mono">backend-fithome/uploads/exercises/</code>) atau masukkan link URL gambar eksternal.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <!-- Opsi 1: Upload File Explorer -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="folder-open" class="w-3.5 h-3.5 text-emerald-400"></i> Ambil dari File Explorer (Lokal)
                    </label>
                    <input type="file" name="image_file" id="exercise_image_file" accept="image/png,image/jpeg,image/webp,image/gif"
                           class="w-full px-3 py-2 bg-dark-900 border border-dashed border-slate-700 hover:border-emerald-500 rounded-xl text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-500/20 file:text-emerald-400 hover:file:bg-emerald-500/30 transition cursor-pointer"
                           onchange="previewExerciseImage(this)">
                    <p class="text-[10px] text-slate-500 mt-1">Format didukung: JPG, PNG, WEBP, GIF</p>
                </div>

                <!-- Opsi 2: Input URL Eksternal -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="link" class="w-3.5 h-3.5 text-blue-400"></i> Atau Gunakan URL Gambar
                    </label>
                    <input type="text" name="image" id="exercise_image_url" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>" placeholder="https://... atau /uploads/exercises/..."
                           class="w-full px-3.5 py-2 bg-dark-900 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-emerald-500"
                           oninput="previewUrlImage(this.value)">
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>">
                </div>
            </div>

            <!-- Preview Foto -->
            <div id="image_preview_box" class="pt-2 flex items-center gap-4 <?= empty($editItem['image']) ? 'hidden' : '' ?>">
                <div class="relative w-20 h-20 rounded-xl overflow-hidden bg-slate-800 border border-slate-700 shrink-0">
                    <img id="image_preview_img" src="<?= htmlspecialchars($editItem['image'] ?? '') ?>" alt="Preview" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/100x100/1e293b/94a3b8?text=Foto';">
                </div>
                <div>
                    <p class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i data-lucide="image" class="w-3.5 h-3.5 text-emerald-400"></i> Pratinjau Foto
                    </p>
                    <p id="image_preview_name" class="text-[11px] text-slate-400 break-all max-w-md mt-0.5"><?= htmlspecialchars($editItem['image'] ?? 'Belum ada foto yang dipilih') ?></p>
                </div>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Estimasi Durasi</label>
            <input type="text" name="duration" value="<?= htmlspecialchars($editItem['duration'] ?? '8–10 menit') ?>" placeholder="8–10 menit"
                   class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Deskripsi Singkat</label>
            <textarea name="description" rows="2" class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                    Instruksi Langkah Gerakan
                    <span class="block text-[10px] text-slate-500 font-normal">1 baris = 1 langkah</span>
                </label>
                <textarea name="instructions" rows="5" placeholder="Mulai posisi plank...&#10;Turunkan dada...&#10;Dorong kembali ke atas..."
                          class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-emerald-500"><?= htmlspecialchars(jsonToLines($editItem['instructions'] ?? '')) ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                    Kesalahan Umum
                    <span class="block text-[10px] text-slate-500 font-normal">1 baris = 1 kesalahan</span>
                </label>
                <textarea name="common_mistakes" rows="5" placeholder="Pinggul turun...&#10;Menahan napas..."
                          class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-emerald-500"><?= htmlspecialchars(jsonToLines($editItem['common_mistakes'] ?? '')) ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                    Tips Efektif
                    <span class="block text-[10px] text-slate-500 font-normal">1 baris = 1 tips</span>
                </label>
                <textarea name="tips" rows="5" placeholder="Tarik lantai terpisah...&#10;Fokus kontraksi..."
                          class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-emerald-500"><?= htmlspecialchars(jsonToLines($editItem['tips'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
            <a href="exercises.php" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-black font-bold text-sm shadow-lg shadow-emerald-500/20 flex items-center gap-2 transition">
                <i data-lucide="save" class="w-4 h-4"></i> Simpan Latihan
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- HEADER FILTER & SEARCH -->
<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 mb-6">
    <div class="flex flex-wrap items-center gap-3">
        <!-- Search -->
        <form method="GET" action="exercises.php" class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3 top-3"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama latihan..."
                   class="pl-9 pr-4 py-2 bg-dark-900 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 w-56">
        </form>

        <!-- Filter Otot -->
        <form method="GET" action="exercises.php" id="filterForm">
            <select name="muscle" onchange="document.getElementById('filterForm').submit()"
                    class="px-3 py-2 bg-dark-900 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-emerald-500">
                <option value="all">Semua Otot</option>
                <option value="chest" <?= $filterMuscle === 'chest' ? 'selected' : '' ?>>Dada (Chest)</option>
                <option value="back" <?= $filterMuscle === 'back' ? 'selected' : '' ?>>Punggung (Back)</option>
                <option value="shoulders" <?= $filterMuscle === 'shoulders' ? 'selected' : '' ?>>Bahu (Shoulders)</option>
                <option value="arms" <?= $filterMuscle === 'arms' ? 'selected' : '' ?>>Lengan (Arms)</option>
                <option value="core" <?= $filterMuscle === 'core' ? 'selected' : '' ?>>Perut (Core)</option>
                <option value="legs" <?= $filterMuscle === 'legs' ? 'selected' : '' ?>>Kaki (Legs)</option>
            </select>
        </form>
    </div>

    <a href="exercises.php?action=create" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-black font-bold text-xs shadow-lg shadow-emerald-500/20 transition">
        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Latihan Baru
    </a>
</div>

<!-- DATA TABLE -->
<div class="bg-dark-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-semibold">
                <tr>
                    <th class="py-3.5 px-4">Latihan</th>
                    <th class="py-3.5 px-4">Target Otot</th>
                    <th class="py-3.5 px-4">Kesulitan</th>
                    <th class="py-3.5 px-4">Alat</th>
                    <th class="py-3.5 px-4">Sets / Reps</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php if (!empty($exercises)): ?>
                    <?php foreach ($exercises as $ex): ?>
                        <tr class="hover:bg-slate-800/30 transition">
                            <!-- Latihan / Nama & Gambar -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($ex['image'])): ?>
                                        <img src="<?= htmlspecialchars($ex['image']) ?>" alt="" class="w-10 h-10 rounded-lg object-cover bg-slate-800 shrink-0" onerror="this.onerror=null; this.src='https://placehold.co/100x100/1e293b/94a3b8?text=Fit';">
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 shrink-0">
                                            <i data-lucide="dumbbell" class="w-5 h-5"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <p class="font-bold text-white"><?= htmlspecialchars($ex['name']) ?></p>
                                        <p class="text-[11px] text-slate-400"><?= htmlspecialchars($ex['name_id'] ?: $ex['slug']) ?></p>
                                    </div>
                                </div>
                            </td>

                            <!-- Muscle Group -->
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-800 text-slate-300 capitalize">
                                    <?= htmlspecialchars($ex['muscle_group']) ?>
                                </span>
                            </td>

                            <!-- Difficulty -->
                            <td class="py-3 px-4">
                                <?php
                                $diffColors = [
                                    'beginner' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                    'intermediate' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                                    'advanced' => 'bg-rose-500/10 text-rose-400 border-rose-500/20'
                                ];
                                $c = $diffColors[$ex['difficulty']] ?? 'bg-slate-800 text-slate-300';
                                ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border <?= $c ?> capitalize">
                                    <?= htmlspecialchars($ex['difficulty']) ?>
                                </span>
                            </td>

                            <!-- Equipment -->
                            <td class="py-3 px-4 text-slate-300">
                                <?= htmlspecialchars($ex['equipment_label'] ?: $ex['equipment']) ?>
                            </td>

                            <!-- Sets / Reps -->
                            <td class="py-3 px-4 text-slate-300 font-mono text-[11px]">
                                <?= $ex['sets'] ?> set &times; <?= htmlspecialchars($ex['reps']) ?>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="exercises.php?edit=<?= $ex['id'] ?>" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>
                                    <form method="POST" action="exercises.php" onsubmit="return confirm('Apakah Anda yakin ingin menghapus latihan \'<?= htmlspecialchars(addslashes($ex['name'])) ?>\'?');" class="inline">
                                        <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $ex['id'] ?>">
                                        <button type="submit" class="p-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400 transition" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500 text-xs">
                            Tidak ada data latihan yang cocok dengan kriteria filter.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function previewExerciseImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewBox = document.getElementById('image_preview_box');
            const previewImg = document.getElementById('image_preview_img');
            const previewName = document.getElementById('image_preview_name');
            if (previewBox && previewImg) {
                previewImg.src = e.target.result;
                previewBox.classList.remove('hidden');
                if (previewName) {
                    previewName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB) — siap diunggah ke /uploads/exercises/';
                }
            }
        };
        reader.readAsDataURL(file);
    }
}

function previewUrlImage(url) {
    const previewBox = document.getElementById('image_preview_box');
    const previewImg = document.getElementById('image_preview_img');
    const previewName = document.getElementById('image_preview_name');
    if (url && url.trim().length > 0) {
        if (previewImg) previewImg.src = url;
        if (previewBox) previewBox.classList.remove('hidden');
        if (previewName) previewName.textContent = url;
    }
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
