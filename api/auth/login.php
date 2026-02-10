<?php

require_once "../functions.php";

assume_method("POST");

$data = get_input_data(["email", "password"]);

$accounts = db_select("SELECT * FROM users WHERE email = :email AND password = :password;", [
    ':email' => $data["email"],
    ':password' => hash_password($data["password"])
]);

if(count($accounts) != 1) {
    json_response(["status" => "unauthorized", "message" => "Invalid email or password"], 401);
}

unset($accounts[0]->password);

$_SESSION['user'] = $accounts[0];

json_response(["status" => "success", "data" => $accounts[0]]);