        </main>

        <!-- FOOTER -->
        <footer class="border-t border-slate-800/80 bg-dark-900/40 py-4 px-6 text-center text-xs text-slate-500">
            &copy; <?= date('Y') ?> FitHome Backend & Admin Panel — Tugas Akhir Pemrograman Web (PHP + MySQL)
        </footer>
    </div>
</div>

<script>
    // Initialize lucide icons
    lucide.createIcons();
</script>
</body>
</html>
<?php
if (ob_get_level() > 0) {
    ob_end_flush();
}
?>
