<?php
class Auth {
    private $conn;
    private $table_name = "api_keys";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function authenticate($api_key) {
        if (empty($api_key)) {
            $this->returnUnauthorized("API Key is missing.");
            return false;
        }

        $query = "SELECT user_id, is_active FROM " . $this->table_name . " WHERE api_key = :api_key";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $api_key);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch();
            if ($row['is_active'] == 1) {
                return true;
            } else {
                $this->returnUnauthorized("API Key is deactivated.");
                return false;
            }
        } else {
            $this->returnUnauthorized("Invalid API Key.");
            return false;
        }
    }

    private function returnUnauthorized($message) {
        header("HTTP/1.1 401 Unauthorized");
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(array("message" => $message));
        exit;
    }
}
?>