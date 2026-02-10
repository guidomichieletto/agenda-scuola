<?php

require_once "../functions.php";

assume_logged_user();

assume_method("GET");

json_response([
    "status" => "success",
    "user" => logged_user()
]);