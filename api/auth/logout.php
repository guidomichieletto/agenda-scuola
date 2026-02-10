<?php

require_once "../functions.php";

assume_logged_user();

assume_method("POST");

unset($_SESSION['user']);
json_response(["status" => "success", "message" => "Logged out successfully"]);