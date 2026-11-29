<?php
$pageTitle = 'Dashboard Overview';
require_once __DIR__ . '/partials/header.php';

try {
    $pdo = getDbConnection();

    // Hitung jumlah
    $totalExercises = (int)$pdo->query("SELECT COUNT(*) FROM exercises")->fetchColumn();
    $totalPrograms = (int)$pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn();
    $totalArticles = (int)$pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // Data terbaru
    $recentExercises = $pdo->query("SELECT id, name, slug, muscle_group, difficulty, image FROM exercises ORDER BY id DESC LIMIT 5")->fetchAll();
    $recentArticles = $pdo->query("SELECT id, title, slug, category, created_at FROM articles ORDER BY id DESC LIMIT 5")->fetchAll();

} catch (Throwable $e) {
    logSecurityException('AdminDashboard', $e);
    $dbError = 'Terjadi gangguan saat mengambil data ringkasan. Silakan periksa koneksi database.';
}
?>

<?php if (isset($dbError)): ?>
    <div class="mb-8 p-5 bg-red-500/10 border border-red-500/30 rounded-2xl text-red-400">
        <h3 class="font-bold text-base mb-1 flex items-center gap-2">
            <i data-lucide="database" class="w-5 h-5"></i> Database Belum Dikonfigurasi / Belum Berjalan
        </h3>
        <p class="text-sm text-slate-300 mb-3"><?= htmlspecialchars($dbError) ?></p>
        <a href="../setup.php" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-500 text-black font-bold text-xs rounded-lg hover:bg-emerald-400 transition">
            <i data-lucide="play" class="w-4 h-4"></i> Jalankan Setup & Migrasi Otomatis
        </a>
    </div>
<?php endif; ?>

<!-- STATS CARDS -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Card Exercises -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Latihan</span>
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                <i data-lucide="dumbbell" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="text-3xl font-black text-white"><?= $totalExercises ?? 0 ?></div>
        <div class="mt-2 text-xs text-slate-400 flex items-center justify-between">
            <span>Katalog gerakan kebugaran</span>
            <a href="exercises.php" class="text-emerald-400 font-semibold hover:underline">Kelola &rarr;</a>
        </div>
    </div>

    <!-- Card Programs -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Program Workout</span>
            <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center">
                <i data-lucide="calendar" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="text-3xl font-black text-white"><?= $totalPrograms ?? 0 ?></div>
        <div class="mt-2 text-xs text-slate-400 flex items-center justify-between">
            <span>Rencana latihan terstruktur</span>
            <a href="programs.php" class="text-blue-400 font-semibold hover:underline">Kelola &rarr;</a>
        </div>
    </div>

    <!-- Card Articles -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Artikel Nutrisi</span>
            <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center">
                <i data-lucide="newspaper" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="text-3xl font-black text-white"><?= $totalArticles ?? 0 ?></div>
        <div class="mt-2 text-xs text-slate-400 flex items-center justify-between">
            <span>Edukasi & gizi kebugaran</span>
            <a href="articles.php" class="text-purple-400 font-semibold hover:underline">Kelola &rarr;</a>
        </div>
    </div>

    <!-- Card Users -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-5 hover:border-slate-700 transition">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pengguna</span>
            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="text-3xl font-black text-white"><?= $totalUsers ?? 0 ?></div>
        <div class="mt-2 text-xs text-slate-400 flex items-center justify-between">
            <span>Akun terdaftar</span>
            <a href="users.php" class="text-amber-400 font-semibold hover:underline">Kelola &rarr;</a>
        </div>
    </div>
</div>

