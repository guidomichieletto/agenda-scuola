<?php

try {
    require_once __DIR__ . '/secret.php';
} catch (Exception $e) {
    json_response(["status" => "error", "message" => "Error loading configuration: " . $e->getMessage()], 500);
}

session_start();

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function logged_user() {
    if(isset($_SESSION['timeout']) && ($_SESSION['timeout'] > time())) {
        session_unset();
        session_destroy();
        return null;
    }

    return $_SESSION['user'] ?? null;
}

function assume_logged_user() {
    $user = logged_user();
    if($user === null) {
        json_response(["status" => "unauthorized", "message" => "User not logged in"], 401);
    }
    return $user;
}

function assume_method($method) {
    if($_SERVER["REQUEST_METHOD"] != $method) {
        json_response(["status" => "error", "message" => "Invalid request method"], 405);
    }
}

function assume_input_data($data, $fields = []) {
    foreach ($fields as $field) {
        if (!isset($data[$field])) {
            json_response(["status" => "error", "message" => "Missing field: $field"], 400);
        }
    }
}

function get_input_data($fields = []) {
    $data = json_decode(file_get_contents('php://input'), true);

    assume_input_data($data, $fields);

    return $data;
}

function hash_password($password) {
    return hash("SHA512", $password . $GLOBALS['password_salt']);
}


/*
 *  Database functions
 */

function db_instance() {
    try {
        static $pdo = null;
        if ($pdo === null) {
            $pdo = new PDO("mysql:host=" . $GLOBALS['db_host'] . ";dbname=" . $GLOBALS['db_name'], $GLOBALS['db_user'], $GLOBALS['db_password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return $pdo;
    } catch (PDOException $e) {
        json_response(["status" => "error", "message" => "Connection failed: " . $e->getMessage()], 500);
    }
}

function db_select($query, $params = []) {
    $stmt = db_instance()->prepare($query);
    $result = $stmt->execute($params);

    if(!$result) {
        json_response(["status" => "error", "message" => "Database query failed"], 500);
    }

    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function db_query($query, $params = []) {
    $stmt = db_instance()->prepare($query);
    $result = $stmt->execute($params);

    if(!$result) {
        json_response(["status" => "error", "message" => "Database query failed"], 500);
    }
}

function db_last_insert_id() {
    return db_instance()->lastInsertId();
}