<?php
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_middleware.php';

initSecureSession();

$currentUser = requireWebAdmin();
$pdo = getDbConnection();

// ─── POST HANDLER ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $_SESSION['flash_error'] = "Sesi formulir telah kedaluwarsa. Silakan coba lagi.";
        header('Location: users.php');
        exit();
    }

    $action = $_POST['action'] ?? '';

    // DELETE USER
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$currentUser['id']) {
            $_SESSION['flash_error'] = "Anda tidak dapat menghapus akun Anda sendiri!";
        } elseif ($id) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_success'] = "Pengguna berhasil dihapus.";
        }
        header('Location: users.php');
        exit();
    }

    // TOGGLE ROLE ADMIN / USER
    if ($action === 'toggle_role') {
        $id = (int)($_POST['id'] ?? 0);
        $newRole = ($_POST['role'] ?? '') === 'admin' ? 'user' : 'admin';

        if ($id === (int)$currentUser['id'] && $newRole === 'user') {
            $_SESSION['flash_error'] = "Anda tidak dapat mencabut hak akses admin akun Anda sendiri!";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
            $stmt->execute([':role' => $newRole, ':id' => $id]);
            $_SESSION['flash_success'] = "Peran pengguna berhasil diubah menjadi " . strtoupper($newRole) . ".";
        }
        header('Location: users.php');
        exit();
    }

    // CREATE USER
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        // Rule F: trim() hanya pada email, bukan password.
        $password = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';

        if (empty($name) || empty($email) || $password === '') {
            $_SESSION['flash_error'] = "Nama, email, dan kata sandi wajib diisi.";
            header('Location: users.php?action=create');
            exit();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = "Format alamat email tidak valid.";
            header('Location: users.php?action=create');
            exit();
        }

        if (strlen($password) < 6) {
            $_SESSION['flash_error'] = "Kata sandi minimal 6 karakter.";
            header('Location: users.php?action=create');
            exit();
        }

        $chk = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email)");
        $chk->execute([':email' => $email]);
        if ($chk->fetch()) {
            $_SESSION['flash_error'] = "Email '{$email}' sudah terdaftar.";
            header('Location: users.php?action=create');
            exit();
        }

        // Rule A: Gunakan password_hash() dengan PASSWORD_DEFAULT
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashedPassword,
            ':role' => $role
        ]);
        $_SESSION['flash_success'] = "Pengguna '{$name}' berhasil didaftarkan!";
        header('Location: users.php');
        exit();
    }
}

$pageTitle = 'Manajemen Pengguna (Users)';
require_once __DIR__ . '/partials/header.php';

$isCreating = isset($_GET['action']) && $_GET['action'] === 'create';
$users = $pdo->query("SELECT id, name, email, role, avatar, created_at FROM users ORDER BY id DESC")->fetchAll();
?>

<!-- FORM TAMBAH USER -->
<?php if ($isCreating): ?>
<div class="mb-8 bg-dark-900 border border-slate-700/80 rounded-2xl p-6 shadow-2xl max-w-xl">
    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-800">
        <div>
            <h2 class="text-lg font-black text-white flex items-center gap-2">
                <i data-lucide="user-plus" class="w-5 h-5 text-amber-400"></i> Tambah Pengguna Baru
            </h2>
            <p class="text-xs text-slate-400">Buat akun untuk member baru atau administrator tambahan.</p>
        </div>
        <a href="users.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1 transition">
            <i data-lucide="x" class="w-4 h-4"></i> Batal
        </a>
    </div>

    <form method="POST" action="users.php" class="space-y-4">
        <?= getCsrfField() ?>
        <input type="hidden" name="action" value="create">

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Nama Lengkap *</label>
            <input type="text" name="name" required placeholder="Budi Santoso"
                   class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Alamat Email *</label>
            <input type="email" name="email" required placeholder="budi@example.com"
                   class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Password *</label>
            <input type="password" name="password" required placeholder="Minimal 6 karakter"
                   class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-amber-500">
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5">Peran Akun (Role)</label>
            <select name="role" class="w-full px-3.5 py-2.5 bg-dark-950 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-amber-500">
                <option value="user">User Biasa (Member)</option>
                <option value="admin">Administrator (Akses Penuh)</option>
            </select>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
            <a href="users.php" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-black font-bold text-sm shadow-lg shadow-amber-500/20 flex items-center gap-2 transition">
                <i data-lucide="user-plus" class="w-4 h-4"></i> Buat Pengguna
            </button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- TOP ACTION -->
<div class="flex items-center justify-between mb-6">
    <p class="text-xs text-slate-400">Total <?= count($users) ?> pengguna terdaftar.</p>
    <a href="users.php?action=create" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-black font-bold text-xs shadow-lg shadow-amber-500/20 transition">
        <i data-lucide="user-plus" class="w-4 h-4"></i> Tambah Pengguna Baru
    </a>
</div>

<!-- USERS TABLE -->
<div class="bg-dark-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-semibold">
                <tr>
                    <th class="py-3.5 px-4">Pengguna</th>
                    <th class="py-3.5 px-4">Email</th>
                    <th class="py-3.5 px-4">Peran (Role)</th>
                    <th class="py-3.5 px-4">Terdaftar</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-slate-800/30 transition <?= $u['id'] === $currentUser['id'] ? 'bg-emerald-500/5' : '' ?>">
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-slate-800 text-slate-300 border border-slate-700 flex items-center justify-center font-bold text-xs">
                                    <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="font-bold text-white flex items-center gap-1.5">
                                        <?= htmlspecialchars($u['name']) ?>
                                        <?php if ($u['id'] === $currentUser['id']): ?>
                                            <span class="text-[10px] text-emerald-400 font-semibold">(Anda)</span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-[10px] text-slate-500 font-mono">ID: #<?= $u['id'] ?></p>
                                </div>
                            </div>
                        </td>

                        <td class="py-3 px-4 text-slate-300 font-mono text-[11px]">
                            <?= htmlspecialchars($u['email']) ?>
                        </td>

                        <td class="py-3 px-4">
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    <i data-lucide="shield-check" class="w-3 h-3"></i> Admin
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-800 text-slate-400 border border-slate-700">
                                    <i data-lucide="user" class="w-3 h-3"></i> User
                                </span>
                            <?php endif; ?>
                        </td>

                        <td class="py-3 px-4 text-slate-400 text-[11px]">
                            <?= htmlspecialchars(substr($u['created_at'] ?? '', 0, 10)) ?>
                        </td>

                        <td class="py-3 px-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <!-- Tombol Toggle Role -->
                                <?php if ($u['id'] !== $currentUser['id']): ?>
                                    <form method="POST" action="users.php" class="inline">
                                        <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <input type="hidden" name="role" value="<?= $u['role'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition <?= $u['role'] === 'admin' ? 'bg-slate-800 hover:bg-slate-700 text-slate-300 border-slate-700' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border-emerald-500/30' ?>" title="Ubah Peran">
                                            <?= $u['role'] === 'admin' ? 'Turunkan ke User' : 'Jadikan Admin' ?>
                                        </button>
                                    </form>

                                    <!-- Tombol Hapus -->
                                    <form method="POST" action="users.php" onsubmit="return confirm('Hapus pengguna \'<?= htmlspecialchars(addslashes($u['name'])) ?>\'?');" class="inline">
                                        <?= getCsrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="p-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400 transition" title="Hapus Pengguna">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[11px] text-slate-500 italic">Akun Saat Ini</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
