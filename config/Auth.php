<?php
class Auth {
    private $conn;
    private $table_name = "api_keys";

    // Конструктор принимает объект базы данных
    public function __construct($db) {
        $this->conn = $db;
    }

    // Основная функция проверки аутентификации
    public function authenticate($api_key) {
        // Проверяем, передан ли ключ в заголовке
        if (empty($api_key)) {
            $this->returnUnauthorized("API Key is missing.");
            return false;
        }

        // Подготавливаем запрос к БД
        $query = "SELECT user_id, is_active FROM " . $this->table_name . " WHERE api_key = :api_key";
        $stmt = $this->conn->prepare($query);

        // Привязываем значение параметра
        $stmt->bindParam(":api_key", $api_key);

        // Выполняем запрос
        $stmt->execute();

        // Если найдена одна запись
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch();
            // Проверяем, активен ли ключ
            if ($row['is_active'] == 1) {
                return true; // Аутентификация успешна
            } else {
                $this->returnUnauthorized("API Key is deactivated.");
                return false;
            }
        } else {
            $this->returnUnauthorized("Invalid API Key.");
            return false;
        }
    }

    // Функция для возврата ошибки 401
    private function returnUnauthorized($message) {
        header("HTTP/1.1 401 Unauthorized");
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(array("message" => $message));
        exit; // Важно завершить выполнение скрипта
    }
}
?>