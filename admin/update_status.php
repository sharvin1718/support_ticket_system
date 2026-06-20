<?php
session_start();
require "../config/db.php";

$id=$_POST['ticket_id'];
$status=$_POST['status'];
$note=$_POST['note'] ?? '';

$stmt=$conn->prepare(
"
UPDATE tickets
SET status=?,
close_note=?
WHERE id=?
"
);

$stmt->bind_param(
"ssi",
$status,
$note,
$id
);

echo
$stmt->execute()
?
"success"
:
"error";
?>