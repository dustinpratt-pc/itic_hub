<?php
/**
 * Helpers compartits per al feed social (TikTok / Instagram) i el catàleg d'ITIC Hub.
 */

/**
 * Retorna la configuració visual (etiqueta, icona i classes CSS) per a cada tipus multimèdia.
 */
function itic_media_meta(string $tipus): array
{
    $map = [
        'joc' => [
            'label' => 'Joc',
            'icon' => 'bi-controller',
            'emoji' => '🎮',
            'badgeClass' => 'badge-joc',
            'posterClass' => 'poster-joc',
        ],
        'pelicula' => [
            'label' => 'Pel·lícula',
            'icon' => 'bi-film',
            'emoji' => '🎬',
            'badgeClass' => 'badge-pelicula',
            'posterClass' => 'poster-pelicula',
        ],
        'serie' => [
            'label' => 'Sèrie',
            'icon' => 'bi-tv',
            'emoji' => '📺',
            'badgeClass' => 'badge-serie',
            'posterClass' => 'poster-serie',
        ],
    ];

    return $map[$tipus] ?? [
        'label' => ucfirst($tipus),
        'icon' => 'bi-collection-play',
        'emoji' => '✨',
        'badgeClass' => 'badge-joc',
        'posterClass' => 'poster-joc',
    ];
}

/**
 * Comprova si un fitxer pujat existeix realment a /uploads i retorna la ruta web relativa.
 */
function itic_resolve_upload_path(string $basePath, ?string $filename): ?string
{
    if (empty($filename)) {
        return null;
    }
    $cleanName = basename($filename);
    $diskPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $cleanName;
    if (is_file($diskPath)) {
        return $basePath . 'uploads/' . rawurlencode($cleanName);
    }
    return null;
}

/**
 * Obté les inicials d'un nom per mostrar a l'avatar circular.
 */
function itic_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (empty($parts) || $parts[0] === '') {
        return 'U';
    }
    $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
    $second = isset($parts[1]) ? mb_strtoupper(mb_substr($parts[1], 0, 1)) : '';
    return $first . $second;
}

/**
 * Valida i resol una ruta de redirecció relativa a l'arrel del projecte (evita open redirects).
 */
function itic_safe_local_redirect(?string $url, string $fallback, string $callerPrefix = ''): string
{
    if (empty($url)) {
        return $callerPrefix . $fallback;
    }
    $trimmed = ltrim(trim($url), '/');
    if (preg_match('#^(https?:)?//#i', $url) || strpos($trimmed, '..') !== false || strpos($trimmed, "\n") !== false || strpos($trimmed, "\r") !== false) {
        return $callerPrefix . $fallback;
    }
    return $callerPrefix . $trimmed;
}

/**
 * Consulta les ressenyes/publicacions aplicant filtres (media_id, tipus, cerca, ordre)
 * i carrega els comentaris associats en una sola consulta addicional.
 */
function itic_fetch_feed_data(mysqli $conn, array $filters = []): array
{
    $mediaId = isset($filters['media_id']) ? intval($filters['media_id']) : 0;
    $tipus = $filters['tipus'] ?? '';
    $cerca = trim($filters['cerca'] ?? '');
    $ordre = $filters['ordre'] ?? 'recents';

    $where = [];
    $params = [];
    $types = '';

    if ($mediaId > 0) {
        $where[] = 'r.media_id = ?';
        $params[] = $mediaId;
        $types .= 'i';
    }

    if (in_array($tipus, ['joc', 'pelicula', 'serie'], true)) {
        $where[] = 'm.tipus = ?';
        $params[] = $tipus;
        $types .= 's';
    }

    if ($cerca !== '') {
        $where[] = '(m.titol LIKE ? OR r.comentari LIKE ? OR u.nom LIKE ?)';
        $like = '%' . $cerca . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }

    $orderSqlMap = [
        'recents' => 'r.data_publicacio DESC, r.id DESC',
        'valoracio' => 'r.valoracio DESC, r.data_publicacio DESC',
        'comentaris' => 'total_comentaris DESC, r.data_publicacio DESC',
        'mesclat' => 'RAND()',
    ];
    $orderSql = $orderSqlMap[$ordre] ?? $orderSqlMap['recents'];

    $sql = "SELECT r.*, u.nom AS usuari_nom, u.rol AS usuari_rol,
                   m.titol AS media_titol, m.tipus AS media_tipus, m.caratula AS media_caratula,
                   (SELECT COUNT(*) FROM comentaris c WHERE c.resenya_id = r.id) AS total_comentaris
            FROM resenyes r
            JOIN usuaris u ON r.usuari_id = u.id
            JOIN media m ON r.media_id = m.id";

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY $orderSql";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $posts = [];
    $postIds = [];
    while ($row = $res->fetch_assoc()) {
        $posts[] = $row;
        $postIds[] = (int) $row['id'];
    }
    $stmt->close();

    // Carregar tots els comentaris d'aquestes publicacions en una única consulta
    $commentsByPost = [];
    if (!empty($postIds)) {
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));
        $commentTypes = str_repeat('i', count($postIds));
        $sqlComments = "SELECT c.*, u.nom AS usuari_nom, u.rol AS usuari_rol
                        FROM comentaris c
                        JOIN usuaris u ON c.usuari_id = u.id
                        WHERE c.resenya_id IN ($placeholders)
                        ORDER BY c.data_comentari ASC, c.id ASC";
        $stmtC = $conn->prepare($sqlComments);
        $stmtC->bind_param($commentTypes, ...$postIds);
        $stmtC->execute();
        $resC = $stmtC->get_result();
        while ($c = $resC->fetch_assoc()) {
            $commentsByPost[(int) $c['resenya_id']][] = $c;
        }
        $stmtC->close();
    }

    return [
        'posts' => $posts,
        'commentsByPost' => $commentsByPost,
    ];
}

