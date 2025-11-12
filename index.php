<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, X-API-Key");

require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/BookModel.php';

$method = $_SERVER['REQUEST_METHOD'];

$request_uri = $_GET['url'] ?? '';
$request_uri = rtrim($request_uri, '/');
$url_parts = explode('/', $request_uri);

if (isset($url_parts[0]) && $url_parts[0] === 'api') {
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($db);

    $api_key_from_header = $_SERVER['HTTP_X_API_KEY'] ?? '';

    if (!$auth->authenticate($api_key_from_header)) {
        exit;
    }
}

if (isset($url_parts[0]) && $url_parts[0] === 'api' && isset($url_parts[1]) && $url_parts[1] === 'books') {

    if (!isset($database)) {
        $database = new Database();
        $db = $database->getConnection();
    }
    $book = new BookModel($db);

    if ($method == 'GET') {
        if (isset($url_parts[2])) {
            $book->id = $url_parts[2];
            if ($book->readOne()) {
                http_response_code(200);
                echo json_encode(array(
                    "id" => $book->id,
                    "title" => $book->title,
                    "author" => $book->author,
                    "year" => $book->year,
                    "genre" => $book->genre
                ));
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Книга не найдена."));
            }
        } else {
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

    elseif ($method == 'POST') {
        $data = json_decode(file_get_contents("php://input"));

        if (
            !empty($data->title) &&
            !empty($data->author) &&
            !empty($data->year) &&
            !empty($data->genre)
        ) {
            $book->title = $data->title;
            $book->author = $data->author;
            $book->year = $data->year;
            $book->genre = $data->genre;

            if ($book->create()) {
                http_response_code(201);
                echo json_encode(array("message" => "Книга была создана."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно создать книгу."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Невозможно создать книгу. Данные неполные."));
        }
    }

    elseif ($method == 'PUT') {
        if (isset($url_parts[2])) {
            $book->id = $url_parts[2];

            if ($book->readOne()) {
                $data = json_decode(file_get_contents("php://input"));

                $book->title = $data->title ?? $book->title;
                $book->author = $data->author ?? $book->author;
                $book->year = $data->year ?? $book->year;
                $book->genre = $data->genre ?? $book->genre;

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

    elseif ($method == 'DELETE') {
        if (isset($url_parts[2])) {
            $book->id = $url_parts[2];

            if ($book->readOne()) {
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

    else {
        http_response_code(405);
        echo json_encode(array("message" => "Метод не поддерживается."));
    }
}

else {
    http_response_code(404);
    echo json_encode(array("message" => "Маршрут не найден."));
}
?>