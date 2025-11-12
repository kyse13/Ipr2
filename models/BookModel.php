<?php
class BookModel {
    private $conn;
    private $table_name = "books";

    // Свойства объекта, соответствующие полям таблицы
    public $id;
    public $title;
    public $author;
    public $year;
    public $genre;

    // Конструктор принимает объект базы данных
    public function __construct($db) {
        $this->conn = $db;
    }

    // Метод для чтения всех книг
    function read() {
        // SQL запрос
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";

        // Подготавливаем запрос
        $stmt = $this->conn->prepare($query);

        // Выполняем запрос
        $stmt->execute();

        return $stmt;
    }

    // Метод для чтения одной книги по ID
    function readOne() {
        // Запрос для чтения одной записи
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";

        // Подготавливаем запрос
        $stmt = $this->conn->prepare($query);

        // Привязываем id книги, которую нужно получить
        $stmt->bindParam(1, $this->id);

        // Выполняем запрос
        $stmt->execute();

        // Получаем строку
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Устанавливаем значения свойств объекта
        if ($row) {
            $this->title = $row['title'];
            $this->author = $row['author'];
            $this->year = $row['year'];
            $this->genre = $row['genre'];
            return true; // Книга найдена
        }
        return false; // Книга не найдена
    }

    // Метод для создания новой книги
    function create() {
        // Запрос для вставки записи
        $query = "INSERT INTO " . $this->table_name . " SET title=:title, author=:author, year=:year, genre=:genre";

        // Подготавливаем запрос
        $stmt = $this->conn->prepare($query);

        // Очистка данных (санитизация)
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->year = htmlspecialchars(strip_tags($this->year));
        $this->genre = htmlspecialchars(strip_tags($this->genre));

        // Привязка значений
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":year", $this->year);
        $stmt->bindParam(":genre", $this->genre);

        // Выполняем запрос
        if ($stmt->execute()) {
            return true; // Книга создана
        }
        return false; // Ошибка при создании
    }

    // Метод для обновления книги
    function update() {
        // Запрос для обновления
        $query = "UPDATE " . $this->table_name . " SET title=:title, author=:author, year=:year, genre=:genre WHERE id = :id";

        // Подготавливаем запрос
        $stmt = $this->conn->prepare($query);

        // Очистка данных
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->year = htmlspecialchars(strip_tags($this->year));
        $this->genre = htmlspecialchars(strip_tags($this->genre));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Привязка значений
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":year", $this->year);
        $stmt->bindParam(":genre", $this->genre);
        $stmt->bindParam(":id", $this->id);

        // Выполняем запрос
        if ($stmt->execute()) {
            return true; // Книга обновлена
        }
        return false; // Ошибка при обновлении
    }

    // Метод для удаления книги
    function delete() {
        // Запрос для удаления
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";

        // Подготавливаем запрос
        $stmt = $this->conn->prepare($query);

        // Очистка данных
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Привязываем id записи для удаления
        $stmt->bindParam(1, $this->id);

        // Выполняем запрос
        if ($stmt->execute()) {
            return true; // Книга удалена
        }
        return false; // Ошибка при удалении
    }
}
?>