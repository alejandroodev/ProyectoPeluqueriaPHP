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

    if (strlen($user) > 32) {
        $_SESSION["message"] = "Longitud maxima de usuario es de 32 caracteres";
        $_SESSION["user"] = $user;
        $_SESSION["error"] = "user";
    } else if (strlen($pass) < 8) {
        $_SESSION["message"] = "La contraseña no debe ser menor a 8 caracteres";
        $_SESSION["user"] = $user;
        $_SESSION["error"] = "password";
    } else {
        $db = Database::getInstance();
        $connection = $db->getConnection();

        // Preparamos la sentencia SQL para insertar el usuario y contraseña
        $sql = $connection->prepare("INSERT INTO users(user, password) VALUES(?, ?);");

        // Usamos el metodo bind_param para reemplazar las variables (en este caso ?) de la sentencia
        // En el primero paramentro ingresamos 'ss' por que el primero parametro que es 'user' es de tipo varchar
        // y asi mismo con el segundo parametro 'password' que es de tipo varchar por lo tanto es string
        $sql->bind_param("ss", $user, $pass);
        try {
            $sql->execute();

            // Comprobamos que la consulta SQL cambio o no una fila
            if ($sql->affected_rows == 0) {
                $_SESSION["message"] = "El usuario ya existe";
            } else {
                header("Location: ./login.php");
            }
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {
                $_SESSION["message"] = "El usuario ya existe";
            } else {
                $_SESSION["message"] = "Error en la base de datos";
            }
        }

        // Cerramos la sentencia sql y la conexión con la base de datos
        $sql->close();
        $db->closeConnection();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12 d-flex justify-content-center align-items-center bg-light" style="height: 100vh;">
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <h4>Peluqueria - Crear cuenta</h4>

                <div class="form-floating mb-3">
                    <input type="text" class="form-control <?php echo $_SESSION["error"] === "user" ? "is-invalid" : "" ?>" id="floatingUser" name="user" placeholder="Usuario"
                           required value="<?php if (isset($_SESSION["user"])) echo $_SESSION["user"]?>">
                    <label for="floatingUser">Usuario</label>
                </div>

                <div class="form-floating">
                    <input type="password" class="form-control <?php echo $_SESSION["error"] === "password" ? "is-invalid" : "" ?>" id="floatingPassword" name="password"
                           placeholder="Contraseña" required>
                    <label for="floatingPassword">Contraseña</label>
                </div>

                <?php
                if (isset($_SESSION["message"])) {
                    echo '<p style="color:red;">' . $_SESSION["message"] . '</p>';
                    unset($_SESSION["message"]);
                }
                ?>
                <button type="submit" class="btn btn-primary">Crear</button>
            </form>
        </div>
    </div>
</div>

<?php include './view/components/footer.php' ?>
