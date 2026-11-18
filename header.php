<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">🎮 ITIC Hub</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item"><a class="nav-link" href="resenyes/index.php">Resenyes</a></li>
                        <li class="nav-item"><a class="nav-link" href="media/index.php">Catàleg Multimèdia</a></li>
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <li class="nav-item"><a class="nav-link text-warning" href="media/create.php">+ Afegir Contingut (Admin)</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <span class="navbar-text">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="text-light me-3">👤 <?php echo htmlspecialchars($_SESSION['user_email']); ?> (<span class="badge bg-secondary"><?php echo htmlspecialchars($_SESSION['rol']); ?></span>)</span>
                        <a href="logout.php" class="btn btn-outline-danger btn-sm">Tancar Sessió</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light btn-sm me-2">Iniciar Sessió</a>
                        <a href="register.php" class="btn btn-primary btn-sm">Registrar-se</a>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </nav>
    <div class="container"></div>