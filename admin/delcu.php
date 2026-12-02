<?php
include_once("connection.php");
$con = connection();

$recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $recordId === false || $recordId === null || $recordId < 1) {
    header('Location: current.php?delete=invalid');
    exit;
}

$stmt = $con->prepare("DELETE FROM LMS.record WHERE id = ? AND Date_of_Issue <> '0000-00-00' AND (Date_of_Return IS NULL OR Date_of_Return = '0000-00-00')");
$stmt->bind_param('i', $recordId);
$stmt->execute();
$deleted = $stmt->affected_rows > 0;
$stmt->close();

header('Location: current.php?delete=' . ($deleted ? 'one' : 'not-found'));
exit;
?>