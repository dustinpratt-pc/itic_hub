<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$currentUserId = (int) $_SESSION['user_id'];
$currentRole = $_SESSION['rol'] ?? 'estandar';

$mediaId = isset($_GET['media_id']) ? intval($_GET['media_id']) : 0;
$tipus = $_GET['tipus'] ?? '';
$cerca = isset($_GET['cerca']) ? trim($_GET['cerca']) : '';
$ordre = $_GET['ordre'] ?? 'recents';

$selectedMedia = null;
if ($mediaId > 0) {
    $stmtMedia = $conn->prepare("SELECT m.*,
                                        COUNT(r.id) AS total_resenyes,
                                        ROUND(AVG(r.valoracio), 1) AS mitjana_valoracio
                                 FROM media m
                                 LEFT JOIN resenyes r ON r.media_id = m.id
                                 WHERE m.id = ?
                                 GROUP BY m.id");
    $stmtMedia->bind_param("i", $mediaId);
    $stmtMedia->execute();
    $selectedMedia = $stmtMedia->get_result()->fetch_assoc();
    $stmtMedia->close();

    if (!$selectedMedia) {
        header("Location: ../error.php?msg=" . urlencode("Aquest element del catàleg no existeix."));
        exit();
    }
    $pageTitle = $selectedMedia['titol'] . ' - Publicacions';
} else {
    $pageTitle = 'Ressenyes de la Comunitat';
}

$feedData = itic_fetch_feed_data($conn, [
    'media_id' => $mediaId,
    'tipus' => $mediaId > 0 ? '' : $tipus,
    'cerca' => $cerca,
    'ordre' => $ordre,
]);
$posts = $feedData['posts'];
$commentsByPost = $feedData['commentsByPost'];

$queryParams = array_filter([
    'media_id' => $mediaId > 0 ? $mediaId : '',
    'tipus' => ($mediaId <= 0 && $tipus !== '') ? $tipus : '',
    'cerca' => $cerca,
    'ordre' => $ordre !== 'recents' ? $ordre : '',
], fn($v) => $v !== '');
$returnUrl = 'resenyes/index.php' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

include '../header.php';
?>

<div class="feed-column">
    <?php if ($selectedMedia): ?>
        <?php
        $meta = itic_media_meta($selectedMedia['tipus']);
        $coverUrl = itic_resolve_upload_path('../', $selectedMedia['caratula'] ?? null);
        ?>
        <!-- Capçalera específica del tema seleccionat des del Catàleg -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="../media/index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>Tornar al Catàleg
            </a>
            <a href="../index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-fire me-1"></i>Feed Mesclat
            </a>
        </div>

        <section class="topic-hero <?php echo $meta['posterClass']; ?>">
            <div class="poster-watermark"><i class="bi <?php echo $meta['icon']; ?>"></i></div>
            <div class="row g-3 align-items-center position-relative">
                <?php if ($coverUrl !== null): ?>
                    <div class="col-sm-4">
                        <img src="<?php echo htmlspecialchars($coverUrl); ?>"
                             alt="<?php echo htmlspecialchars($selectedMedia['titol']); ?>"
                             class="img-fluid rounded-4 shadow" style="max-height: 210px; width: 100%; object-fit: cover;">
                    </div>
                <?php endif; ?>
                <div class="<?php echo $coverUrl !== null ? 'col-sm-8' : 'col-12'; ?>">
                    <span class="badge <?php echo $meta['badgeClass']; ?> mb-2">
                        <?php echo $meta['emoji'] . ' ' . htmlspecialchars($meta['label']); ?>
                    </span>
                    <h2 class="fw-bold text-white mb-2"><?php echo htmlspecialchars($selectedMedia['titol']); ?></h2>
                    <?php if (!empty($selectedMedia['sinopsi'])): ?>
                        <p class="text-white-50 mb-3"><?php echo htmlspecialchars($selectedMedia['sinopsi']); ?></p>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="stat-chip">
                            💬 <strong><?php echo (int) $selectedMedia['total_resenyes']; ?></strong> publicacions
                        </span>
                        <span class="stat-chip">
                            ⭐ <strong><?php echo $selectedMedia['mitjana_valoracio'] !== null ? htmlspecialchars($selectedMedia['mitjana_valoracio']) . '/5' : 'Sense notes'; ?></strong>
                        </span>
                        <span class="stat-chip">
                            📅 <?php echo htmlspecialchars($selectedMedia['data_llansament']); ?>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="create.php?media_id=<?php echo (int) $selectedMedia['id']; ?>&redirect=<?php echo urlencode($returnUrl); ?>"
                           class="btn btn-success rounded-pill px-4 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i>Publicar sobre <?php echo htmlspecialchars($selectedMedia['titol']); ?>
                        </a>
                        <?php if ($currentRole === 'admin'): ?>
                            <a href="../media/edit.php?id=<?php echo (int) $selectedMedia['id']; ?>"
                               class="btn btn-outline-warning rounded-pill px-3">
                                <i class="bi bi-pencil me-1"></i>Editar tema
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php else: ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="fw-bold mb-0">💬 Totes les Publicacions</h2>
                <p class="text-muted-itic small mb-0">Ressenyes de jocs, pel·lícules i sèries de la comunitat.</p>
            </div>
            <a href="create.php" class="btn btn-success rounded-pill px-4 fw-semibold">
                <i class="bi bi-plus-circle me-1"></i>Nova Ressenya
            </a>
        </div>
    <?php endif; ?>

    <!-- Cerca i ordenació dins el tema o llistat -->
    <form method="GET" class="itic-card p-3 mb-4">
        <?php if ($mediaId > 0): ?>
            <input type="hidden" name="media_id" value="<?php echo $mediaId; ?>">
        <?php endif; ?>
        <div class="row g-2">
            <div class="col-sm-6">
                <input type="text" name="cerca" class="form-control form-control-sm"
                       placeholder="Cercar en aquestes publicacions..."
                       value="<?php echo htmlspecialchars($cerca); ?>">
            </div>
            <div class="col-sm-4">
                <select name="ordre" class="form-select form-select-sm">
                    <option value="recents" <?php if ($ordre === 'recents') echo 'selected'; ?>>Més recents</option>
                    <option value="valoracio" <?php if ($ordre === 'valoracio') echo 'selected'; ?>>⭐ Millor valorades</option>
                    <option value="comentaris" <?php if ($ordre === 'comentaris') echo 'selected'; ?>>💬 Més comentades</option>
                </select>
            </div>
            <div class="col-sm-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill">Filtrar</button>
            </div>
        </div>
    </form>

    <!-- Llista de publicacions estil feed -->
    <?php if (!empty($posts)): ?>
        <?php foreach ($posts as $post): ?>
            <?php
            $postComments = $commentsByPost[(int) $post['id']] ?? [];
            itic_render_feed_card($post, $postComments, '../', $currentUserId, $currentRole, $returnUrl, $mediaId <= 0);
            ?>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="itic-card p-5 text-center">
            <i class="bi bi-chat-square-text fs-1 text-muted-itic mb-2 d-block"></i>
            <h5>Encara no hi ha cap publicació<?php echo $selectedMedia ? ' sobre ' . htmlspecialchars($selectedMedia['titol']) : ''; ?></h5>
            <p class="text-muted-itic small mb-3">Sigues el primer a compartir la teva opinió o captura!</p>
            <a href="create.php<?php echo $mediaId > 0 ? '?media_id=' . $mediaId . '&redirect=' . urlencode($returnUrl) : ''; ?>"
               class="btn btn-success rounded-pill px-4">
                + Escriure la primera ressenya
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>
