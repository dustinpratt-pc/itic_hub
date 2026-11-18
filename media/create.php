<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../error.php?msg=Accés no autoritzat");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titol = trim($_POST['titol']);
    $tipus = $_POST['tipus'];
    $sinopsi = trim($_POST['sinopsi']);
    $data = $_POST['data_llansament'];

    if (empty($titol) || empty($tipus) || empty($data)) {
        $error = "Tots els camps obligatoris s'han d'omplir.";
    } else {
        $stmt = $conn->prepare("INSERT INTO media (titol, tipus, sinopsi, data_llansament) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $titol, $tipus, $sinopsi, $data);
        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        } else {
            $error = "Error al guardar a la base de dades.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Afegir Contingut - ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5" style="max-width: 600px;">
        <div class="card shadow p-4">
            <h2>Afegir Nou Contingut</h2>
            <?php if(!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Títol</label>
                    <input type="text" name="titol" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tipus</label>
                    <select name="tipus" class="form-select">
                        <option value="joc">Joc</option>
                        <option value="pelicula">Pel·lícula</option>
                        <option value="serie">Sèrie</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sinopsi</label>
                    <textarea name="sinopsi" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Data de Llançament</label>
                    <input type="date" name="data_llansament" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Guardar Contingut</button>
                <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel·lar</a>
            </form>
        </div>
    </div>
</body>
</html>