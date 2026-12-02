<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];
$rol = $_SESSION['rol'] ?? 'estandar';

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$redirect = itic_safe_local_redirect($_POST['redirect'] ?? ($_GET['redirect'] ?? 'index.php'), 'index.php', '../');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $resenyaId = isset($_POST['resenya_id']) ? intval($_POST['resenya_id']) : 0;
    $text = trim($_POST['text_comentari'] ?? '');

    if ($resenyaId <= 0 || $text === '') {
        header("Location: ../error.php?msg=" . urlencode("El comentari no pot estar buit."));
        exit();
    }

    // Verificar que la ressenya existeix
    $stmtCheck = $conn->prepare("SELECT id FROM resenyes WHERE id = ?");
    $stmtCheck->bind_param("i", $resenyaId);
    $stmtCheck->execute();
    $exists = $stmtCheck->get_result()->num_rows > 0;
    $stmtCheck->close();

    if (!$exists) {
        header("Location: ../error.php?msg=" . urlencode("La publicació que intentes comentar no existeix."));
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO comentaris (resenya_id, usuari_id, text_comentari) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $resenyaId, $userId, $text);
    $stmt->execute();
    $stmt->close();

    header("Location: " . $redirect . "#post-" . $resenyaId);
    exit();
}

if ($action === 'delete') {
    $commentId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $resenyaId = isset($_GET['resenya_id']) ? intval($_GET['resenya_id']) : 0;

    if ($commentId <= 0) {
        header("Location: ../error.php?msg=" . urlencode("Identificador de comentari no vàlid."));
        exit();
    }

    if ($rol === 'admin') {
        $stmtDel = $conn->prepare("DELETE FROM comentaris WHERE id = ?");
        $stmtDel->bind_param("i", $commentId);
    } else {
        $stmtDel = $conn->prepare("DELETE FROM comentaris WHERE id = ? AND usuari_id = ?");
        $stmtDel->bind_param("ii", $commentId, $userId);
    }
    $stmtDel->execute();
    $stmtDel->close();

    $anchor = $resenyaId > 0 ? "#post-" . $resenyaId : "";
    header("Location: " . $redirect . $anchor);
    exit();
}

header("Location: " . $redirect);
exit();
?>
