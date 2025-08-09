<?php
session_start();

if (!isset($_SESSION["data"])) {
    header("Location: ./login.php");
    exit();
}

include './view/components/header.php';
include 'database/connection.php';

// Almacenamos los datos de la sesión en una variable
$user = $_SESSION["data"];

$db = Database::getInstance();
$connection = $db->getConnection();

// Preparamos la consulta para obtener las citas del usuario, y la ordenamos por fecha y tiempo de la cita
$sql = $connection->prepare("SELECT id, DATE(date) as date, time, user_id, status, UNIX_TIMESTAMP(date) as a_date FROM user_appointments WHERE user_id = ? ORDER BY a_date ASC, time ASC;");
$sql->bind_param("i", $user["id"]);
$sql->execute();

$is_admin = $user["role"] === "ADMIN";

// Obtenemos el resultado de la sentencia ejecutada
$result = $sql->get_result();
$citas = [];

for ($i = 0; $i < $result->num_rows; $i++) {
    $row = $result->fetch_assoc();
    $citas[] = $row;
}

// Cerramos la sentencia sql y la conexión con la base de datos
$sql->close();
$db->closeConnection();
?>

<div class="container-fluid ">
    <div class="row">
        <div class="col-12 justify-content-center text-center" style="margin-top: 5rem;">
            <h1>Bienvenido, <?php echo $_SESSION["data"]["user"] ?></h1>

            <div class="col-12 justify-content-center text-center" style="margin-top: 2rem;">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#agendarCita">Agendar
                    cita
                </button>
            </div>

            <div class="container" style="margin-top: 2rem;">
            <h3>Proxima cita:</h3>
                <div class="row justify-content-center">
                    <div class='card' style='width: 18rem;'>
                        <div class='card-body'>
                            <h5 class='card-title'>Cita Pendiente</h5>
                            <h6 class='card-subtitle mb-2 text-body-secondary'>Fecha:</h6>
                            <?php
                            echo "<p class='card-text'>" . $citas[0]["date"] . "</p>
                    <h6 class='card-subtitle mb-2 text-body-secondary'>Hora:</h6>
                    <p class='card-text'>" . $citas[0]["time"] . "</p>
                    <button type='button' class='btn btn-danger' data-cancel-id='" . $citas[0]["id"] . "'>Cancelar cita</button>"
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container" style="margin-top: 5rem;">
            <h3>Citas agendadas:</h3>
                <?php
                if (sizeof($citas) > 0) {
                    echo "<ul class='row gap-2 justify-content-center' style='list-style-type: none; padding-inline-start: 0; margin-block-start: 0; margin-block-end: 0;'>";
                    foreach ($citas as $cita) {
                        if ($cita["status"] == "pendiente") {
                            echo "<li style='width: 18rem; list-style: none; padding: 0;'><div class='col'><div class='card' style='width: 18rem;'>
  <div class='card-body'>
    <h5 class='card-title'>Cita Pendiente</h5>
    <h6 class='card-subtitle mb-2 text-body-secondary'>Fecha:</h6>
    <p class='card-text'>" . $cita["date"] . "</p>
    <h6 class='card-subtitle mb-2 text-body-secondary'>Hora:</h6>
    <p class='card-text'>" . $cita["time"] . "</p>
    <button type='button' class='btn btn-danger' data-cancel-id='" . $cita["id"] . "'>Cancelar cita</button>
  </div>
</div></li>";
                        }
                    }
                    echo "</ul></div>";
                } else {
                    echo "<span>No hay citas agendadas</span>";
                }

                ?>
            </div>
        </div>

        <div class="col-12 justify-content-center align-items-center text-center" style="margin-top: 1rem; margin-bottom: 1rem;">
            <button class="btn btn-danger"><a href="/logout.php" style="text-decoration: none; color: white;">Cerrar
                    sesión</a></button>
        </div>
    </div>
</div>

