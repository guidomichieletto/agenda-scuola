<?php

require_once "../functions.php";

assume_method("POST");

$data = get_input_data(["surname", "name", "email", "phone", "password"]);


// Check if email is already registered
$accounts = db_select("SELECT * FROM users WHERE email = :email", [
    ':email' => $data["email"]
]);

if(count($accounts) > 0) {
    json_response(["status" => "error", "message" => "Email already registered"], 400);
}

// Insert new user
db_query("INSERT INTO users (surname, name, email, phone, password) VALUES (:surname, :name, :email, :phone, :password);", [
    ':surname' => $data["surname"],
    ':name' => $data["name"],
    ':email' => $data["email"],
    ':phone' => $data["phone"],
    ':password' => hash_password($data["password"])
]);

json_response(["status" => "success", "message" => "User registered successfully"]);