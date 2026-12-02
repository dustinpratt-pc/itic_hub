<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$pageTitle = 'Nova Publicació';
$error = '';
$preselectedMediaId = isset($_GET['media_id']) ? intval($_GET['media_id']) : (isset($_POST['media_id']) ? intval($_POST['media_id']) : 0);
$rawRedirect = $_POST['redirect'] ?? ($_GET['redirect'] ?? '');

$mediaList = $conn->query("SELECT id, titol, tipus FROM media ORDER BY titol ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $media_id = intval($_POST['media_id'] ?? 0);
    $comentari = trim($_POST['comentari'] ?? '');
    $valoracio = intval($_POST['valoracio'] ?? 0);
    $usuari_id = (int) $_SESSION['user_id'];
    $capturaNom = null;

    if ($media_id <= 0 || $comentari === '' || $valoracio < 1 || $valoracio > 5) {
        $error = "Has de seleccionar un contingut, escriure un comentari i posar una valoració entre 1 i 5.";
    } else {
        // Comprovar que el contingut multimèdia existeix
        $stmtMediaCheck = $conn->prepare("SELECT id FROM media WHERE id = ?");
        $stmtMediaCheck->bind_param("i", $media_id);
        $stmtMediaCheck->execute();
        $mediaExists = $stmtMediaCheck->get_result()->num_rows > 0;
        $stmtMediaCheck->close();

        if (!$mediaExists) {
            $error = "El contingut seleccionat no existeix al catàleg.";
        }
    }

    // Gestió de la pujada d'imatges (Bonus)
    if ($error === '' && isset($_FILES['captura']) && $_FILES['captura']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['captura']['error'] !== UPLOAD_ERR_OK) {
            $error = "Error en pujar la imatge.";
        } else {
            $fileTmpPath = $_FILES['captura']['tmp_name'];
            $fileName = $_FILES['captura']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($fileExtension, $allowedExtensions, true)) {
                $error = "Format d'imatge no permès. Només s'accepten JPG, JPEG, PNG o WEBP.";
            } else {
                $newFileName = md5(time() . $fileName . random_int(100, 999)) . '.' . $fileExtension;
                $uploadFileDir = '../uploads/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                if (move_uploaded_file($fileTmpPath, $uploadFileDir . $newFileName)) {
                    $capturaNom = $newFileName;
                } else {
                    $error = "No s'ha pogut desar la imatge al servidor.";
                }
            }
        }
    }

    if ($error === '') {
        $stmt = $conn->prepare("INSERT INTO resenyes (usuari_id, media_id, comentari, valoracio, captura) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisis", $usuari_id, $media_id, $comentari, $valoracio, $capturaNom);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            $defaultTarget = $preselectedMediaId > 0 ? 'resenyes/index.php?media_id=' . $media_id : 'index.php';
            $target = itic_safe_local_redirect($rawRedirect, $defaultTarget, '../');
            header("Location: " . $target . "#post-" . $newId);
            exit();
        } else {
            $error = "Error al registrar la publicació.";
            $stmt->close();
        }
    }
}

$cancelUrl = itic_safe_local_redirect($rawRedirect, $preselectedMediaId > 0 ? 'resenyes/index.php?media_id=' . $preselectedMediaId : 'index.php', '../');

include '../header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="itic-card p-4">
            <h2 class="fw-bold mb-3">✍️ Nova Publicació / Ressenya</h2>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <?php if ($rawRedirect !== ''): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($rawRedirect); ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Selecciona Contingut (Joc, Pel·lícula o Sèrie)</label>
                    <select name="media_id" class="form-select" required>
                        <option value="">Tria un tema del catàleg...</option>
                        <?php while ($m = $mediaList->fetch_assoc()): ?>
                            <?php $mMeta = itic_media_meta($m['tipus']); ?>
                            <option value="<?php echo (int) $m['id']; ?>" <?php if ((int) $m['id'] === $preselectedMediaId) echo 'selected'; ?>>
                                <?php echo $mMeta['emoji'] . ' ' . htmlspecialchars($m['titol']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Valoració (1 al 5)</label>
                    <select name="valoracio" class="form-select" required>
                        <?php
                        $selectedVal = isset($_POST['valoracio']) ? intval($_POST['valoracio']) : 5;
                        $ratings = [
                            5 => '⭐⭐⭐⭐⭐ (5 - Excel·lent)',
                            4 => '⭐⭐⭐⭐ (4 - Molt bo)',
                            3 => '⭐⭐⭐ (3 - Acceptable)',
                            2 => '⭐⭐ (2 - Regular)',
                            1 => '⭐ (1 - Malament)',
                        ];
                        foreach ($ratings as $val => $label):
                        ?>
                            <option value="<?php echo $val; ?>" <?php if ($selectedVal === $val) echo 'selected'; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Comentari / Experiència</label>
                    <textarea name="comentari" class="form-control" rows="4" placeholder="Comparteix què t'ha semblat..." required><?php echo htmlspecialchars($_POST['comentari'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Captura o Imatge (Opcional)</label>
                    <input type="file" name="captura" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
                <button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">Publicar Ressenya</button>
                <a href="<?php echo htmlspecialchars($cancelUrl); ?>" class="btn btn-outline-light w-100 rounded-pill mt-2">Cancel·lar</a>
            </form>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
