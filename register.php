<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$pageTitle = 'Registre';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($nom === '' || $email === '' || $password === '' || $confirm_password === '') {
        $error = "Tots els camps són obligatoris.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El format del correu electrònic no és vàlid.";
    } elseif ($password !== $confirm_password) {
        $error = "Les contrasenyes no coincideixen.";
    } else {
        $stmtCheck = $conn->prepare("SELECT id FROM usuaris WHERE email = ?");
        $stmtCheck->bind_param("s", $email);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            $error = "Aquest correu electrònic ja està registrat.";
            $stmtCheck->close();
        } else {
            $stmtCheck->close();
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $rol_defecte = 'estandar';

            $stmtInsert = $conn->prepare("INSERT INTO usuaris (nom, email, password, rol) VALUES (?, ?, ?, ?)");
            $stmtInsert->bind_param("ssss", $nom, $email, $hashed_password, $rol_defecte);

            if ($stmtInsert->execute()) {
                $success = "Registre completat amb èxit! Ja pots iniciar sessió.";
            } else {
                $error = "S'ha produït un error en registrar l'usuari.";
            }
            $stmtInsert->close();
        }
    }
}

include 'header.php';
?>
<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="itic-card p-4">
            <h3 class="text-center fw-bold mb-2">Crear un Compte</h3>
            <p class="text-center text-muted-itic small mb-4">Uneix-te a la comunitat d'ITIC Hub</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <br><a href="login.php" class="alert-link">Fes clic aquí per entrar</a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nom d'usuari</label>
                        <input type="text" name="nom" class="form-control" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correu electrònic (ITIC)</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contrasenya</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirma la contrasenya</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">Registrar-se</button>
                </form>
            <?php endif; ?>

            <div class="text-center mt-3">
                <a href="login.php" class="text-decoration-none text-info small">Ja tens un compte? Inicia sessió</a>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
