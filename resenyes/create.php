<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$error = '';
// Obtenir elements media per al desplegable
$mediaList = $conn->query("SELECT id, titol FROM media");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $media_id = $_POST['media_id'];
    $comentari = trim($_POST['comentari']);
    $valoracio = intval($_POST['valoracio']);
    $usuari_id = $_SESSION['user_id'];
    $capturaNom = null;

    // Gestió de la pujada d'imatges (Bonus)
    if (isset($_FILES['captura']) && $_FILES['captura']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['captura']['tmp_name'];
        $fileName = $_FILES['captura']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $uploadFileDir = '../uploads/';
            
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            $dest_path = $uploadFileDir . $newFileName;
            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $capturaNom = $newFileName;
            }
        }
    }

    if (empty($comentari) || $valoracio < 1 || $valoracio > 5) {
        $error = "El comentari és obligatori i la valoració ha de ser entre 1 i 5.";
    } else {
        $stmt = $conn->prepare("INSERT INTO resenyes (usuari_id, media_id, comentari, valoracio, captura) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisis", $usuari_id, $media_id, $comentari, $valoracio, $capturaNom);
        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        } else {
            $error = "Error al registrar la resenya.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Nova Ressenya - ITIC Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5" style="max-width: 600px;">
        <div class="card shadow p-4">
            <h2>Escriure una Ressenya</h2>
            <?php if(!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Selecciona Contingut</label>
                    <select name="media_id" class="form-select" required>
                        <?php while($m = $mediaList->fetch_assoc()): ?>
                            <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['titol']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Valoració (1 al 5)</label>
                    <select name="valoracio" class="form-select" required>
                        <option value="5">⭐⭐⭐⭐⭐ (5 - Excel·lent)</option>
                        <option value="4">⭐⭐⭐⭐ (4 - Molt bo)</option>
                        <option value="3">⭐⭐⭐ (3 - Acceptable)</option>
                        <option value="2">⭐⭐ (2 - Regular)</option>
                        <option value="1">⭐ (1 - Malament)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Comentari / Experiència</label>
                    <textarea name="comentari" class="form-control" rows="4" required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Captura o Imatge (Opcional)</label>
                    <input type="file" name="captura" class="form-control">
                </div>
                <button type="submit" class="btn btn-success w-100">Publicar Ressenya</button>
                <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel·lar</a>
            </form>
        </div>
    </div>
</body>
</html>