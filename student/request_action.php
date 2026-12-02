<?php
require('dbconn.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: current.php?request=invalid');
    exit;
}

$action = $_POST['action'] ?? '';
$recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
if (!in_array($action, ['return', 'renew'], true) || $recordId === false || $recordId === null || $recordId < 1) {
    header('Location: current.php?request=invalid');
    exit;
}

$rollno = $_SESSION['RollNo'];
$conn->begin_transaction();

try {
    $recordStmt = $conn->prepare("SELECT BookId, Renewals_left FROM LMS.record WHERE id = ? AND RollNo = ? AND Date_of_Issue <> '0000-00-00' AND (Date_of_Return IS NULL OR Date_of_Return = '0000-00-00') FOR UPDATE");
    $recordStmt->bind_param('is', $recordId, $rollno);
    $recordStmt->execute();
    $record = $recordStmt->get_result()->fetch_assoc();
    $recordStmt->close();

    if ($record === null) {
        $conn->rollback();
        header('Location: current.php?request=invalid');
        exit;
    }

    $bookId = (int) $record['BookId'];
    if ($action === 'return') {
        $existingStmt = $conn->prepare('SELECT id FROM LMS.return WHERE RollNo = ? AND BookId = ? LIMIT 1 FOR UPDATE');
        $existingStmt->bind_param('si', $rollno, $bookId);
        $existingStmt->execute();
        $alreadyRequested = $existingStmt->get_result()->num_rows > 0;
        $existingStmt->close();

        if ($alreadyRequested) {
            $conn->rollback();
            header('Location: current.php?request=duplicate');
            exit;
        }

        $insertStmt = $conn->prepare('INSERT INTO LMS.return (RollNo, BookId) VALUES (?, ?)');
        $insertStmt->bind_param('si', $rollno, $bookId);
        $insertStmt->execute();
        $insertStmt->close();
        $status = 'return-sent';
    } else {
        if ((int) $record['Renewals_left'] < 1) {
            $conn->rollback();
            header('Location: current.php?request=renewals-used');
            exit;
        }

        $insertStmt = $conn->prepare('INSERT INTO LMS.renew (RollNo, BookId) VALUES (?, ?)');
        $insertStmt->bind_param('si', $rollno, $bookId);
        $insertStmt->execute();
        $insertStmt->close();
        $status = 'renew-sent';
    }

    $conn->commit();
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    if ((int) $exception->getCode() === 1062) {
        header('Location: current.php?request=duplicate');
        exit;
    }
    throw $exception;
} catch (Throwable $exception) {
    $conn->rollback();
    throw $exception;
}

header('Location: current.php?request=' . $status);
exit;
