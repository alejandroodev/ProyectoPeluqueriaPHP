<?php
session_start();
include './view/components/header.php';
include 'database/connection.php';

if (isset($_SESSION["data"])) {
    header("Location: ./index.php");
    exit();
}

$user = isset($_POST["user"]) ? $_POST["user"] : null;
$pass = isset($_POST["password"]) ? $_POST["password"] : null;

if ($user != null && $pass != null) {
    $db = Database::getInstance();
    $connection = $db->getConnection();

    // Preparamos la sentencia SQL para obtener el usuario y contraseña
    $sql = $connection->prepare("SELECT * FROM users WHERE user = ? AND password = ? LIMIT 1;");

    // Usamos el metodo bind_param para reemplazar las variables (en este caso ?) de la sentencia
    // En el primero paramentro ingresamos 'ss' por que el primero parametro que es 'user' es de tipo varchar
    // y asi mismo con el segundo parametro 'password' que es de tipo varchar por lo tanto es string
    $sql->bind_param("ss", $user, $pass);
    $sql->execute();

    // Obtenemos el resultado de la sentencia ejecutada
    $result = $sql->get_result();

    // Comprobamos que la consulta SQL devolvio al menos una fila
    if ($result->num_rows === 0) {
        $_SESSION["user"] = $user;
        $_SESSION["message"] = "Credenciales incorrectas";

    } else {
        $user_result = $result->fetch_assoc();
        unset($user_result["password"]);
        $_SESSION["data"] = $user_result;
        header("Location: ./dashboard.php");
    }

    // Cerramos la sentencia sql y la conexión con la base de datos
    $sql->close();
    $db->closeConnection();
}

$has_message = isset($_SESSION["message"]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12 d-flex justify-content-center align-items-center bg-light" style="height: 100vh;">
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <h4>Peluqueria - Iniciar sesión</h4>

                <div class="form-floating mb-3">
                    <input type="text" class="form-control <?php echo $has_message ? "is-invalid" : "" ?>" id="floatingUser" name="user" placeholder="Usuario"
                           required value="<?php if (isset($_SESSION["user"])) echo $_SESSION["user"]?>">
                    <label for="floatingUser">Usuario</label>
                </div>

                <div class="form-floating">
                    <input type="password" class="form-control <?php echo $has_message ? "is-invalid" : "" ?>" id="floatingPassword" name="password"
                           placeholder="Contraseña" required>
                    <label for="floatingPassword">Contraseña</label>
                </div>

                <?php
                if ($has_message) {
                    echo '<p style="color:red;">' . $_SESSION["message"] . '</p>';
                    unset($_SESSION["message"]);
                }
                ?>
                <button type="submit" class="btn btn-primary">Enviar</button>
            </form>
        </div>
    </div>
</div>

<?php include './view/components/footer.php' ?>