<div class="modal fade" id="agendarCita" tabindex="-1" aria-labelledby="agendarCitaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="exampleModalLabel">Agendar cita</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="create-appointment" method="post">
                <div class="modal-body">
                    <div id="appointment-alert"></div>
                    <div class="mb-3">
                        <label for="appointment-date" class="col-form-label">Fecha:</label>
                        <input id="appointment-date" name="date" class="form-control" type="date">
                    </div>
                    <div class="mb-3">
                        <label for="appointment-time" class="col-form-label">Hora:</label>
                        <select id="appointment-time" name="time" class="form-control" required disabled>

                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Agendar</button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
    $(function() {
        // Guardamos las citas en una variables para poder usarlas en el lado del cliente
        const citas = <?php echo json_encode($citas) ?>;

        $('#appointment-date').on('change', function(event) {
            if (event.currentTarget == null) {
                return;
            }

            let formDate = new Date($(this).val())
            const date = new Date();
            const todayDate = getLocalDate();
            let selectedToday = false;
            const appointmentTime = $('#appointment-time');
            const actualTime = getLocalTime();

            const timeAppointments = citas
                .filter(obj => {
                    if (obj.date === todayDate) {
                        return obj.time >= actualTime;
                    }
                    return obj.date > todayDate;
                })
                .map(obj => parseInt(obj.time.split(":")[0], 10));

            if ($(this).val() < todayDate) {
                showAlert("Fecha antigua");
                appointmentTime.attr('disabled', true);
                return;
            } else {
                if ($(this).val() === todayDate) {
                    console.log(date.getHours());
                    if (date.getHours() >= 21) {
                        showAlert("Fuera de horario de atención, selecciona el dia siguiente");
                        appointmentTime.attr('disabled', true);
                        return;
                    }

                    selectedToday = true;
                }
                closeAlert();
            }

            const todayAppointments = citas
                .filter(obj => {
                    return obj.date === $(this).val();
                })
                .map(obj => parseInt(obj.time.split(":")[0], 10));
            console.log(todayAppointments)

            appointmentTime.attr('disabled', false)
            appointmentTime.html("<option value=''>-- Selecciona una hora --</option>");



            if (selectedToday) {
                for (let i = Math.min(Math.max(date.getHours()+1, 8), 21); i <= 21; i++) {
                    appointmentTime.append($('<option>', {
                        value: parseTime(i),
                        text : parseTime(i) + (todayAppointments.includes(i) ? " -- NO DISPONIBLE" : ""),
                        disabled: !!todayAppointments.includes(i)
                    }));
                }
            } else {
                for (let i = 8; i <= 21; i++) {

                    appointmentTime.append($('<option>', {
                        value: parseTime(i),
                        text : parseTime(i) + (todayAppointments.includes(i) ? " -- NO DISPONIBLE" : ""),
                        disabled: !!todayAppointments.includes(i)
                    }));
                }
            }
        })
    })

    function getLocalTime() {
        const actualTime = new Date();
        const horas = String(actualTime.getHours()).padStart(2, '0');
        const minutos = String(actualTime.getMinutes()).padStart(2, '0');

        return `${horas}:${minutos}`;
    }

    function parseTime(time) {
        if (time < 10) {
            return `0${time}:00`;
        } else {
            return `${time}:00`;
        }
    }

    function getLocalDate() {
        const actualTime = new Date();
        const year = actualTime.getFullYear();
        const month = String(actualTime.getMonth() + 1).padStart(2, '0'); // enero = 0
        const day = String(actualTime.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function showAlert(message) {
        $("#appointment-alert").html("<div class='alert alert-danger alert-dismissible'>" + message + "</div>");
    }

    function closeAlert() {
        $("#appointment-alert").html("");
    }

    // Aquí guardamos todos los elementos que contengan como atributo data-cancel-id
    let cancelAppointment = $("[data-cancel-id]")
    // Realizamos una petición de tipo POST para cancelar la cita
    cancelAppointment.on("click", function () {
        // Obtenemos el valor establecido en data-cancel-id que seria la id de la cita
        let idAppointment = $(this).data("cancel-id");
        $.ajax("backend/cancelappointment.php", {
            data: {
                cancel_id: idAppointment
            },
            type: "POST",
            success: function (data) {
                // Recargamos la pagina para se vean los cambios
                window.location.reload(true);
            }
        });
    });

    // Esperamos a que el usuario haga click en el boton de agendar cita para realizar una petición HTTP
    $("#create-appointment").submit(function (event) {
        event.preventDefault();
        // Obtenemos los datos del formularios y lo arreglamos para sea de tipo JSON
        const post_data = $(this).serializeArray().reduce(function (obj, item) {
            obj[item.name] = item.value;
            return obj;
        }, {});

        // Realizamos la petición para crear la cita
        $.ajax("backend/createappointment.php", {
            data: {
                ...post_data,
                user_id: "<?php echo $user["id"] ?>"
            },
            type: "POST",
            success: function (result) {
                const data = JSON.parse(result);
                // Verificamos si da como resultado error o no para avisarle al usuario
                if (data.status === "error") {
                    showAlert(data.message);
                } else {
                    window.location.reload(true);
                }
            }
        })
    })

    let today = new Date();
    let dd = today.getDate();
    let mm = today.getMonth() + 1;
    const yyyy = today.getFullYear();

    if (dd < 10) {
        dd = '0' + dd;
    }

    if (mm < 10) {
        mm = '0' + mm;
    }

    today = yyyy + '-' + mm + '-' + dd;
    document.getElementById("appointment-date").setAttribute("min", today);
</script>
