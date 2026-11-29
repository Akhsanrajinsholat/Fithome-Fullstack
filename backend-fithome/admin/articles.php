<?php
require_once __DIR__ . '/../config/security.php';
initSecureSession();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_middleware.php';

$currentUser = requireWebAdmin();
$pdo = getDbConnection();

// ─── HELPER: UPLOAD FOTO ARTIKEL ─────────────────────────────
function handleArticleImageUpload($fileInputName = 'image_file') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileInputName];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) { return false; }
    $uploadDir = __DIR__ . '/../uploads/articles/';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
    $cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $newFileName = 'art_' . time() . '_' . substr($cleanName, 0, 20) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
        return '/uploads/articles/' . $newFileName;
    }
    return false;
}

// ─── PROSES AKSI POST (CREATE / UPDATE / DELETE) ─────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $_SESSION['flash_error'] = "Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman.";
        header('Location: articles.php');
        exit();
    }

    $action = $_POST['action'] ?? '';

    // DELETE ARTICLE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM articles WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_success'] = "Artikel berhasil dihapus.";
        }
        header('Location: articles.php');
        exit();
    }

    // CREATE ATAU UPDATE
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug) && !empty($title)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }

    $category = $_POST['category'] ?? 'protein';
    $categoryLabels = [
        'protein' => 'Protein',
        'carbs' => 'Karbohidrat',
        'fats' => 'Lemak Sehat',
        'hydration' => 'Hidrasi',
        'recovery' => 'Pemulihan',
        'warmup' => 'Pemanasan'
    ];
    $categoryLabel = $categoryLabels[$category] ?? ucfirst($category);
    $readTime = trim($_POST['read_time'] ?? '4 menit');

    // Handle upload foto (file lokal lebih diprioritaskan dari URL)
    $uploadedImage = handleArticleImageUpload('image_file');
    if ($uploadedImage === false) {
        $_SESSION['flash_error'] = "Format file foto tidak didukung! Gunakan JPG, PNG, WEBP, atau GIF.";
        $redir = ($action === 'create') ? 'articles.php?action=create' : 'articles.php?edit=' . (int)($_POST['id'] ?? 0);
        header('Location: ' . $redir);
        exit();
    } elseif ($uploadedImage !== null) {
        $image = $uploadedImage;
    } else {
        $image = trim($_POST['image'] ?? '');
        if (empty($image) && !empty($_POST['existing_image'])) {
            $image = trim($_POST['existing_image']);
        }
    }
    $summary = trim($_POST['summary'] ?? '');

    // Content: bisa diparsing dari blok textarea atau JSON
    $contentRaw = trim($_POST['content'] ?? '');
    $content = null;
    if (!empty($contentRaw)) {
        $testJson = json_decode($contentRaw, true);
        if ($testJson !== null) {
            $content = $contentRaw;
        } else {
            // Jika diketik paragraf biasa, bungkus ke dalam array of heading & body
            $content = json_encode([
                ['heading' => 'Pembahasan', 'body' => $contentRaw]
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    if ($action === 'create') {
        $chk = $pdo->prepare("SELECT id FROM articles WHERE slug = :slug");
        $chk->execute([':slug' => $slug]);
        if ($chk->fetch()) {
            $_SESSION['flash_error'] = "Slug '{$slug}' sudah digunakan.";
            header('Location: articles.php?action=create');
            exit();
        }

        $stmt = $pdo->prepare("
            INSERT INTO articles (
                slug, category, category_label, title, summary, image, read_time, content
            ) VALUES (
                :slug, :category, :category_label, :title, :summary, :image, :read_time, :content
            )
        ");
        $stmt->execute([
            ':slug' => $slug,
            ':category' => $category,
            ':category_label' => $categoryLabel,
            ':title' => $title,
            ':summary' => $summary,
            ':image' => $image,
            ':read_time' => $readTime,
            ':content' => $content,
        ]);
        $_SESSION['flash_success'] = "Artikel '{$title}' berhasil diterbitkan!";
        header('Location: articles.php');
        exit();

    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE articles SET
                slug = :slug,
                category = :category,
                category_label = :category_label,
                title = :title,
                summary = :summary,
                image = :image,
                read_time = :read_time,
                content = :content
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $id,
            ':slug' => $slug,
            ':category' => $category,
            ':category_label' => $categoryLabel,
            ':title' => $title,
            ':summary' => $summary,
            ':image' => $image,
            ':read_time' => $readTime,
            ':content' => $content,
        ]);
        $_SESSION['flash_success'] = "Artikel '{$title}' berhasil diperbarui!";
        header('Location: articles.php');
        exit();
    }
}

$pageTitle = 'Manajemen Artikel & Edukasi';
require_once __DIR__ . '/partials/header.php';

// ─── AMBIL DATA EDIT ─────────────────────────────────────────
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editItem = $stmt->fetch();
}
$isCreating = isset($_GET['action']) && $_GET['action'] === 'create';

// ─── FILTER & LIST ───────────────────────────────────────────
$filterCategory = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM articles WHERE 1=1";
$params = [];
if ($filterCategory !== 'all' && !empty($filterCategory)) {
    $sql .= " AND category = :cat";
    $params[':cat'] = $filterCategory;
}
if (!empty($search)) {
    $sql .= " AND (title LIKE :s OR summary LIKE :s)";
    $params[':s'] = "%{$search}%";
}
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();
?>

<!-- FORM CREATE / EDIT -->
<?php if ($isCreating || $editItem): ?>
<div class="mb-8 bg-dark-900 border border-slate-700/80 rounded-2xl p-6 shadow-2xl">
    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-800">
        <div>
            <h2 class="text-lg font-black text-white flex items-center gap-2">
                <i data-lucide="<?= $editItem ? 'pencil' : 'plus-circle' ?>" class="w-5 h-5 text-purple-400"></i>
                <?= $editItem ? 'Edit Artikel: ' . htmlspecialchars($editItem['title']) : 'Tulis Artikel Baru' ?>
            </h2>
            <p class="text-xs text-slate-400">Konten edukasi nutrisi, hidrasi, dan pemulihan tubuh.</p>
        </div>
        <a href="articles.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1 transition">
            <i data-lucide="x" class="w-4 h-4"></i> Batal
        </a>
    </div>

    <form method="POST" action="articles.php" enctype="multipart/form-data" class="space-y-5">
        <?= getCsrfField() ?>
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?>
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Judul Artikel *</label>
                <input type="text" name="title" value="<?= htmlspecialchars($editItem['title'] ?? '') ?>" required placeholder="Contoh: Protein: Bahan Baku Utama Pembentukan Otot"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-purple-500">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Slug (URL) *</label>
                <input type="text" name="slug" value="<?= htmlspecialchars($editItem['slug'] ?? '') ?>" required placeholder="protein-dan-pembentukan-otot"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-purple-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Kategori</label>
                <select name="category" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-purple-500">
                    <?php
                    $cats = [
                        'protein' => 'Protein',
                        'carbs' => 'Karbohidrat',
                        'fats' => 'Lemak Sehat',
                        'hydration' => 'Hidrasi',
                        'recovery' => 'Pemulihan',
                        'warmup' => 'Pemanasan'
                    ];
                    $currCat = $editItem['category'] ?? 'protein';
                    foreach ($cats as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $currCat === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Waktu Baca</label>
                <input type="text" name="read_time" value="<?= htmlspecialchars($editItem['read_time'] ?? '4 menit') ?>" placeholder="4 menit"
                       class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-purple-500">
        </div>
        </div>

        <!-- PENGATURAN FOTO ARTIKEL -->
        <div class="bg-dark-950/70 p-4 rounded-2xl border border-slate-800 space-y-3">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-purple-400">
                    Foto / Gambar Cover Artikel
                </label>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    Pilih file foto dari File Explorer atau masukkan link URL gambar eksternal.
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">
                        <i data-lucide="folder-open" class="w-3.5 h-3.5 inline text-purple-400"></i> Ambil dari File Explorer (Lokal)
                    </label>
                    <input type="file" name="image_file" id="article_image_file" accept="image/png,image/jpeg,image/webp,image/gif"
                           class="w-full px-3 py-2 bg-dark-900 border border-dashed border-slate-700 hover:border-purple-500 rounded-xl text-xs text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-purple-500/20 file:text-purple-400 hover:file:bg-purple-500/30 transition cursor-pointer"
                           onchange="previewArticleImage(this)">
                    <p class="text-[10px] text-slate-500 mt-1">Format: JPG, PNG, WEBP, GIF</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">
                        <i data-lucide="link" class="w-3.5 h-3.5 inline text-blue-400"></i> Atau Gunakan URL Gambar
                    </label>
                    <input type="text" name="image" id="article_image_url"
                           value="<?= htmlspecialchars($editItem['image'] ?? '') ?>"
                           placeholder="https://... atau /uploads/articles/..."
                           class="w-full px-3.5 py-2 bg-dark-900 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-purple-500"
                           oninput="previewArticleUrlImage(this.value)">
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>">
                </div>
            </div>
            <div id="article_image_preview_box" class="pt-2 flex items-center gap-4 <?= empty($editItem['image']) ? 'hidden' : '' ?>">
                <div class="relative w-20 h-20 rounded-xl overflow-hidden bg-slate-800 border border-slate-700 shrink-0">
                    <img id="article_image_preview_img"
                         src="<?= htmlspecialchars($editItem['image'] ?? '') ?>"
                         alt="Preview" class="w-full h-full object-cover"
                         onerror="this.src='https://placehold.co/100x100/1e293b/94a3b8?text=Foto';">
                </div>
                <div>
                    <p class="text-xs font-bold text-white">Pratinjau Foto</p>
                    <p id="article_image_preview_name" class="text-[11px] text-slate-400 break-all max-w-md mt-0.5">
                        <?= htmlspecialchars($editItem['image'] ?? 'Belum ada foto') ?>
                    </p>
                </div>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Ringkasan (Summary)</label>
            <textarea name="summary" rows="2" placeholder="Ringkasan singkat yang muncul di kartu artikel..."
                      class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-purple-500"><?= htmlspecialchars($editItem['summary'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">
                Isi Artikel (JSON atau Paragraf)
                <span class="block text-[10px] text-slate-500 font-normal">Format JSON sections: [{ "heading": "Sub-judul", "body": "Paragraf..." }] atau teks biasa</span>
            </label>
            <textarea name="content" rows="8" class="w-full px-3.5 py-2 bg-dark-950 border border-slate-700 rounded-xl text-xs font-mono text-purple-300 focus:outline-none focus:border-purple-500"><?= htmlspecialchars($editItem['content'] ?? '') ?></textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
            <a href="articles.php" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-black font-bold text-sm shadow-lg shadow-purple-500/20 flex items-center gap-2 transition">
                <i data-lucide="save" class="w-4 h-4"></i> Simpan Artikel
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- SEARCH & FILTER -->
<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 mb-6">
    <div class="flex flex-wrap items-center gap-3">
        <form method="GET" action="articles.php" class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3 top-3"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari artikel..."
                   class="pl-9 pr-4 py-2 bg-dark-900 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500 w-56">
        </form>

        <form method="GET" action="articles.php" id="catFilter">
            <select name="category" onchange="document.getElementById('catFilter').submit()"
                    class="px-3 py-2 bg-dark-900 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-purple-500">
                <option value="all">Semua Kategori</option>
                <option value="protein" <?= $filterCategory === 'protein' ? 'selected' : '' ?>>Protein</option>
                <option value="carbs" <?= $filterCategory === 'carbs' ? 'selected' : '' ?>>Karbohidrat</option>
                <option value="fats" <?= $filterCategory === 'fats' ? 'selected' : '' ?>>Lemak Sehat</option>
                <option value="hydration" <?= $filterCategory === 'hydration' ? 'selected' : '' ?>>Hidrasi</option>
                <option value="recovery" <?= $filterCategory === 'recovery' ? 'selected' : '' ?>>Pemulihan</option>
                <option value="warmup" <?= $filterCategory === 'warmup' ? 'selected' : '' ?>>Pemanasan</option>
            </select>
        </form>
    </div>

    <a href="articles.php?action=create" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-purple-500 hover:bg-purple-400 text-black font-bold text-xs shadow-lg shadow-purple-500/20 transition">
        <i data-lucide="plus" class="w-4 h-4"></i> Tulis Artikel Baru
    </a>
</div>

<!-- ARTICLES TABLE -->
<div class="bg-dark-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-semibold">
                <tr>
                    <th class="py-3.5 px-4">Artikel</th>
                    <th class="py-3.5 px-4">Kategori</th>
                    <th class="py-3.5 px-4">Waktu Baca</th>
                    <th class="py-3.5 px-4">Tanggal Buat</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php if (!empty($articles)): ?>
                    <?php foreach ($articles as $ar): ?>
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 px-4 max-w-md">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($ar['image'])): ?>
                                        <img src="<?= htmlspecialchars($ar['image']) ?>" alt="" class="w-10 h-10 rounded-lg object-cover bg-slate-800 shrink-0">
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 shrink-0">
                                            <i data-lucide="newspaper" class="w-5 h-5"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <p class="font-bold text-white line-clamp-1"><?= htmlspecialchars($ar['title']) ?></p>
                                        <p class="text-[11px] text-slate-400 line-clamp-1"><?= htmlspecialchars($ar['summary']) ?></p>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                    <?= htmlspecialchars($ar['category_label'] ?: $ar['category']) ?>
                                </span>
                            </td>

                            <td class="py-3 px-4 text-slate-300">
                                <?= htmlspecialchars($ar['read_time']) ?>
                            </td>

                            <td class="py-3 px-4 text-slate-400 text-[11px]">
                                <?= htmlspecialchars(substr($ar['created_at'] ?? '', 0, 10)) ?>
                            </td>

                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="articles.php?edit=<?= $ar['id'] ?>" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>
                                    <form method="POST" action="articles.php" onsubmit="return confirm('Hapus artikel \'<?= htmlspecialchars(addslashes($ar['title'])) ?>\'?');" class="inline">
                                        <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $ar['id'] ?>">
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
                        <td colspan="5" class="py-8 text-center text-slate-500 text-xs">
                            Tidak ada artikel yang ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function previewArticleImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('article_image_preview_box')?.classList.remove('hidden');
            document.getElementById('article_image_preview_img').src = e.target.result;
            document.getElementById('article_image_preview_name').textContent =
                file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            // Kosongkan URL input agar tidak konflik
            const urlInput = document.getElementById('article_image_url');
            if (urlInput) urlInput.value = '';
        };
        reader.readAsDataURL(file);
    }
}
function previewArticleUrlImage(url) {
    if (url && url.trim()) {
        document.getElementById('article_image_preview_img').src = url;
        document.getElementById('article_image_preview_box')?.classList.remove('hidden');
        document.getElementById('article_image_preview_name').textContent = url;
        // Kosongkan file input agar tidak konflik
        const fileInput = document.getElementById('article_image_file');
        if (fileInput) fileInput.value = '';
    }
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
