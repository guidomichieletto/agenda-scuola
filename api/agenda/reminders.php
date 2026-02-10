<?php

require_once "../functions.php";

assume_logged_user();

switch($_SERVER["REQUEST_METHOD"]) {
    case "GET":
        reminder_get($_GET["id"] ?? null);
        break;
    case "POST":
        $data = get_input_data(["description", "datetime"]);
        reminder_create($data);
        break;
    case "PUT":
        $data = get_input_data(["id", "description", "datetime"]);
        reminder_update($data);
        break;
    case "DELETE":
        assume_input_data($_GET, ["id"]);
        reminder_delete($_GET["id"]);
        break;
    default:
        json_response(["status" => "error", "message" => "Invalid request method"], 405);
        break;
}

function reminder_get($id = null) {
    // if id is null, get all reminders for logged user
    if($id === null) {
        $reminders = db_select("SELECT * FROM reminders WHERE user_id = ?;", [logged_user()->id]);
        json_response(["status" => "success", "data" => $reminders]);
    }

    // get specific reminder by id for logged user
    $reminder = db_select("SELECT * FROM reminders WHERE id = ? AND user_id = ?;", [$id, logged_user()->id]);
    if (isset($reminder[0])) {
        json_response(["status" => "success", "data" => $reminder[0]]);
    } else {
        json_response(["status" => "error", "message" => "Reminder not found"], 404);
    }
}

function reminder_create($data) {
    db_query("INSERT INTO reminders (user_id, description, datetime, recurrency) VALUES (:user_id, :description, :datetime, :recurrency);", [
        ':user_id' => logged_user()->id,
        ':description' => $data["description"],
        ':datetime' => $data["datetime"],
        ':recurrency' => _parse_recurrency($data["recurrency"] ?? null)
    ]);

    json_response(["status" => "success", "message" => "Reminder created successfully"]);
}

function reminder_update($data) {
    if(!db_select("SELECT * FROM reminders WHERE id = ? AND user_id = ?;", [$data["id"], logged_user()->id])) {
        json_response(["status" => "error", "message" => "Reminder not found"], 404);
    }
    
    db_query("UPDATE reminders SET description = :description, datetime = :datetime, recurrency = :recurrency WHERE id = :id;", [
        ':id' => $data["id"],
        ':description' => $data["description"],
        ':datetime' => $data["datetime"],
        ':recurrency' => _parse_recurrency($data["recurrency"] ?? null)
    ]);
    json_response(["status" => "success", "message" => "Reminder updated successfully"]);
}

function reminder_delete($id) {
    if(!db_select("SELECT * FROM reminders WHERE id = ? AND user_id = ?;", [$id, logged_user()->id])) {
        json_response(["status" => "error", "message" => "Reminder not found"], 404);
    }

    db_query("DELETE FROM reminders WHERE id = ?;", [$id]);
    json_response(["status" => "success", "message" => "Reminder deleted successfully"]);
}

function _parse_recurrency($recurrency) {
    if($recurrency == 0 || $recurrency == '') return null;
    return $recurrency;
}