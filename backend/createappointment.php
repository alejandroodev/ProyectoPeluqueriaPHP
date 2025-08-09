<?php
session_start();
include '../database/connection.php';

$checks = ["user_id", "date", "time"];

foreach ($checks as $check) {
    if (empty($_POST[$check])) {
        exit();
    }
}

$db = Database::getInstance();
$connection = $db->getConnection();

$select = $connection->prepare("SELECT * FROM user_appointments WHERE date = ? AND time = ? LIMIT 1");
$select->bind_param("ss", $_POST["date"], $_POST["time"]);
$select->execute();
$result = $select->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Ya existe una solicitud registrada para su fecha"]);
} else {
    $sql = $connection->prepare("INSERT INTO user_appointments (user_id, date, time) VALUES(?,?,?)");
    $sql->bind_param("iss", $_POST["user_id"], $_POST["date"], $_POST["time"]);
    try {
        $sql->execute();
        echo json_encode(["status" => "ok"]);
    } catch (mysqli_sql_exception $ex) {
        echo json_encode(["status" => "error", "message" => "Ocurrio un error al registrar la solicitud"]);
    }
    $sql->close();
}
$result->close();
$connection->close();