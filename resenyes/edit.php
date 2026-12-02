<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: ../error.php?msg=" . urlencode("Publicació no vàlida."));
    exit();
}

$stmt = $conn->prepare("SELECT * FROM resenyes WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$resenya = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$resenya) {
    header("Location: ../error.php?msg=" . urlencode("Aquesta publicació no existeix."));
    exit();
}

// Control d'accés: només l'autor o un administrador poden editar
$currentUserId = (int) $_SESSION['user_id'];
$currentRole = $_SESSION['rol'] ?? 'estandar';
if ((int) $resenya['usuari_id'] !== $currentUserId && $currentRole !== 'admin') {
    header("Location: ../error.php?msg=" . urlencode("No tens permís per editar aquesta publicació."));
    exit();
}

$pageTitle = 'Editar Publicació';
$error = '';
$rawRedirect = $_POST['redirect'] ?? ($_GET['redirect'] ?? '');
$mediaList = $conn->query("SELECT id, titol, tipus FROM media ORDER BY titol ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $media_id = intval($_POST['media_id'] ?? 0);
    $comentari = trim($_POST['comentari'] ?? '');
    $valoracio = intval($_POST['valoracio'] ?? 0);
    $capturaNom = $resenya['captura'];
    $removeCaptura = isset($_POST['remove_captura']);

    if ($media_id <= 0 || $comentari === '' || $valoracio < 1 || $valoracio > 5) {
        $error = "Has de seleccionar un contingut, escriure un comentari i posar una valoració entre 1 i 5.";
    } else {
        $stmtMediaCheck = $conn->prepare("SELECT id FROM media WHERE id = ?");
        $stmtMediaCheck->bind_param("i", $media_id);
        $stmtMediaCheck->execute();
        $mediaExists = $stmtMediaCheck->get_result()->num_rows > 0;
        $stmtMediaCheck->close();

        if (!$mediaExists) {
            $error = "El contingut seleccionat no existeix.";
        }
    }

    if ($error === '' && $removeCaptura && !empty($capturaNom)) {
        $oldPath = '../uploads/' . basename($capturaNom);
        if (is_file($oldPath)) {
            unlink($oldPath);
        }
        $capturaNom = null;
    }

    if ($error === '' && isset($_FILES['captura']) && $_FILES['captura']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['captura']['error'] !== UPLOAD_ERR_OK) {
            $error = "Error en pujar la nova imatge.";
        } else {
            $fileExtension = strtolower(pathinfo($_FILES['captura']['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($fileExtension, $allowedExtensions, true)) {
                $error = "Format d'imatge no permès. Usa JPG, JPEG, PNG o WEBP.";
            } else {
                $uploadFileDir = '../uploads/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $newFileName = md5(time() . $_FILES['captura']['name'] . random_int(100, 999)) . '.' . $fileExtension;
                if (move_uploaded_file($_FILES['captura']['tmp_name'], $uploadFileDir . $newFileName)) {
                    if (!empty($capturaNom) && is_file($uploadFileDir . basename($capturaNom))) {
                        unlink($uploadFileDir . basename($capturaNom));
                    }
                    $capturaNom = $newFileName;
                } else {
                    $error = "No s'ha pogut desar la nova imatge.";
                }
            }
        }
    }

    if ($error === '') {
        $stmtUpdate = $conn->prepare("UPDATE resenyes SET media_id = ?, comentari = ?, valoracio = ?, captura = ? WHERE id = ?");
        $stmtUpdate->bind_param("isisi", $media_id, $comentari, $valoracio, $capturaNom, $id);
        if ($stmtUpdate->execute()) {
            $stmtUpdate->close();
            $target = itic_safe_local_redirect($rawRedirect, 'index.php', '../');
            header("Location: " . $target . "#post-" . $id);
            exit();
        } else {
            $error = "Error al actualitzar la publicació.";
            $stmtUpdate->close();
        }
    }
}

$cancelUrl = itic_safe_local_redirect($rawRedirect, 'index.php', '../');
$existingImg = itic_resolve_upload_path('../', $resenya['captura'] ?? null);

include '../header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="itic-card p-4">
            <h2 class="fw-bold mb-3">✏️ Editar Publicació</h2>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <?php if ($rawRedirect !== ''): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($rawRedirect); ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Contingut</label>
                    <select name="media_id" class="form-select" required>
                        <?php while ($m = $mediaList->fetch_assoc()): ?>
                            <?php $mMeta = itic_media_meta($m['tipus']); ?>
                            <option value="<?php echo (int) $m['id']; ?>" <?php if ((int) $m['id'] === (int) $resenya['media_id']) echo 'selected'; ?>>
                                <?php echo $mMeta['emoji'] . ' ' . htmlspecialchars($m['titol']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Valoració (1 al 5)</label>
                    <select name="valoracio" class="form-select" required>
                        <?php
                        $ratings = [
                            5 => '⭐⭐⭐⭐⭐ (5 - Excel·lent)',
                            4 => '⭐⭐⭐⭐ (4 - Molt bo)',
                            3 => '⭐⭐⭐ (3 - Acceptable)',
                            2 => '⭐⭐ (2 - Regular)',
                            1 => '⭐ (1 - Malament)',
                        ];
                        foreach ($ratings as $val => $label):
                        ?>
                            <option value="<?php echo $val; ?>" <?php if ((int) $resenya['valoracio'] === $val) echo 'selected'; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Comentari / Experiència</label>
                    <textarea name="comentari" class="form-control" rows="4" required><?php echo htmlspecialchars($resenya['comentari']); ?></textarea>
                </div>
                <?php if ($existingImg !== null): ?>
                    <div class="mb-3">
                        <label class="form-label d-block">Imatge actual</label>
                        <img src="<?php echo htmlspecialchars($existingImg); ?>" alt="Captura actual" class="img-fluid rounded-3 mb-2" style="max-height: 180px;">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_captura" id="removeCaptura">
                            <label class="form-check-label small" for="removeCaptura">Eliminar imatge actual</label>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Substituir imatge (Opcional)</label>
                    <input type="file" name="captura" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
                <button type="submit" class="btn btn-warning w-100 rounded-pill fw-semibold">Desar Canvis</button>
                <a href="<?php echo htmlspecialchars($cancelUrl); ?>" class="btn btn-outline-light w-100 rounded-pill mt-2">Cancel·lar</a>
            </form>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