/**
 * Renderitza una targeta de publicació estil Instagram / TikTok.
 */
function itic_render_feed_card(
    array $post,
    array $comments,
    string $basePath,
    int $currentUserId,
    string $currentRole,
    string $returnUrl,
    bool $showTopicLink = true
): void {
    $postId = (int) $post['id'];
    $mediaId = (int) $post['media_id'];
    $meta = itic_media_meta($post['media_tipus']);
    $capturaUrl = itic_resolve_upload_path($basePath, $post['captura'] ?? null);
    $caratulaUrl = itic_resolve_upload_path($basePath, $post['media_caratula'] ?? null);
    $visualUrl = $capturaUrl ?: $caratulaUrl;
    $isOwnerOrAdmin = ((int) $post['usuari_id'] === $currentUserId || $currentRole === 'admin');
    $topicHref = $basePath . 'resenyes/index.php?media_id=' . $mediaId;
    $stars = str_repeat('★', max(1, min(5, (int) $post['valoracio']))) . str_repeat('☆', max(0, 5 - (int) $post['valoracio']));
    ?>
    <article class="post-card" id="post-<?php echo $postId; ?>">
        <!-- Capçalera de l'autor i etiqueta del tema -->
        <div class="post-header">
            <div class="d-flex align-items-center gap-2">
                <div class="avatar-circle"><?php echo htmlspecialchars(itic_initials($post['usuari_nom'])); ?></div>
                <div>
                    <div class="fw-bold d-flex align-items-center gap-1">
                        <span><?php echo htmlspecialchars($post['usuari_nom']); ?></span>
                        <?php if ($post['usuari_rol'] === 'admin'): ?>
                            <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted-itic">
                        <?php echo date('d/m/Y H:i', strtotime($post['data_publicacio'])); ?>
                    </div>
                </div>
            </div>

            <?php if ($showTopicLink): ?>
                <a href="<?php echo htmlspecialchars($topicHref); ?>"
                   class="topic-pill-link <?php echo $meta['badgeClass']; ?>"
                   title="Veure totes les publicacions sobre <?php echo htmlspecialchars($post['media_titol']); ?>">
                    <i class="bi <?php echo $meta['icon']; ?>"></i>
                    <span><?php echo htmlspecialchars($post['media_titol']); ?></span>
                </a>
            <?php else: ?>
                <span class="topic-pill-link <?php echo $meta['badgeClass']; ?>">
                    <i class="bi <?php echo $meta['icon']; ?>"></i>
                    <span><?php echo htmlspecialchars($meta['label']); ?></span>
                </span>
            <?php endif; ?>
        </div>

        <!-- Contingut visual estil Instagram / TikTok -->
        <div class="post-visual-stage">
            <div class="rating-overlay">
                <span><?php echo $stars; ?></span>
                <span class="ms-1 text-white"><?php echo (int) $post['valoracio']; ?>/5</span>
            </div>

            <?php if ($visualUrl !== null): ?>
                <a href="<?php echo htmlspecialchars($topicHref); ?>" class="d-block text-decoration-none">
                    <img src="<?php echo htmlspecialchars($visualUrl); ?>"
                         alt="<?php echo htmlspecialchars($post['media_titol']); ?>"
                         class="post-photo">
                </a>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($topicHref); ?>" class="text-decoration-none text-white d-block">
                    <div class="post-poster-fallback <?php echo $meta['posterClass']; ?>">
                        <div class="poster-watermark"><i class="bi <?php echo $meta['icon']; ?>"></i></div>
                        <span class="badge align-self-start mb-2 <?php echo $meta['badgeClass']; ?>">
                            <?php echo $meta['emoji'] . ' ' . htmlspecialchars($meta['label']); ?>
                        </span>
                        <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($post['media_titol']); ?></h3>
                        <small class="text-white-50">
                            Fes clic per veure totes les publicacions d'aquest tema →
                        </small>
                    </div>
                </a>
            <?php endif; ?>
        </div>

        <!-- Text de la ressenya i accions -->
        <div class="post-body">
            <p class="post-caption mb-2">
                <strong class="me-1"><?php echo htmlspecialchars($post['usuari_nom']); ?></strong>
                <?php echo nl2br(htmlspecialchars($post['comentari'])); ?>
            </p>

            <div class="post-actions">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button class="btn btn-sm btn-outline-light rounded-pill px-3"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#comments-<?php echo $postId; ?>"
                            aria-expanded="false">
                        <i class="bi bi-chat-dots me-1"></i>
                        Comentaris (<?php echo count($comments); ?>)
                    </button>

                    <?php if ($showTopicLink): ?>
                        <a href="<?php echo htmlspecialchars($topicHref); ?>"
                           class="btn btn-sm btn-outline-info rounded-pill px-3">
                            <i class="bi bi-collection me-1"></i>Veure tema
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($isOwnerOrAdmin): ?>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?php echo $basePath; ?>resenyes/edit.php?id=<?php echo $postId; ?>&redirect=<?php echo urlencode($returnUrl); ?>"
                           class="btn btn-sm btn-outline-warning rounded-pill px-3">
                            <i class="bi bi-pencil me-1"></i>Editar
                        </a>
                        <a href="<?php echo $basePath; ?>resenyes/delete.php?id=<?php echo $postId; ?>&redirect=<?php echo urlencode($returnUrl); ?>"
                           class="btn btn-sm btn-outline-danger rounded-pill px-3"
                           onclick="return confirm('Segur que vols eliminar aquesta publicació?');">
                            <i class="bi bi-trash me-1"></i>Eliminar
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Secció de comentaris desplegable -->
        <div class="collapse <?php echo count($comments) > 0 ? 'show' : ''; ?> comments-box" id="comments-<?php echo $postId; ?>">
            <?php if (!empty($comments)): ?>
                <div class="mb-2">
                    <?php foreach ($comments as $comment): ?>
                        <?php $canDeleteComment = ((int) $comment['usuari_id'] === $currentUserId || $currentRole === 'admin'); ?>
                        <div class="comment-item">
                            <div class="d-flex align-items-start gap-2">
                                <div class="avatar-circle avatar-sm"><?php echo htmlspecialchars(itic_initials($comment['usuari_nom'])); ?></div>
                                <div class="small">
                                    <span class="fw-semibold text-white"><?php echo htmlspecialchars($comment['usuari_nom']); ?></span>
                                    <span class="text-light ms-1"><?php echo htmlspecialchars($comment['text_comentari']); ?></span>
                                    <div class="text-muted-itic" style="font-size: 0.72rem;">
                                        <?php echo date('d/m/Y H:i', strtotime($comment['data_comentari'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php if ($canDeleteComment): ?>
                                <a href="<?php echo $basePath; ?>resenyes/comment.php?action=delete&id=<?php echo (int) $comment['id']; ?>&resenya_id=<?php echo $postId; ?>&redirect=<?php echo urlencode($returnUrl); ?>"
                                   class="text-danger small text-decoration-none ms-2"
                                   title="Eliminar comentari"
                                   onclick="return confirm('Vols eliminar aquest comentari?');">
                                    <i class="bi bi-x-circle"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?php echo $basePath; ?>resenyes/comment.php" method="POST" class="d-flex gap-2 mt-2">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="resenya_id" value="<?php echo $postId; ?>">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($returnUrl); ?>">
                <input type="text" name="text_comentari" class="form-control form-control-sm"
                       placeholder="Escriu un comentari..." maxlength="500" required>
                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Enviar</button>
            </form>
        </div>
    </article>
    <?php
}
?>
