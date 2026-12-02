<?php
session_start();
require_once 'config/db.php';
require_once 'includes/feed_helper.php';

$pageTitle = 'Feed Principal';
$isLoggedIn = isset($_SESSION['user_id']);

// Si està logat, carreguem el panel estil TikTok / Instagram amb publicacions mesclades
if ($isLoggedIn) {
    $currentUserId = (int) $_SESSION['user_id'];
    $currentRole = $_SESSION['rol'] ?? 'estandar';

    $tipus = $_GET['tipus'] ?? '';
    $cerca = isset($_GET['cerca']) ? trim($_GET['cerca']) : '';
    $ordre = $_GET['ordre'] ?? 'recents';
    $viewMode = ($_GET['vista'] ?? 'feed') === 'tiktok' ? 'tiktok' : 'feed';

    $feedData = itic_fetch_feed_data($conn, [
        'tipus' => $tipus,
        'cerca' => $cerca,
        'ordre' => $ordre,
    ]);
    $posts = $feedData['posts'];
    $commentsByPost = $feedData['commentsByPost'];

    // Llista del catàleg per al compositor ràpid
    $mediaOptionsRes = $conn->query("SELECT id, titol, tipus FROM media ORDER BY titol ASC");
    $mediaOptions = [];
    while ($m = $mediaOptionsRes->fetch_assoc()) {
        $mediaOptions[] = $m;
    }

    // Estadístiques diferenciades per rol (Requisit de rols a la pàgina principal)
    if ($currentRole === 'admin') {
        $statsRow = $conn->query("SELECT
            (SELECT COUNT(*) FROM usuaris) AS total_usuaris,
            (SELECT COUNT(*) FROM media) AS total_media,
            (SELECT COUNT(*) FROM resenyes) AS total_resenyes")->fetch_assoc();
    } else {
        $stmtUserStats = $conn->prepare("SELECT
            (SELECT COUNT(*) FROM resenyes WHERE usuari_id = ?) AS meves_resenyes,
            (SELECT COUNT(*) FROM media) AS total_media");
        $stmtUserStats->bind_param("i", $currentUserId);
        $stmtUserStats->execute();
        $statsRow = $stmtUserStats->get_result()->fetch_assoc();
        $stmtUserStats->close();
    }

    // Construir URL actual relativa a l'arrel per mantenir filtres en comentar/editar/eliminar
    $queryParams = array_filter([
        'tipus' => $tipus,
        'cerca' => $cerca,
        'ordre' => $ordre !== 'recents' ? $ordre : '',
        'vista' => $viewMode !== 'feed' ? $viewMode : '',
    ], fn($v) => $v !== '');
    $returnUrl = 'index.php' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');
}

include 'header.php';
?>

<?php if (!$isLoggedIn): ?>
    <div class="itic-card p-5 text-center my-4">
        <div class="py-4">
            <span class="badge rounded-pill badge-joc px-3 py-2 mb-3">🎮 Jocs &middot; 🎬 Pel·lícules &middot; 📺 Sèries</span>
            <h1 class="display-5 fw-bold mb-3">Benvingut a ITIC Hub 🚀</h1>
            <p class="col-md-8 mx-auto fs-5 text-muted-itic mb-4">
                La xarxa social de l'ITIC on descobreixes publicacions i ressenyes mesclades de jocs, sèries i pel·lícules, i explores el catàleg per tema.
            </p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="login.php" class="btn btn-primary btn-lg rounded-pill px-4">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sessió
                </a>
                <a href="register.php" class="btn btn-outline-light btn-lg rounded-pill px-4">
                    <i class="bi bi-person-plus me-2"></i>Crear Compte
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="feed-column <?php echo $viewMode === 'tiktok' ? 'feed-tiktok-mode' : ''; ?>">
        <!-- Panell diferenciat segons el rol de l'usuari -->
        <section class="role-banner mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h4 class="fw-bold mb-0">
                            <?php if ($currentRole === 'admin'): ?>
                                🛡️ Panell Moderador &middot; Feed Social
                            <?php else: ?>
                                🔥 El teu Feed &middot; Per a tu
                            <?php endif; ?>
                        </h4>
                    </div>
                    <p class="small text-muted-itic mb-0">
                        <?php if ($currentRole === 'admin'): ?>
                            Estàs connectat com a <strong>Administrador</strong>: pots gestionar el catàleg i moderar qualsevol publicació o comentari.
                        <?php else: ?>
                            Hola, <strong><?php echo htmlspecialchars($_SESSION['user_nom'] ?? $_SESSION['user_email']); ?></strong>! Explora ressenyes mesclades o visita el <a href="media/index.php" class="text-info text-decoration-none fw-semibold">Catàleg</a> per filtrar per tema.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($currentRole === 'admin'): ?>
                        <div class="stat-chip">👥 <strong><?php echo (int) $statsRow['total_usuaris']; ?></strong> usuaris</div>
                        <div class="stat-chip">🗂️ <strong><?php echo (int) $statsRow['total_media']; ?></strong> temes</div>
                        <div class="stat-chip">💬 <strong><?php echo (int) $statsRow['total_resenyes']; ?></strong> posts</div>
                        <a href="media/create.php" class="btn btn-warning btn-sm rounded-pill fw-semibold px-3">
                            <i class="bi bi-plus-lg me-1"></i>Nou al Catàleg
                        </a>
                    <?php else: ?>
                        <div class="stat-chip">✍️ <strong><?php echo (int) $statsRow['meves_resenyes']; ?></strong> publicacions teves</div>
                        <a href="media/index.php" class="btn btn-outline-info btn-sm rounded-pill fw-semibold px-3">
                            <i class="bi bi-grid-3x3-gap me-1"></i>Explorar Catàleg (<?php echo (int) $statsRow['total_media']; ?>)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Compositor ràpid de publicació (estil Instagram / TikTok) -->
        <section class="itic-card p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar-circle"><?php echo htmlspecialchars(itic_initials($_SESSION['user_nom'] ?? 'U')); ?></div>
                    <button class="btn btn-dark text-start text-muted-itic rounded-pill px-3 py-2 border border-secondary-subtle"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#quickComposer">
                        Què has jugat o vist avui? Publica una ressenya...
                    </button>
                </div>
                <a href="resenyes/create.php" class="btn btn-primary rounded-pill px-3 flex-shrink-0">
                    <i class="bi bi-camera-fill me-1"></i>Publicar
                </a>
            </div>

            <div class="collapse mt-3" id="quickComposer">
                <form action="resenyes/create.php" method="POST" enctype="multipart/form-data" class="border-top border-secondary-subtle pt-3">
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($returnUrl); ?>">
                    <div class="row g-2 mb-2">
                        <div class="col-sm-7">
                            <select name="media_id" class="form-select form-select-sm" required>
                                <option value="">Tria un joc, pel·lícula o sèrie...</option>
                                <?php foreach ($mediaOptions as $mOpt): ?>
                                    <?php $mMeta = itic_media_meta($mOpt['tipus']); ?>
                                    <option value="<?php echo (int) $mOpt['id']; ?>">
                                        <?php echo $mMeta['emoji'] . ' ' . htmlspecialchars($mOpt['titol']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-5">
                            <select name="valoracio" class="form-select form-select-sm" required>
                                <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                                <option value="4">⭐⭐⭐⭐ (4/5)</option>
                                <option value="3">⭐⭐⭐ (3/5)</option>
                                <option value="2">⭐⭐ (2/5)</option>
                                <option value="1">⭐ (1/5)</option>
                            </select>
                        </div>
                    </div>
                    <textarea name="comentari" class="form-control form-control-sm mb-2" rows="2" placeholder="Explica la teva experiència o opinió..." required></textarea>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <input type="file" name="captura" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm" style="max-width: 280px;">
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-semibold">
                            <i class="bi bi-send-fill me-1"></i>Publicar ara
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Barra de filtres mesclats, cerca, ordenació i mode vista -->
        <section class="mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="filter-pills-bar">
                    <?php
                    $tabs = [
                        '' => '✨ Tot (Mesclat)',
                        'joc' => '🎮 Jocs',
                        'pelicula' => '🎬 Pel·lícules',
                        'serie' => '📺 Sèries',
                    ];
                    foreach ($tabs as $key => $label):
                        $tabQuery = http_build_query(array_filter([
                            'tipus' => $key,
                            'cerca' => $cerca,
                            'ordre' => $ordre !== 'recents' ? $ordre : '',
                            'vista' => $viewMode !== 'feed' ? $viewMode : '',
                        ], fn($v) => $v !== ''));
                        $tabHref = 'index.php' . ($tabQuery ? '?' . $tabQuery : '');
                    ?>
                        <a href="<?php echo htmlspecialchars($tabHref); ?>"
                           class="filter-pill <?php echo $tipus === $key ? 'active' : ''; ?>">
                            <?php echo $label; ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Botó de canvi entre mode Instagram (scroll normal) i TikTok (targeta focus) -->
                <?php
                $toggleVista = $viewMode === 'tiktok' ? 'feed' : 'tiktok';
                $toggleQuery = http_build_query(array_filter([
                    'tipus' => $tipus,
                    'cerca' => $cerca,
                    'ordre' => $ordre !== 'recents' ? $ordre : '',
                    'vista' => $toggleVista !== 'feed' ? $toggleVista : '',
                ], fn($v) => $v !== ''));
                ?>
                <a href="index.php<?php echo $toggleQuery ? '?' . htmlspecialchars($toggleQuery) : ''; ?>"
                   class="btn btn-sm btn-outline-light rounded-pill px-3">
                    <?php if ($viewMode === 'tiktok'): ?>
                        <i class="bi bi-view-list me-1"></i>Vista Instagram
                    <?php else: ?>
                        <i class="bi bi-phone-vibrate me-1"></i>Mode TikTok
                    <?php endif; ?>
                </a>
            </div>

            <form method="GET" action="index.php" class="row g-2">
                <input type="hidden" name="tipus" value="<?php echo htmlspecialchars($tipus); ?>">
                <input type="hidden" name="vista" value="<?php echo htmlspecialchars($viewMode); ?>">
                <div class="col-sm-6">
                    <input type="text" name="cerca" class="form-control form-control-sm"
                           placeholder="Cercar publicacions, jocs, sèries o usuaris..."
                           value="<?php echo htmlspecialchars($cerca); ?>">
                </div>
                <div class="col-sm-4">
                    <select name="ordre" class="form-select form-select-sm">
                        <option value="recents" <?php if ($ordre === 'recents') echo 'selected'; ?>>Més recents</option>
                        <option value="mesclat" <?php if ($ordre === 'mesclat') echo 'selected'; ?>>🎲 Mesclat / Descobrir</option>
                        <option value="valoracio" <?php if ($ordre === 'valoracio') echo 'selected'; ?>>⭐ Millor valorades</option>
                        <option value="comentaris" <?php if ($ordre === 'comentaris') echo 'selected'; ?>>💬 Més comentades</option>
                    </select>
                </div>
                <div class="col-sm-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill">Aplicar</button>
                </div>
            </form>
        </section>

        <!-- Flux de publicacions -->
        <?php if (!empty($posts)): ?>
            <?php foreach ($posts as $post): ?>
                <?php
                $postComments = $commentsByPost[(int) $post['id']] ?? [];
                itic_render_feed_card($post, $postComments, '', $currentUserId, $currentRole, $returnUrl, true);
                ?>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="itic-card p-5 text-center">
                <i class="bi bi-inbox fs-1 text-muted-itic mb-2 d-block"></i>
                <h5>Encara no hi ha publicacions amb aquests filtres</h5>
                <p class="text-muted-itic small mb-3">Prova a treure el filtre o publica la primera ressenya!</p>
                <a href="resenyes/create.php" class="btn btn-primary rounded-pill px-4">+ Crear Publicació</a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
