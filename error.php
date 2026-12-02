<?php
session_start();
$pageTitle = 'Error';
$missatge = isset($_GET['msg']) && trim($_GET['msg']) !== ''
    ? htmlspecialchars($_GET['msg'])
    : "S'ha produït un error inesperat a l'aplicació.";

include 'header.php';
?>
<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">
        <div class="itic-card p-5 text-center">
            <h1 class="text-danger mb-3">⚠️ Error</h1>
            <p class="lead text-light mb-4"><?php echo $missatge; ?></p>
            <div class="d-flex justify-content-center gap-2">
                <a href="index.php" class="btn btn-primary rounded-pill px-4">Tornar a l'Inici</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="media/index.php" class="btn btn-outline-light rounded-pill px-4">Anar al Catàleg</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
