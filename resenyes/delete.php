<?php
session_start();
require_once '../config/db.php';
require_once '../includes/feed_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = (int) $_SESSION['user_id'];
$rol = $_SESSION['rol'] ?? 'estandar';
$redirect = itic_safe_local_redirect($_GET['redirect'] ?? '', 'index.php', '../');

if ($id <= 0) {
    header("Location: ../error.php?msg=" . urlencode("Identificador de publicació no vàlid."));
    exit();
}

if ($rol === 'admin') {
    $stmt = $conn->prepare("SELECT captura FROM resenyes WHERE id = ?");
    $stmt->bind_param("i", $id);
} else {
    $stmt = $conn->prepare("SELECT captura FROM resenyes WHERE id = ? AND usuari_id = ?");
    $stmt->bind_param("ii", $id, $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (!empty($row['captura'])) {
        $filePath = '../uploads/' . basename($row['captura']);
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
    $stmt->close();

    $stmtDel = $conn->prepare("DELETE FROM resenyes WHERE id = ?");
    $stmtDel->bind_param("i", $id);
    $stmtDel->execute();
    $stmtDel->close();

    header("Location: " . $redirect);
    exit();
} else {
    $stmt->close();
    header("Location: ../error.php?msg=" . urlencode("No tens permís o la publicació no existeix."));
    exit();
}
?>
