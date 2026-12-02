<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: ../error.php?msg=" . urlencode("Accés no autoritzat. Només administradors."));
    exit();
}

$pageTitle = 'Afegir Contingut';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titol = trim($_POST['titol'] ?? '');
    $tipus = $_POST['tipus'] ?? '';
    $sinopsi = trim($_POST['sinopsi'] ?? '');
    $data = $_POST['data_llansament'] ?? '';
    $caratulaNom = null;

    if ($titol === '' || !in_array($tipus, ['joc', 'pelicula', 'serie'], true) || $data === '') {
        $error = "Tots els camps obligatoris s'han d'omplir correctament.";
    } else {
        // Comprovar duplicats (títol + tipus)
        $stmtDup = $conn->prepare("SELECT id FROM media WHERE titol = ? AND tipus = ?");
        $stmtDup->bind_param("ss", $titol, $tipus);
        $stmtDup->execute();
        $isDuplicate = $stmtDup->get_result()->num_rows > 0;
        $stmtDup->close();

        if ($isDuplicate) {
            $error = "Ja existeix un element amb aquest títol i categoria al catàleg.";
        } else {
            // Gestió opcional de pujada de caràtula
            if (isset($_FILES['caratula']) && $_FILES['caratula']['error'] === UPLOAD_ERR_OK) {
                $fileExtension = strtolower(pathinfo($_FILES['caratula']['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($fileExtension, $allowedExtensions, true)) {
                    $error = "Format d'imatge no permès. Usa JPG, PNG o WEBP.";
                } else {
                    $uploadDir = '../uploads/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newFileName = 'cover_' . md5(time() . $_FILES['caratula']['name']) . '.' . $fileExtension;
                    if (move_uploaded_file($_FILES['caratula']['tmp_name'], $uploadDir . $newFileName)) {
                        $caratulaNom = $newFileName;
                    }
                }
            }

            if ($error === '') {
                $stmt = $conn->prepare("INSERT INTO media (titol, tipus, sinopsi, caratula, data_llansament) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $titol, $tipus, $sinopsi, $caratulaNom, $data);
                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Error al guardar a la base de dades.";
                    $stmt->close();
                }
            }
        }
    }
}

include '../header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="itic-card p-4">
            <h2 class="fw-bold mb-3">➕ Afegir Nou Contingut al Catàleg</h2>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Títol</label>
                    <input type="text" name="titol" class="form-control" value="<?php echo htmlspecialchars($_POST['titol'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tipus</label>
                    <select name="tipus" class="form-select" required>
                        <option value="joc" <?php if (($_POST['tipus'] ?? '') === 'joc') echo 'selected'; ?>>🎮 Joc</option>
                        <option value="pelicula" <?php if (($_POST['tipus'] ?? '') === 'pelicula') echo 'selected'; ?>>🎬 Pel·lícula</option>
                        <option value="serie" <?php if (($_POST['tipus'] ?? '') === 'serie') echo 'selected'; ?>>📺 Sèrie</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sinopsi</label>
                    <textarea name="sinopsi" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['sinopsi'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Data de Llançament</label>
                    <input type="date" name="data_llansament" class="form-control" value="<?php echo htmlspecialchars($_POST['data_llansament'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Caràtula / Portada (Opcional)</label>
                    <input type="file" name="caratula" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">Guardar Contingut</button>
                <a href="index.php" class="btn btn-outline-light w-100 rounded-pill mt-2">Cancel·lar</a>
            </form>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
