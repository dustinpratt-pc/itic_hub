<?php
session_start();
// Recogemos el mensaje de error por GET si existe, o ponemos uno genérico
$missatge = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : "S'ha produït un error inesperat a l'aplicació.";
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Error - ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container text-center mt-5">
        <div class="card shadow p-5 mx-auto" style="max-width: 500px;">
            <h1 class="text-danger mb-3">⚠️ Error</h1>
            <p class="lead"><?php echo $missatge; ?></p>
            <a href="index.php" class="btn btn-primary mt-3">Tornar a l'Inici</a>
        </div>
    </div>
</body>
</html>