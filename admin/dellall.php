<?php
include_once("connection.php");
$con = connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete'])) {
    header('Location: current.php?delete=invalid');
    exit;
}

$con->query("DELETE FROM LMS.record WHERE Date_of_Issue <> '0000-00-00' AND (Date_of_Return IS NULL OR Date_of_Return = '0000-00-00')");
header('Location: current.php?delete=' . ($con->affected_rows > 0 ? 'all' : 'none'));
exit;
?>