<?php

require_once "../functions.php";

assume_logged_user();

switch($_SERVER["REQUEST_METHOD"]) {
    case "GET":
        user_get($_GET["id"] ?? $_GET["email"] ?? null);
        break;
    default:
        json_response(["status" => "error", "message" => "Invalid request method"], 405);
        break;
}

function user_get($id = null) {
    // if id is null, get all users
    if($id === null) {
        json_response(["status" => "error", "message" => "User ID or email is required"], 400);
    }

    if(str_contains($id, "@")) {
        // get specific user by email
        $user = db_select("SELECT id, surname, name, email FROM users WHERE email = ?;", [$id]);
    } else {
        // get specific user by id
        $user = db_select("SELECT id, surname, name, email FROM users WHERE id = ?;", [$id]);
    }


    if (isset($user[0])) {
        json_response(["status" => "success", "data" => $user[0]]);
    } else {
        json_response(["status" => "error", "message" => "User not found"], 404);
    }
}