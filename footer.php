    </main>

    <?php if (isset($_SESSION['user_id'])): ?>
        <?php
        $fBase = isset($basePath) ? $basePath : '';
        $fFolder = basename(dirname($_SERVER['PHP_SELF']));
        $fScript = basename($_SERVER['PHP_SELF']);
        ?>
        <nav class="mobile-bottom-nav" aria-label="Navegació mòbil">
            <a href="<?php echo $fBase; ?>index.php" class="<?php echo ($fFolder !== 'media' && $fScript === 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-fire fs-5"></i>
                <span>Feed</span>
            </a>
            <a href="<?php echo $fBase; ?>media/index.php" class="<?php echo ($fFolder === 'media') ? 'active' : ''; ?>">
                <i class="bi bi-grid-3x3-gap-fill fs-5"></i>
                <span>Catàleg</span>
            </a>
            <a href="<?php echo $fBase; ?>resenyes/create.php" class="<?php echo ($fFolder === 'resenyes' && $fScript === 'create.php') ? 'active' : ''; ?>">
                <i class="bi bi-plus-circle-fill fs-5 text-danger"></i>
                <span>Publicar</span>
            </a>
        </nav>
    <?php endif; ?>

    <footer class="text-center text-muted-itic mt-5 mb-4">
        <small>&copy; 2026 ITIC Hub &middot; Xarxa Social de Jocs, Pel·lícules i Sèries</small>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
