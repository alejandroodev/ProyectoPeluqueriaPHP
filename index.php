<?php
session_start();
include 'view/components/header.php';
?>

<div>
    <span>
        <?php if (isset($_SESSION["data"])) {
            echo json_encode($_SESSION["data"]);
        } else {
            echo "No hay datos";
        } ?>
    </span>
</div>

<?php
include 'view/components/footer.php';
