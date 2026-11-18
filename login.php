<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Tots els camps són obligatoris.";
    } else {
        // Sentencia preparada para evitar inyecciones SQL
        $stmt = $conn->prepare("SELECT id, nom, email, password, rol FROM usuaris WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            // Verificar la contraseña cifrada
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_nom'] = $row['nom'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['rol'] = $row['rol'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Contrasenya incorrecta.";
            }
        } else {
            $error = "L'usuari no existeix.";
        }
        $stmt->close();
    }
}
?>
<?php include 'header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow p-4">
            <h3 class="text-center mb-3">Iniciar Sessió</h3>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Correu electrònic</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contrasenya</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Entrar</button>
            </form>
        </div>
    </div>
</div>
<?php include 'footer.php'; // o tancament del container ?>