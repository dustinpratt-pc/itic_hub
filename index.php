<?php
session_start();
include 'header.php';
?>

<div class="p-5 mb-4 bg-white rounded-3 shadow-sm text-center">
    <div class="container-fluid py-5">
        <h1 class="display-5 fw-bold">Benvingut a ITIC Hub 🚀</h1>
        <p class="col-md-8 mx-auto fs-4">La xarxa social dels companys de l'ITIC per compartir jocs, pel·lícules i sèries.</p>
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="mt-4">
                <a href="login.php" class="btn btn-primary btn-lg me-2">Iniciar Sessió</a>
                <a href="register.php" class="btn btn-outline-secondary btn-lg">Registrar-se</a>
            </div>
        <?php else: ?>
            <div class="alert alert-success d-inline-block mt-3">
                Has iniciat sessió com a <strong><?php echo $_SESSION['rol']; ?></strong>. 
                <?php if ($_SESSION['rol'] === 'admin'): ?>
                    <br><small>Tens privilegis d'administració per gestionar el catàleg.</small>
                <?php else: ?>
                    <br><small>Explora les ressenyes dels teus companys i afegeix les teves!</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</div> <!-- Tancament del container del header -->
</body>
</html>