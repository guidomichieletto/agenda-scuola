<?php

require_once "../functions.php";

assume_logged_user();

assume_method("GET");

assume_input_data($_GET, ['start_date', 'end_date']);

$events = db_select('
    SELECT * FROM (
	SELECT CONCAT("a", a.id) as id, a.description, a.start_datetime as start_datetime, a.end_datetime as end_datetime, null as recurrency, "appointment" as type
	FROM appointments a
	JOIN guests g ON a.id = g.appointment_id
	WHERE g.user_id = :user_id
	UNION
	SELECT CONCAT("r", r.id) as id, r.description, r.datetime as start_datetime, null as end_datetime, r.recurrency, "reminder" as type
	FROM reminders r
	WHERE r.user_id = :user_id
) z WHERE (start_datetime BETWEEN :start_date AND :end_date) OR (recurrency IS NOT NULL AND start_datetime <= :start_date) ORDER BY start_datetime;
',
    [':user_id' => logged_user()->id, ':start_date' => $_GET['start_date'], ':end_date' => $_GET['end_date']]
);

// Expand recurring events
foreach($events as $event) {
	if($event->recurrency == null) continue;

	$date = strtotime("+" . $event->recurrency . " day", strtotime($event->start_datetime));
	$end_date = strtotime($_GET['end_date']);

	while($date <= $end_date) {
		$events[] = (object)[
			"id" => $event->id,
			"description" => $event->description,
			"start_datetime" => date("Y-m-d H:i:s", $date),
			"end_datetime" => null,
			"recurrency" => null,
			"type" => $event->type
		];

		$date = strtotime("+" . $event->recurrency . " day", $date);
	}
}

json_response(["status" => "success", "data" => $events]);