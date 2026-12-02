<?php
require_once __DIR__ . '/dbconn.php';
require_once __DIR__ . '/auth.php';

$accountType = require_account_type($conn, ['admin', 'librarian', 'staff'], '');
$destinations = [
    'admin' => 'admin/issue_requests.php',
    'librarian' => 'librarian/issue_requests.php',
    'staff' => 'staff/issue_requests.php',
];
$destination = $destinations[$accountType];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$action = $_POST['action'] ?? '';
$requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
if (!in_array($action, ['accept', 'reject'], true) || $requestId === false || $requestId === null || $requestId < 1) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$conn->begin_transaction();

try {
    $requestStmt = $conn->prepare("SELECT RollNo, BookId FROM LMS.record WHERE id = ? AND (Date_of_Issue IS NULL OR Date_of_Issue = '0000-00-00') FOR UPDATE");
    $requestStmt->bind_param('i', $requestId);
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

    if ($action === 'accept') {
        $bookStmt = $conn->prepare('SELECT Availability FROM LMS.book WHERE BookId = ? FOR UPDATE');
        $bookStmt->bind_param('i', $bookId);
        $bookStmt->execute();
        $book = $bookStmt->get_result()->fetch_assoc();
        $bookStmt->close();

        if ($book === null || (int) $book['Availability'] < 1) {
            $conn->rollback();
            header('Location: ' . $destination . '?status=unavailable');
            exit;
        }

        $updateStmt = $conn->prepare("UPDATE LMS.record SET Date_of_Issue = CURDATE(), Due_Date = DATE_ADD(CURDATE(), INTERVAL 1 DAY), Date_of_Return = '0000-00-00', Dues = 0, Renewals_left = 1 WHERE id = ? AND (Date_of_Issue IS NULL OR Date_of_Issue = '0000-00-00')");
        $updateStmt->bind_param('i', $requestId);
        $updateStmt->execute();
        $updated = $updateStmt->affected_rows === 1;
        $updateStmt->close();

        if (!$updated) {
            throw new RuntimeException('The issue request could not be updated.');
        }

        $stockStmt = $conn->prepare('UPDATE LMS.book SET Availability = Availability - 1 WHERE BookId = ? AND Availability > 0');
        $stockStmt->bind_param('i', $bookId);
        $stockStmt->execute();
        $stockUpdated = $stockStmt->affected_rows === 1;
        $stockStmt->close();

        if (!$stockUpdated) {
            throw new RuntimeException('Book availability changed while accepting the request.');
        }

        $message = 'Your request for Book ID ' . $bookId . ' has been accepted.';
        $status = 'accepted';
    } else {
        $deleteStmt = $conn->prepare("DELETE FROM LMS.record WHERE id = ? AND (Date_of_Issue IS NULL OR Date_of_Issue = '0000-00-00')");
        $deleteStmt->bind_param('i', $requestId);
        $deleteStmt->execute();
        $deleted = $deleteStmt->affected_rows === 1;
        $deleteStmt->close();

        if (!$deleted) {
            throw new RuntimeException('The issue request could not be rejected.');
        }

        $message = 'Your request for Book ID ' . $bookId . ' has been rejected.';
        $status = 'rejected';
    }

    $messageStmt = $conn->prepare('INSERT INTO LMS.message (Sender, RollNo, Msg, Date, Time) VALUES (?, ?, ?, CURDATE(), CURTIME())');
    $sender = 'Library';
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
