<?php

require_once "../functions.php";

assume_logged_user();

switch($_SERVER["REQUEST_METHOD"]) {
    case "GET":
        appointment_get($_GET["id"] ?? null);
        break;
    case "POST":
        $data = get_input_data(["description", "venue", "start_datetime", "end_datetime", "guests"]);
        appointment_create($data);
        break;
    case "PUT":
        $data = get_input_data(["id", "description", "venue", "start_datetime", "end_datetime", "guests"]);
        appointment_update($data);
        break;
    case "DELETE":
        assume_input_data($_GET, ["id"]);
        appointment_delete($_GET["id"]);
        break;
    default:
        json_response(["status" => "error", "message" => "Invalid request method"], 405);
        break;
}

function appointment_get($id = null) {
    // if id is null, get all appointments for logged user
    if($id === null) {
        $appointments = db_select("SELECT a.*, g.can_edit, g.accepted FROM appointments a JOIN guests g ON a.id = g.appointment_id WHERE g.user_id = ?;", [logged_user()->id]);
        foreach($appointments as &$appointment) {
            $guests = db_select("SELECT u.id, u.name, u.surname, u.email, g.can_edit, g.accepted FROM guests g JOIN users u ON g.user_id = u.id WHERE g.appointment_id = ? AND u.id != ?;", [$appointment->id, logged_user()->id]);
            $appointment->guests = $guests;
        }
        json_response(["status" => "success", "data" => $appointments]);
    }

    // get specific appointment by id for logged user
    $appointment = db_select("SELECT a.*, g.can_edit, g.accepted FROM appointments a JOIN guests g ON a.id = g.appointment_id WHERE a.id = ? AND g.user_id = ?;", [$id, logged_user()->id]);
    $guests = db_select("SELECT u.id, u.name, u.surname, u.email, g.can_edit, g.accepted FROM guests g JOIN users u ON g.user_id = u.id WHERE g.appointment_id = ? AND u.id != ?;", [$id, logged_user()->id]);

    if (isset($appointment[0])) {
        $appointment[0]->guests = $guests;
        json_response(["status" => "success", "data" => $appointment[0]]);
    } else {
        json_response(["status" => "error", "message" => "Appointment not found"], 404);
    }
}

function appointment_create($data) {
    // check if guests are available
    foreach($data["guests"] as $guest_id) {
        if(!_check_user_availability($guest_id, $data["start_datetime"], $data["end_datetime"])) {
            $guest = db_select("SELECT name, surname FROM users WHERE id = ?;", [$guest_id]);
            json_response(["status" => "error", "message" => "Guest {$guest[0]->name} {$guest[0]->surname} is not available during the specified time"], 400);
        }
    }

    db_query("INSERT INTO appointments (description, venue, start_datetime, end_datetime) VALUES (:description, :venue, :start_datetime, :end_datetime);", [
        ':description' => $data["description"],
        ':venue' => $data["venue"],
        ':start_datetime' => $data["start_datetime"],
        ':end_datetime' => $data["end_datetime"]
    ]);

    $appointment_id = db_last_insert_id();

    db_query("INSERT INTO guests (appointment_id, user_id, can_edit, accepted) VALUES (:appointment_id, :user_id, 1, 1);", [
        ':appointment_id' => $appointment_id,
        ':user_id' => logged_user()->id
    ]);
    
    foreach($data["guests"] as $guest_id) {
        db_query("INSERT INTO guests (appointment_id, user_id) VALUES (:appointment_id, :user_id);", [
            ':appointment_id' => $appointment_id, 
            ':user_id' => $guest_id
        ]);
    }

    json_response(["status" => "success", "message" => "Appointment created successfully"]);
}

function appointment_update($data) {
    if(!db_select("SELECT * FROM appointments a JOIN guests g ON a.id = g.appointment_id WHERE a.id = ? AND g.user_id = ? AND g.can_edit = 1;", [$data["id"], logged_user()->id])) {
        json_response(["status" => "error", "message" => "Appointment not found"], 404);
    }

    db_query("UPDATE appointments SET description = :description, venue = :venue, start_datetime = :start_datetime, end_datetime = :end_datetime WHERE id = :id;", [
        ':id' => $data["id"],
        ':description' => $data["description"],
        ':venue' => $data["venue"],
        ':start_datetime' => $data["start_datetime"],
        ':end_datetime' => $data["end_datetime"]
    ]);

    db_query("DELETE FROM guests WHERE appointment_id = :appointment_id AND user_id != :user_id;", [
        ':appointment_id' => $data["id"],
        ':user_id' => logged_user()->id
    ]);

    foreach($data["guests"] as $guest_id) {
        if(!_check_user_availability($guest_id, $data["start_datetime"], $data["end_datetime"])) {
            $guest = db_select("SELECT name, surname FROM users WHERE id = ?;", [$guest_id]);
            json_response(["status" => "error", "message" => "Guest {$guest[0]->name} {$guest[0]->surname} is not available during the specified time"], 400);
        }
    }

    foreach($data["guests"] as $guest_id) {
        db_query("INSERT INTO guests (appointment_id, user_id) VALUES (:appointment_id, :user_id);", [
            ':appointment_id' => $data["id"], 
            ':user_id' => $guest_id
        ]);
    }

    json_response(["status" => "success", "message" => "Appointment updated successfully"]);
}

function appointment_delete($id) {
    if(!db_select("SELECT * FROM appointments a JOIN guests g ON a.id = g.appointment_id WHERE a.id = ? AND g.user_id = ? AND g.can_edit = 1;", [$id, logged_user()->id])) {
        json_response(["status" => "error", "message" => "Appointment not found"], 404);
    }

    db_query("DELETE FROM appointments WHERE id = ?;", [$id]);
    db_query("DELETE FROM guests WHERE appointment_id = ?;", [$id]);
    json_response(["status" => "success", "message" => "Appointment deleted successfully"]);
}

function _check_user_availability($user_id, $start_datetime, $end_datetime) {
    $conflicts = db_select("SELECT a.* FROM appointments a JOIN guests g ON a.id = g.appointment_id WHERE g.user_id = :user_id AND ((a.start_datetime < :end_datetime AND a.end_datetime > :end_datetime) OR (a.start_datetime < :start_datetime AND a.end_datetime > :start_datetime) OR (a.start_datetime >= :start_datetime AND a.end_datetime <= :end_datetime));",
    [
        ':user_id' => $user_id, 
        ':end_datetime' => $end_datetime, 
        ':start_datetime' => $start_datetime
    ]);

    return count($conflicts) === 0;
}