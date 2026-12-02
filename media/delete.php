<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: ../error.php?msg=" . urlencode("Accés no autoritzat."));
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: ../error.php?msg=" . urlencode("Identificador de contingut no vàlid."));
    exit();
}

// Gràcies a les claus foranes amb ON DELETE CASCADE, s'esborren les ressenyes associades automàticament
$stmt = $conn->prepare("DELETE FROM media WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: index.php");
exit();
?>
