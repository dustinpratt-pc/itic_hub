<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Obtenir totes les ressenyes unides amb usuaris i media
$query = "SELECT r.*, u.nom AS usuari_nom, m.titol AS media_titol, m.tipus 
          FROM resenyes r 
          JOIN usuaris u ON r.usuari_id = u.id 
          JOIN media m ON r.media_id = m.id 
          ORDER BY r.data_publicacio DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Ressenyes - ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <a href="../index.php" class="btn btn-secondary mb-3">← Tornar a l'Inici</a>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>💬 Ressenyes de la Comunitat</h2>
            <a href="create.php" class="btn btn-success">+ Nova Ressenya</a>
        </div>

        <div class="row">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title text-primary"><?php echo htmlspecialchars($row['media_titol']); ?> <small class="text-muted fs-6">(<?php echo $row['tipus']; ?>)</small></h5>
                                    <span class="text-warning fw-bold">⭐ <?php echo $row['valoracio']; ?>/5</span>
                                </div>
                                <h6 class="card-subtitle mb-2 text-muted">Per: <?php echo htmlspecialchars($row['usuari_nom']); ?> el <?php echo $row['data_publicacio']; ?></h6>
                                <p class="card-text mt-3"><?php echo nl2br(htmlspecialchars($row['comentari'])); ?></p>
                                
                                <?php if (!empty($row['captura'])): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-secondary">Captura adjunta</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($row['usuari_id'] == $_SESSION['user_id'] || $_SESSION['rol'] === 'admin'): ?>
                                <div class="card-footer bg-white">
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Vols eliminar aquesta resenya?');">Eliminar</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-info">Encara no hi ha cap resenya publicada. Sigues el primer!</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>