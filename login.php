<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$pageTitle = 'Iniciar Sessió';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = "Tots els camps són obligatoris.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El format del correu electrònic no és vàlid.";
    } else {
        $stmt = $conn->prepare("SELECT id, nom, email, password, rol FROM usuaris WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_nom'] = $row['nom'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['rol'] = $row['rol'];

                $stmt->close();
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

include 'header.php';
?>
<div class="row justify-content-center my-4">
    <div class="col-md-5 col-lg-4">
        <div class="itic-card p-4">
            <h3 class="text-center fw-bold mb-2">Iniciar Sessió</h3>
            <p class="text-center text-muted-itic small mb-4">Entra per veure el feed de publicacions i el catàleg</p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Correu electrònic</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contrasenya</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">Entrar al Feed</button>
            </form>
            <div class="text-center mt-3">
                <a href="register.php" class="text-decoration-none text-info small">No tens compte? Registra't aquí</a>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
