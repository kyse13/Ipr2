<?php
// Устанавливаем заголовки для CORS (если API будут использовать с другого домена)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
// Разрешаем методы, которые мы будем использовать
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, X-API-Key");

// Подключаем необходимые файлы
require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/BookModel.php';

// Получаем метод запроса (GET, POST, etc.)
$method = $_SERVER['REQUEST_METHOD'];

// Получаем часть URL для маршрутизации
// Если параметр 'url' передан через .htaccess, используем его
$request_uri = $_GET['url'] ?? '';
$request_uri = rtrim($request_uri, '/');
$url_parts = explode('/', $request_uri);

// --- АУТЕНТИФИКАЦИЯ ---
// Проверяем все запросы, которые начинаются с /api/
if (isset($url_parts[0]) && $url_parts[0] === 'api') {
    // Создаем объект для работы с БД и аутентификации
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($db);

    // Получаем API-ключ из заголовка 'X-API-Key'
    $api_key_from_header = $_SERVER['HTTP_X_API_KEY'] ?? '';

    // Аутентифицируем запрос
    if (!$auth->authenticate($api_key_from_header)) {
        // Если аутентификация не пройдена, скрипт завершится в методе authenticate с ошибкой 401
        // Дальнейший код не выполнится
        exit;
    }
    // Если аутентификация успешна, продолжаем выполнение
}

// --- МАРШРУТИЗАЦИЯ ---
// Проверяем, что первый сегмент URL - это 'api', а второй - 'books'
if (isset($url_parts[0]) && $url_parts[0] === 'api' && isset($url_parts[1]) && $url_parts[1] === 'books') {

    // Создаем подключение к БД и объект модели Book
    if (!isset($database)) {
        $database = new Database();
        $db = $database->getConnection();
    }
    $book = new BookModel($db);

    // Обрабатываем различные HTTP-методы

    // GET /api/books - Получить все книги
    // GET /api/books/1 - Получить книгу с ID=1
    if ($method == 'GET') {
        if (isset($url_parts[2])) {
            // Получить одну книгу
            $book->id = $url_parts[2];
            if ($book->readOne()) {
                // Книга найдена
                http_response_code(200);
                echo json_encode(array(
                    "id" => $book->id,
                    "title" => $book->title,
                    "author" => $book->author,
                    "year" => $book->year,
                    "genre" => $book->genre
                ));
            } else {
                // Книга не найдена
                http_response_code(404);
                echo json_encode(array("message" => "Книга не найдена."));
            }
        } else {
            // Получить все книги
            $stmt = $book->read();
            $num = $stmt->rowCount();

            if ($num > 0) {
                $books_arr = array();
                $books_arr["records"] = array();

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    array_push($books_arr["records"], $row);
                }
                http_response_code(200);
                echo json_encode($books_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Книги не найдены."));
            }
        }
    }

    // POST /api/books - Создать новую книгу
    elseif ($method == 'POST') {
        // Получаем тело запроса (JSON)
        $data = json_decode(file_get_contents("php://input"));

        // Проверяем, что все обязательные поля присутствуют
        if (
            !empty($data->title) &&
            !empty($data->author) &&
            !empty($data->year) &&
            !empty($data->genre)
        ) {
            // Заполняем свойства объекта Book из данных запроса
            $book->title = $data->title;
            $book->author = $data->author;
            $book->year = $data->year;
            $book->genre = $data->genre;

            // Создаем книгу
            if ($book->create()) {
                http_response_code(201); // 201 Created
                echo json_encode(array("message" => "Книга была создана."));
            } else {
                http_response_code(503); // 503 Service Unavailable
                echo json_encode(array("message" => "Невозможно создать книгу."));
            }
        } else {
            http_response_code(400); // 400 Bad Request
            echo json_encode(array("message" => "Невозможно создать книгу. Данные неполные."));
        }
    }

    // PUT /api/books/1 - Обновить книгу с ID=1
    elseif ($method == 'PUT') {
        if (isset($url_parts[2])) {
            $book->id = $url_parts[2];

            // Сначала проверяем, существует ли книга
            if ($book->readOne()) {
                // Получаем данные для обновления
                $data = json_decode(file_get_contents("php://input"));

                // Устанавливаем значения свойств (если поле не передано, оставляем старое значение)
                $book->title = $data->title ?? $book->title;
                $book->author = $data->author ?? $book->author;
                $book->year = $data->year ?? $book->year;
                $book->genre = $data->genre ?? $book->genre;

                // Обновляем книгу
                if ($book->update()) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Книга была обновлена."));
                } else {
                    http_response_code(503);
                    echo json_encode(array("message" => "Невозможно обновить книгу."));
                }
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Книга с таким ID не найдена."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID книги для обновления."));
        }
    }

    // DELETE /api/books/1 - Удалить книгу с ID=1
    elseif ($method == 'DELETE') {
        if (isset($url_parts[2])) {
            $book->id = $url_parts[2];

            // Проверяем, существует ли книга
            if ($book->readOne()) {
                // Удаляем книгу
                if ($book->delete()) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Книга была удалена."));
                } else {
                    http_response_code(503);
                    echo json_encode(array("message" => "Невозможно удалить книгу."));
                }
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Книга с таким ID не найдена."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID книги для удаления."));
        }
    }

    // Если метод не поддерживается
    else {
        http_response_code(405); // 405 Method Not Allowed
        echo json_encode(array("message" => "Метод не поддерживается."));
    }
}

// Если маршрут не найден
else {
    http_response_code(404);
    echo json_encode(array("message" => "Маршрут не найден."));
}
?>