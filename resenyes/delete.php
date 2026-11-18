<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];
$rol = $_SESSION['rol'];

if ($id > 0) {
    // Comprovar si la ressenya pertany a l'usuari o si és admin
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
        // Esborrar la imatge física si existeix
        if (!empty($row['captura']) && file_exists('../uploads/' . $row['captura'])) {
            unlink('../uploads/' . $row['captura']);
        }
        $stmt->close();

        // Esborrar registre de la base de dades
        $stmtDel = $conn->prepare("DELETE FROM resenyes WHERE id = ?");
        $stmtDel->bind_param("i", $id);
        $stmtDel->execute();
        $stmtDel->close();
    }
}

header("Location: index.php");
exit();
?>