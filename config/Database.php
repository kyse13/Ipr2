<?php
class Database {
    // Параметры подключения к БД. ЗАМЕНИТЕ на свои, если они отличаются.
    private $host = "localhost";
    private $db_name = "api_db";
    private $username = "root"; // Стандартный пользователь XAMPP
    private $password = "";     // Стандартный пароль XAMPP (пустой)
    public $conn;

    // Метод для получения соединения с БД
    public function getConnection() {
        $this->conn = null;

        try {
            // Создаем новое PDO соединение
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8", $this->username, $this->password);
            // Устанавливаем режим ошибок PDO в Exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Устанавливаем режим выборки данных по умолчанию - Ассоциативный массив
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            // В случае ошибки подключения, выводим сообщение
            echo "Ошибка подключения: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
?>