<!-- QUICK ACTIONS -->
<div class="bg-dark-900 border border-slate-800 rounded-2xl p-6 mb-8">
    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-4 flex items-center gap-2">
        <i data-lucide="zap" class="w-4 h-4 text-emerald-400"></i> Aksi Cepat Tambah Konten
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
        <a href="exercises.php?action=create" class="flex items-center gap-3 p-3.5 rounded-xl bg-dark-950 border border-slate-800 hover:border-emerald-500/50 hover:bg-slate-900 transition group">
            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center group-hover:scale-110 transition">
                <i data-lucide="plus" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-white">Tambah Latihan</p>
                <p class="text-[11px] text-slate-400">Gerakan baru</p>
            </div>
        </a>

        <a href="programs.php?action=create" class="flex items-center gap-3 p-3.5 rounded-xl bg-dark-950 border border-slate-800 hover:border-blue-500/50 hover:bg-slate-900 transition group">
            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center group-hover:scale-110 transition">
                <i data-lucide="plus" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-white">Tambah Program</p>
                <p class="text-[11px] text-slate-400">Paket workout</p>
            </div>
        </a>

        <a href="articles.php?action=create" class="flex items-center gap-3 p-3.5 rounded-xl bg-dark-950 border border-slate-800 hover:border-purple-500/50 hover:bg-slate-900 transition group">
            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-400 flex items-center justify-center group-hover:scale-110 transition">
                <i data-lucide="plus" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-white">Tambah Artikel</p>
                <p class="text-[11px] text-slate-400">Edukasi & gizi</p>
            </div>
        </a>

        <a href="users.php?action=create" class="flex items-center gap-3 p-3.5 rounded-xl bg-dark-950 border border-slate-800 hover:border-amber-500/50 hover:bg-slate-900 transition group">
            <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center group-hover:scale-110 transition">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-white">Tambah Pengguna</p>
                <p class="text-[11px] text-slate-400">Akun / Admin</p>
            </div>
        </a>
    </div>
</div>

<!-- TWO COLUMNS: RECENT EXERCISES & RECENT ARTICLES -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Exercises Table -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-sm text-white flex items-center gap-2">
                <i data-lucide="dumbbell" class="w-4 h-4 text-emerald-400"></i> Latihan Terbaru
            </h3>
            <a href="exercises.php" class="text-xs text-emerald-400 hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="space-y-3">
            <?php if (!empty($recentExercises)): ?>
                <?php foreach ($recentExercises as $ex): ?>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950/60 border border-slate-800/80">
                        <div class="flex items-center gap-3 min-w-0">
                            <?php if (!empty($ex['image'])): ?>
                                <img src="<?= htmlspecialchars($ex['image']) ?>" alt="" class="w-10 h-10 rounded-lg object-cover bg-slate-800 shrink-0">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 shrink-0">
                                    <i data-lucide="dumbbell" class="w-5 h-5"></i>
                                </div>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-white truncate"><?= htmlspecialchars($ex['name']) ?></p>
                                <p class="text-[11px] text-slate-400 uppercase tracking-wider"><?= htmlspecialchars($ex['muscle_group']) ?> &bull; <?= htmlspecialchars($ex['difficulty']) ?></p>
                            </div>
                        </div>
                        <a href="exercises.php?edit=<?= $ex['id'] ?>" class="text-xs text-slate-400 hover:text-white px-2 py-1 rounded bg-slate-800/80 hover:bg-slate-700 transition">
                            Edit
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-xs text-slate-500 py-4 text-center">Belum ada latihan.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Articles Table -->
    <div class="bg-dark-900 border border-slate-800 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-sm text-white flex items-center gap-2">
                <i data-lucide="newspaper" class="w-4 h-4 text-purple-400"></i> Artikel Terbaru
            </h3>
            <a href="articles.php" class="text-xs text-purple-400 hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="space-y-3">
            <?php if (!empty($recentArticles)): ?>
                <?php foreach ($recentArticles as $ar): ?>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-dark-950/60 border border-slate-800/80">
                        <div class="min-w-0 pr-3">
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-purple-500/10 text-purple-400 border border-purple-500/20 mb-1">
                                <?= htmlspecialchars($ar['category']) ?>
                            </span>
                            <p class="text-xs font-bold text-white truncate"><?= htmlspecialchars($ar['title']) ?></p>
                            <p class="text-[10px] text-slate-500"><?= htmlspecialchars($ar['created_at'] ?? '') ?></p>
                        </div>
                        <a href="articles.php?edit=<?= $ar['id'] ?>" class="text-xs text-slate-400 hover:text-white px-2 py-1 rounded bg-slate-800/80 hover:bg-slate-700 transition shrink-0">
                            Edit
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-xs text-slate-500 py-4 text-center">Belum ada artikel.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
