<?php

// Creamos la clase Database para poder instanciar comodamente la conexión entre rutas
class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $host = "localhost";
        $user = "root";
        $password = "";
        $db = "peluqueria";

        $this->connection = new mysqli($host, $user, $password, $db);

        if ($this->connection->connect_error) {
            die("Conexión fallida: " . $this->connection->connect_error);
        }
        $this->createTables();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    private function createTables(){
        $this->connection->query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, user VARCHAR(32) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role VARCHAR(32) DEFAULT 'USER');");
        $this->connection->query("CREATE TABLE IF NOT EXISTS user_appointments (id INT AUTO_INCREMENT PRIMARY KEY, date DATE NOT NULL, time TIME NOT NULL, user_id INT NOT NULL, status ENUM('pendiente', 'completada', 'cancelada') DEFAULT 'pendiente', FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);");
    }

    // Retorna el objeto de conexión para realizar las operaciones
    public function getConnection() {
        return $this->connection;
    }

    // Metodo para cerrar la conexión si se desea
    public function closeConnection() {
        if ($this->connection) {
            $this->connection->close();
        }
        self::$instance = null;
    }
}
