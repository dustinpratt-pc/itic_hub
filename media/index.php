<?php
session_start();
require_once '../config/db.php';

// Control d'accés: Si no està logat, redirigir a login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Sistema de cerca i ordenació
$cerca = isset($_GET['cerca']) ? trim($_GET['cerca']) : '';
$ordre = isset($_GET['ordre']) && $_GET['ordre'] === 'data' ? 'data_llansament DESC' : 'titol ASC';

if (!empty($cerca)) {
    $stmt = $conn->prepare("SELECT * FROM media WHERE titol LIKE ? OR sinopsi LIKE ? ORDER BY $ordre");
    $searchTerm = "%$cerca%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
} else {
    $stmt = $conn->prepare("SELECT * FROM media ORDER BY $ordre");
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Catàleg Multimèdia - ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <a href="../index.php" class="btn btn-secondary mb-3">← Tornar a l'Inici</a>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>🎮 Catàleg Multimèdia</h2>
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <a href="create.php" class="btn btn-primary">+ Afegir Nou Contingut</a>
            <?php endif; ?>
        </div>

        <!-- Formulari de Cerca i Ordenació -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-6">
                <input type="text" name="cerca" class="form-control" placeholder="Cercar per títol o sinopsi..." value="<?php echo htmlspecialchars($cerca); ?>">
            </div>
            <div class="col-md-4">
                <select name="ordre" class="form-select">
                    <option value="titol" <?php if($ordre=='titol ASC') echo 'selected'; ?>>Ordenar per Títol (A-Z)</option>
                    <option value="data" <?php if($ordre=='data_llansament DESC') echo 'selected'; ?>>Ordenar per Més Recent</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100">Filtrar</button>
            </div>
        </form>

        <!-- Llistat en graella -->
        <div class="row">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <span class="badge bg-info text-dark mb-2"><?php echo ucfirst($row['tipus']); ?></span>
                                <h5 class="card-title"><?php echo htmlspecialchars($row['titol']); ?></h5>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars($row['sinopsi']); ?></p>
                                <p class="card-text"><small class="text-muted"> Llançament: <?php echo $row['data_llansament']; ?></small></p>
                            </div>
                            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                                <div class="card-footer bg-white d-flex justify-content-between">
                                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Segur que vols eliminar aquest element?');">Eliminar</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-warning">No s'ha trobat cap element al catàleg.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php $stmt->close(); ?>