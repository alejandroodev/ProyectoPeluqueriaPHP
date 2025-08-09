<?php
session_start();
include '../database/connection.php';

if(!isset($_POST["cancel_id"])) {
    exit();
}

$db = Database::getInstance();
$connection = $db->getConnection();

$sql = $connection->prepare("DELETE FROM user_appointments WHERE id = ?");
$sql->bind_param("i", $_POST["cancel_id"]);
try {
    $sql->execute();
    echo json_encode(["status" => "ok"]);
} catch (mysqli_sql_exception $ex) {
    echo json_encode(["status" => "error"]);
}