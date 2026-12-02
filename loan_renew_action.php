<?php
require_once __DIR__ . '/dbconn.php';
require_once __DIR__ . '/auth.php';

$accountType = require_account_type($conn, ['admin', 'librarian', 'staff'], '');
$destinations = [
    'admin' => 'admin/renew_requests.php',
    'librarian' => 'librarian/renew_requests.php',
    'staff' => 'staff/renew_requests.php',
];
$destination = $destinations[$accountType];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$action = $_POST['action'] ?? '';
$recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
if (!in_array($action, ['accept', 'reject'], true) || $recordId === false || $recordId === null || $recordId < 1) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$conn->begin_transaction();

try {
    $requestStmt = $conn->prepare("SELECT record.RollNo, record.BookId, record.Renewals_left FROM LMS.record AS record INNER JOIN LMS.renew AS renewal ON renewal.RollNo = record.RollNo AND renewal.BookId = record.BookId WHERE record.id = ? AND record.Date_of_Issue <> '0000-00-00' AND (record.Date_of_Return IS NULL OR record.Date_of_Return = '0000-00-00') FOR UPDATE");
    $requestStmt->bind_param('i', $recordId);
    $requestStmt->execute();
    $request = $requestStmt->get_result()->fetch_assoc();
    $requestStmt->close();

    if ($request === null) {
        $conn->rollback();
        header('Location: ' . $destination . '?status=not-found');
        exit;
    }

    $rollno = $request['RollNo'];
    $bookId = (int) $request['BookId'];

    if ($action === 'accept' && (int) $request['Renewals_left'] < 1) {
        $conn->rollback();
        header('Location: ' . $destination . '?status=renewals-used');
        exit;
    }

    if ($action === 'accept') {
        $updateStmt = $conn->prepare('UPDATE LMS.record SET Due_Date = DATE_ADD(Due_Date, INTERVAL 3 DAY), Renewals_left = 0 WHERE id = ? AND Renewals_left > 0');
        $updateStmt->bind_param('i', $recordId);
        $updateStmt->execute();
        $updated = $updateStmt->affected_rows === 1;
        $updateStmt->close();
        if (!$updated) {
            throw new RuntimeException('The loan could not be renewed.');
        }
        $message = 'Your renewal for Book ID ' . $bookId . ' has been accepted.';
        $status = 'accepted';
    } else {
        $message = 'Your renewal request for Book ID ' . $bookId . ' has been rejected.';
        $status = 'rejected';
    }

    $deleteStmt = $conn->prepare('DELETE FROM LMS.renew WHERE RollNo = ? AND BookId = ?');
    $deleteStmt->bind_param('si', $rollno, $bookId);
    $deleteStmt->execute();
    $deleted = $deleteStmt->affected_rows === 1;
    $deleteStmt->close();
    if (!$deleted) {
        throw new RuntimeException('The renewal request could not be cleared.');
    }

    $sender = 'Library';
    $messageStmt = $conn->prepare('INSERT INTO LMS.message (Sender, RollNo, Msg, Date, Time) VALUES (?, ?, ?, CURDATE(), CURTIME())');
    $messageStmt->bind_param('sss', $sender, $rollno, $message);
    $messageStmt->execute();
    $messageStmt->close();
    $conn->commit();
} catch (Throwable $exception) {
    $conn->rollback();
    throw $exception;
}

header('Location: ' . $destination . '?status=' . $status);
exit;
