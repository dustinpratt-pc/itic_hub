<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$pageTitle = 'Catàleg Multimèdia';
$cerca = isset($_GET['cerca']) ? trim($_GET['cerca']) : '';
$tipus = isset($_GET['tipus']) && in_array($_GET['tipus'], ['joc', 'pelicula', 'serie'], true) ? $_GET['tipus'] : '';
$ordreKey = $_GET['ordre'] ?? 'titol';

$orderMap = [
    'titol' => 'm.titol ASC',
    'data' => 'm.data_llansament DESC',
    'popular' => 'total_resenyes DESC, m.titol ASC',
    'valoracio' => 'mitjana_valoracio DESC, total_resenyes DESC',
];
$ordreSql = $orderMap[$ordreKey] ?? $orderMap['titol'];

$where = [];
$params = [];
$types = '';

if ($tipus !== '') {
    $where[] = 'm.tipus = ?';
    $params[] = $tipus;
    $types .= 's';
}

if ($cerca !== '') {
    $where[] = '(m.titol LIKE ? OR m.sinopsi LIKE ?)';
    $searchTerm = "%$cerca%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

$sql = "SELECT m.*,
               COUNT(r.id) AS total_resenyes,
               ROUND(AVG(r.valoracio), 1) AS mitjana_valoracio
        FROM media m
        LEFT JOIN resenyes r ON r.media_id = m.id";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= " GROUP BY m.id ORDER BY $ordreSql";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

include '../header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h2 class="fw-bold mb-1">🗂️ Catàleg Multimèdia</h2>
        <p class="text-muted-itic small mb-0">
            Clica sobre qualsevol joc, pel·lícula o sèrie per veure totes les publicacions i ressenyes d'aquell tema.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="../index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
            <i class="bi bi-fire me-1"></i>Tornar al Feed
        </a>
        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
            <a href="create.php" class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-plus-lg me-1"></i>Afegir Nou Contingut
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Pestanyes per categoria -->
<div class="filter-pills-bar mb-3">
    <?php
    $catTabs = [
        '' => '✨ Tots',
        'joc' => '🎮 Jocs',
        'pelicula' => '🎬 Pel·lícules',
        'serie' => '📺 Sèries',
    ];
    foreach ($catTabs as $key => $label):
        $tabParams = array_filter([
            'tipus' => $key,
            'cerca' => $cerca,
            'ordre' => $ordreKey !== 'titol' ? $ordreKey : '',
        ], fn($v) => $v !== '');
        $href = 'index.php' . (!empty($tabParams) ? '?' . http_build_query($tabParams) : '');
    ?>
        <a href="<?php echo htmlspecialchars($href); ?>" class="filter-pill <?php echo $tipus === $key ? 'active' : ''; ?>">
            <?php echo $label; ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Formulari de Cerca i Ordenació -->
<form method="GET" class="itic-card p-3 mb-4">
    <input type="hidden" name="tipus" value="<?php echo htmlspecialchars($tipus); ?>">
    <div class="row g-2">
        <div class="col-md-6">
            <input type="text" name="cerca" class="form-control" placeholder="Cercar per títol o sinopsi..." value="<?php echo htmlspecialchars($cerca); ?>">
        </div>
        <div class="col-md-4">
            <select name="ordre" class="form-select">
                <option value="titol" <?php if ($ordreKey === 'titol') echo 'selected'; ?>>Ordenar per Títol (A-Z)</option>
                <option value="data" <?php if ($ordreKey === 'data') echo 'selected'; ?>>Ordenar per Més Recent</option>
                <option value="popular" <?php if ($ordreKey === 'popular') echo 'selected'; ?>>Ordenar per Més Publicacions</option>
                <option value="valoracio" <?php if ($ordreKey === 'valoracio') echo 'selected'; ?>>Ordenar per Millor Valoració</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100 rounded-pill">Filtrar</button>
        </div>
    </div>
</form>

<!-- Llistat en graella clicable -->
<div class="row g-4">
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <?php
            $mediaId = (int) $row['id'];
            $meta = itic_media_meta($row['tipus']);
            $coverUrl = itic_resolve_upload_path('../', $row['caratula'] ?? null);
            $topicHref = '../resenyes/index.php?media_id=' . $mediaId;
            $totalPosts = (int) $row['total_resenyes'];
            $avgRating = $row['mitjana_valoracio'];
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="catalog-card">
                    <!-- Portada clicable cap al feed específic del tema -->
                    <a href="<?php echo htmlspecialchars($topicHref); ?>" class="catalog-cover-link">
                        <div class="rating-overlay">
                            <?php if ($avgRating !== null): ?>
                                ⭐ <?php echo htmlspecialchars($avgRating); ?>/5
                            <?php else: ?>
                                ☆ Sense notes
                            <?php endif; ?>
                        </div>

                        <?php if ($coverUrl !== null): ?>
                            <img src="<?php echo htmlspecialchars($coverUrl); ?>"
                                 alt="<?php echo htmlspecialchars($row['titol']); ?>"
                                 class="catalog-cover-img">
                        <?php else: ?>
                            <div class="catalog-cover-fallback <?php echo $meta['posterClass']; ?>">
                                <div class="poster-watermark"><i class="bi <?php echo $meta['icon']; ?>"></i></div>
                                <span class="badge align-self-start mb-2 <?php echo $meta['badgeClass']; ?>">
                                    <?php echo $meta['emoji'] . ' ' . htmlspecialchars($meta['label']); ?>
                                </span>
                                <h5 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($row['titol']); ?></h5>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <a href="<?php echo htmlspecialchars($topicHref); ?>" class="text-decoration-none text-white">
                                <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($row['titol']); ?></h5>
                            </a>
                            <span class="badge <?php echo $meta['badgeClass']; ?>"><?php echo htmlspecialchars($meta['label']); ?></span>
                        </div>

                        <p class="text-muted-itic small flex-grow-1 mb-2">
                            <?php echo htmlspecialchars($row['sinopsi']); ?>
                        </p>

                        <div class="small text-muted-itic mb-3">
                            <i class="bi bi-calendar3 me-1"></i>Llançament: <?php echo htmlspecialchars($row['data_llansament']); ?>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="<?php echo htmlspecialchars($topicHref); ?>" class="btn btn-primary btn-sm rounded-pill flex-grow-1 fw-semibold">
                                <i class="bi bi-collection-play me-1"></i>Veure publicacions (<?php echo $totalPosts; ?>)
                            </a>
                            <a href="../resenyes/create.php?media_id=<?php echo $mediaId; ?>"
                               class="btn btn-outline-success btn-sm rounded-pill px-3"
                               title="Publicar sobre aquest tema">
                                <i class="bi bi-plus-lg"></i>
                            </a>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                        <div class="card-footer px-3 py-2 d-flex justify-content-between">
                            <a href="edit.php?id=<?php echo $mediaId; ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                <i class="bi bi-pencil me-1"></i>Editar
                            </a>
                            <a href="delete.php?id=<?php echo $mediaId; ?>"
                               class="btn btn-sm btn-outline-danger rounded-pill px-3"
                               onclick="return confirm('Segur que vols eliminar aquest element i totes les seves publicacions?');">
                                <i class="bi bi-trash me-1"></i>Eliminar
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="itic-card p-5 text-center">
                <h5>No s'ha trobat cap element al catàleg</h5>
                <p class="text-muted-itic small mb-0">Prova amb una altra cerca o categoria.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include '../footer.php';
?>
