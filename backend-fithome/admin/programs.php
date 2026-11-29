<?php
require_once __DIR__ . '/../config/security.php';
initSecureSession();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_middleware.php';

$currentUser = requireWebAdmin();
$pdo = getDbConnection();

// ─── PROSES AKSI POST (CREATE / UPDATE / DELETE) ─────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $_SESSION['flash_error'] = "Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman.";
        header('Location: programs.php');
        exit();
    }

    $action = $_POST['action'] ?? '';

    // DELETE PROGRAM
    if ($action === 'delete') {
        $id = trim($_POST['id'] ?? '');
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM programs WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_success'] = "Program berhasil dihapus.";
        }
        header('Location: programs.php');
        exit();
    }

    // CREATE ATAU UPDATE
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug) && !empty($name)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    }
    $id = trim($_POST['id'] ?? $slug);
    $subtitle = trim($_POST['subtitle'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $target = trim($_POST['target'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'beginner';
    $difficultyLabel = $_POST['difficulty_label'] ?? ucfirst($difficulty);
    $daysPerWeek = (int)($_POST['days_per_week'] ?? 3);
    $sessionDuration = trim($_POST['session_duration'] ?? '30-40 menit');
    $totalWeeks = (int)($_POST['total_weeks'] ?? 4);
    $image = trim($_POST['image'] ?? '');

    // Tags & Goals dari string koma / baris baru
    $tagsRaw = trim($_POST['tags'] ?? '');
    $tagsArr = array_filter(array_map('trim', explode(',', $tagsRaw)));
    $tags = json_encode(array_values($tagsArr), JSON_UNESCAPED_UNICODE);

    $goalsRaw = trim($_POST['goals'] ?? '');
    $goalsArr = array_filter(array_map('trim', explode(',', $goalsRaw)));
    $goals = json_encode(array_values($goalsArr), JSON_UNESCAPED_UNICODE);

    // Schedule: bisa JSON langsung atau tetap raw jika sudah valid
    $scheduleRaw = trim($_POST['schedule'] ?? '');
    $schedule = null;
    if (!empty($scheduleRaw)) {
        $testJson = json_decode($scheduleRaw, true);
        if ($testJson !== null) {
            $schedule = $scheduleRaw;
        } else {
            $schedule = json_encode([['day' => 'Default', 'exercises' => $scheduleRaw]], JSON_UNESCAPED_UNICODE);
        }
    }

    if ($action === 'create') {
        $chk = $pdo->prepare("SELECT id FROM programs WHERE id = :id OR slug = :slug");
        $chk->execute([':id' => $id, ':slug' => $slug]);
        if ($chk->fetch()) {
            $_SESSION['flash_error'] = "Program dengan ID/Slug tersebut sudah ada.";
            header('Location: programs.php?action=create');
            exit();
        }

        $stmt = $pdo->prepare("
            INSERT INTO programs (
                id, slug, name, subtitle, description, target, difficulty, difficulty_label,
                days_per_week, session_duration, total_weeks, image, tags, goals, schedule
            ) VALUES (
                :id, :slug, :name, :subtitle, :description, :target, :difficulty, :difficulty_label,
                :days_per_week, :session_duration, :total_weeks, :image, :tags, :goals, :schedule
            )
        ");
        $stmt->execute([
            ':id' => $id,
            ':slug' => $slug,
            ':name' => $name,
            ':subtitle' => $subtitle,
            ':description' => $description,
            ':target' => $target,
            ':difficulty' => $difficulty,
            ':difficulty_label' => $difficultyLabel,
            ':days_per_week' => $daysPerWeek,
            ':session_duration' => $sessionDuration,
            ':total_weeks' => $totalWeeks,
            ':image' => $image,
            ':tags' => $tags,
            ':goals' => $goals,
            ':schedule' => $schedule,
        ]);
        $_SESSION['flash_success'] = "Program '{$name}' berhasil ditambahkan!";
        header('Location: programs.php');
        exit();

    } elseif ($action === 'update') {
        $targetId = trim($_POST['target_id'] ?? $id);
        $stmt = $pdo->prepare("
            UPDATE programs SET
                slug = :slug,
                name = :name,
                subtitle = :subtitle,
                description = :description,
                target = :target,
                difficulty = :difficulty,
                difficulty_label = :difficulty_label,
                days_per_week = :days_per_week,
                session_duration = :session_duration,
                total_weeks = :total_weeks,
                image = :image,
                tags = :tags,
                goals = :goals,
                schedule = :schedule
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $targetId,
            ':slug' => $slug,
            ':name' => $name,
            ':subtitle' => $subtitle,
            ':description' => $description,
            ':target' => $target,
            ':difficulty' => $difficulty,
            ':difficulty_label' => $difficultyLabel,
            ':days_per_week' => $daysPerWeek,
            ':session_duration' => $sessionDuration,
            ':total_weeks' => $totalWeeks,
            ':image' => $image,
            ':tags' => $tags,
            ':goals' => $goals,
            ':schedule' => $schedule,
        ]);
        $_SESSION['flash_success'] = "Program '{$name}' berhasil diperbarui!";
        header('Location: programs.php');
        exit();
    }
}

$pageTitle = 'Manajemen Program Workout';
require_once __DIR__ . '/partials/header.php';

// ─── AMBIL DATA EDIT ─────────────────────────────────────────
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = trim($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editItem = $stmt->fetch();
}
$isCreating = isset($_GET['action']) && $_GET['action'] === 'create';

// ─── LIST SEMUA PROGRAM ──────────────────────────────────────
$stmt = $pdo->query("SELECT * FROM programs ORDER BY name ASC");
$programs = $stmt->fetchAll();
?>

<!-- FORM CREATE / EDIT -->
<?php if ($isCreating || $editItem): ?>
<div class="mb-8 bg-dark-900 border border-slate-700/80 rounded-2xl p-6 shadow-2xl">
    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-800">
        <div>
            <h2 class="text-lg font-black text-white flex items-center gap-2">
                <i data-lucide="<?= $editItem ? 'pencil' : 'plus-circle' ?>" class="w-5 h-5 text-blue-400"></i>
                <?= $editItem ? 'Edit Program: ' . htmlspecialchars($editItem['name']) : 'Tambah Program Baru' ?>
            </h2>
            <p class="text-xs text-slate-400">Atur paket rencana latihan terstruktur mingguan.</p>
        </div>
        <a href="programs.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1 transition">
            <i data-lucide="x" class="w-4 h-4"></i> Batal
        </a>
    </div>

    <form method="POST" action="programs.php" class="space-y-5">
        <?= getCsrfField() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?>
            <input type="hidden" name="target_id" value="<?= htmlspecialchars($editItem['id']) ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Nama Program *</label>
                <input type="text" name="name" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required placeholder="Contoh: Full Body Starter"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Sub-judul (Tagline)</label>
                <input type="text" name="subtitle" value="<?= htmlspecialchars($editItem['subtitle'] ?? '') ?>" placeholder="Mulai dari nol, bangun fondasi kekuatan."
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">ID / Slug *</label>
                <input type="text" name="slug" value="<?= htmlspecialchars($editItem['slug'] ?? '') ?>" required placeholder="full-body-starter"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Level Kesulitan</label>
                <select name="difficulty" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
                    <option value="beginner" <?= ($editItem['difficulty'] ?? '') === 'beginner' ? 'selected' : '' ?>>Pemula (Beginner)</option>
                    <option value="intermediate" <?= ($editItem['difficulty'] ?? '') === 'intermediate' ? 'selected' : '' ?>>Menengah (Intermediate)</option>
                    <option value="advanced" <?= ($editItem['difficulty'] ?? '') === 'advanced' ? 'selected' : '' ?>>Lanjutan (Advanced)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Hari / Minggu</label>
                <input type="number" name="days_per_week" value="<?= htmlspecialchars($editItem['days_per_week'] ?? 3) ?>" min="1" max="7"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Durasi per Sesi</label>
                <input type="text" name="session_duration" value="<?= htmlspecialchars($editItem['session_duration'] ?? '30–40 menit') ?>" placeholder="30–40 menit"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Total Durasi (Minggu)</label>
                <input type="number" name="total_weeks" value="<?= htmlspecialchars($editItem['total_weeks'] ?? 4) ?>" min="1"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">URL Gambar Cover</label>
                <input type="url" name="image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>" placeholder="https://..."
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Target Capaian</label>
                <input type="text" name="target" value="<?= htmlspecialchars($editItem['target'] ?? '') ?>" placeholder="Membangun kebiasaan latihan dan kekuatan dasar..."
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <?php
                $tagsDecoded = !empty($editItem['tags']) ? json_decode($editItem['tags'], true) : [];
                $tagsStr = is_array($tagsDecoded) ? implode(', ', $tagsDecoded) : ($editItem['tags'] ?? '');
                ?>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Tags (Pisahkan dengan koma)</label>
                <input type="text" name="tags" value="<?= htmlspecialchars($tagsStr) ?>" placeholder="Pemula, 3 Hari/Minggu, Berat Tubuh"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
            <div>
                <?php
                $goalsDecoded = !empty($editItem['goals']) ? json_decode($editItem['goals'], true) : [];
                $goalsStr = is_array($goalsDecoded) ? implode(', ', $goalsDecoded) : ($editItem['goals'] ?? '');
                ?>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Goals (Pisahkan dengan koma)</label>
                <input type="text" name="goals" value="<?= htmlspecialchars($goalsStr) ?>" placeholder="Kekuatan Dasar, Kebugaran Umum"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Deskripsi Lengkap</label>
            <textarea name="description" rows="3" class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-blue-500"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                Struktur Jadwal (Schedule JSON)
                <span class="block text-[10px] text-slate-500 font-normal">Format array of days: [{ day: "Senin", focus: "...", exercises: [...] }]</span>
            </label>
            <textarea name="schedule" rows="6" class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-xs font-mono text-emerald-400 focus:outline-none focus:border-blue-500"><?= htmlspecialchars($editItem['schedule'] ?? '') ?></textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
            <a href="programs.php" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-500 hover:bg-blue-400 text-black font-bold text-sm shadow-lg shadow-blue-500/20 flex items-center gap-2 transition">
                <i data-lucide="save" class="w-4 h-4"></i> Simpan Program
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- TOP ACTION -->
<div class="flex items-center justify-between mb-6">
    <p class="text-xs text-slate-400">Total <?= count($programs) ?> program workout terdaftar.</p>
    <a href="programs.php?action=create" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-500 hover:bg-blue-400 text-black font-bold text-xs shadow-lg shadow-blue-500/20 transition">
        <i data-lucide="plus" class="w-4 h-4"></i> Tambah Program Baru
    </a>
</div>

<!-- PROGRAM CARDS GRID -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($programs as $pr): ?>
        <div class="bg-dark-900 border border-slate-800 rounded-2xl overflow-hidden hover:border-slate-700 transition flex flex-col justify-between shadow-xl">
            <div>
                <?php if (!empty($pr['image'])): ?>
                    <div class="h-40 overflow-hidden relative">
                        <img src="<?= htmlspecialchars($pr['image']) ?>" alt="" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-dark-900 via-transparent to-transparent"></div>
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-black/60 backdrop-blur border border-white/10 text-white">
                            <?= htmlspecialchars($pr['difficulty']) ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="p-5">
                    <h3 class="font-bold text-base text-white mb-1"><?= htmlspecialchars($pr['name']) ?></h3>
                    <p class="text-xs text-slate-400 line-clamp-2 mb-4"><?= htmlspecialchars($pr['subtitle'] ?: $pr['description']) ?></p>

                    <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-800 text-center mb-4">
                        <div>
                            <span class="block text-[10px] uppercase text-slate-500 font-bold">Hari / Mgg</span>
                            <span class="text-xs font-bold text-white"><?= $pr['days_per_week'] ?> hari</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase text-slate-500 font-bold">Durasi</span>
                            <span class="text-xs font-bold text-white"><?= htmlspecialchars($pr['session_duration']) ?></span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase text-slate-500 font-bold">Total</span>
                            <span class="text-xs font-bold text-white"><?= $pr['total_weeks'] ?> minggu</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-dark-950/60 border-t border-slate-800 flex items-center justify-end gap-2">
                <a href="programs.php?edit=<?= urlencode($pr['id']) ?>" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1 transition">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                </a>
                <form method="POST" action="programs.php" onsubmit="return confirm('Hapus program \'<?= htmlspecialchars(addslashes($pr['name'])) ?>\'?');" class="inline">
                    <?= getCsrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($pr['id']) ?>">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400 text-xs font-semibold flex items-center gap-1 transition">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
