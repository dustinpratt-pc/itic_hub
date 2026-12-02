<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Calcular ruta base relativa segons el subdirectori actual (arrel, /media o /resenyes)
if (!isset($basePath)) {
    $currentDir = basename(dirname($_SERVER['PHP_SELF']));
    $basePath = in_array($currentDir, ['media', 'resenyes']) ? '../' : '';
}

$currentScript = basename($_SERVER['PHP_SELF']);
$currentFolder = basename(dirname($_SERVER['PHP_SELF']));
$isFeedActive = ($currentFolder !== 'media' && $currentFolder !== 'resenyes' && $currentScript === 'index.php')
    || ($currentFolder === 'resenyes' && $currentScript === 'index.php');
$isCatalogActive = ($currentFolder === 'media');
$isPublishActive = ($currentFolder === 'resenyes' && $currentScript === 'create.php');
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ITIC Hub' : 'ITIC Hub'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo $basePath; ?>css/style.css" rel="stylesheet">
</head>
<body class="itic-body">
    <nav class="navbar navbar-expand-lg navbar-dark itic-navbar mb-4">
        <div class="container">
            <a class="navbar-brand itic-brand" href="<?php echo $basePath; ?>index.php">
                <i class="bi bi-controller me-1"></i>ITIC Hub
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#iticNavbar" aria-controls="iticNavbar" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="iticNavbar">
                <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link itic-nav-pill <?php echo $isFeedActive ? 'active' : ''; ?>" href="<?php echo $basePath; ?>index.php">
                                <i class="bi bi-fire me-1"></i>Per a tu (Feed)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link itic-nav-pill <?php echo $isCatalogActive ? 'active' : ''; ?>" href="<?php echo $basePath; ?>media/index.php">
                                <i class="bi bi-grid-3x3-gap-fill me-1"></i>Catàleg
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link itic-nav-pill nav-publish <?php echo $isPublishActive ? 'active' : ''; ?>" href="<?php echo $basePath; ?>resenyes/create.php">
                                <i class="bi bi-plus-circle-fill me-1"></i>Publicar
                            </a>
                        </li>
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link itic-nav-pill text-warning" href="<?php echo $basePath; ?>media/create.php">
                                    <i class="bi bi-shield-plus me-1"></i>+ Afegir al Catàleg
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="text-light small d-flex align-items-center gap-2 me-2">
                            <i class="bi bi-person-circle fs-5 text-info"></i>
                            <span>
                                <strong><?php echo htmlspecialchars($_SESSION['user_nom'] ?? $_SESSION['user_email']); ?></strong>
                                <span class="text-muted-itic d-none d-xl-inline">(<?php echo htmlspecialchars($_SESSION['user_email']); ?>)</span>
                            </span>
                            <span class="badge <?php echo ($_SESSION['rol'] === 'admin') ? 'bg-warning text-dark' : 'bg-secondary'; ?>">
                                <?php echo htmlspecialchars($_SESSION['rol']); ?>
                            </span>
                        </span>
                        <a href="<?php echo $basePath; ?>logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                            <i class="bi bi-box-arrow-right me-1"></i>Sortir
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $basePath; ?>login.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Iniciar Sessió</a>
                        <a href="<?php echo $basePath; ?>register.php" class="btn btn-primary btn-sm rounded-pill px-3">Registrar-se</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="container pb-4">
