<?php
require_once __DIR__ . '/dbconn.php';
require_once __DIR__ . '/auth.php';

$accountType = require_account_type($conn, ['admin', 'librarian', 'staff'], '');
$destinations = [
    'admin' => 'admin/return_requests.php',
    'librarian' => 'librarian/return_requests.php',
    'staff' => 'staff/return_requests.php',
];
$destination = $destinations[$accountType];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
if ($recordId === false || $recordId === null || $recordId < 1) {
    header('Location: ' . $destination . '?status=invalid');
    exit;
}

$conn->begin_transaction();

try {
    $requestStmt = $conn->prepare("SELECT record.RollNo, record.BookId FROM LMS.record AS record INNER JOIN LMS.return AS return_request ON return_request.RollNo = record.RollNo AND return_request.BookId = record.BookId WHERE record.id = ? AND record.Date_of_Issue <> '0000-00-00' AND (record.Date_of_Return IS NULL OR record.Date_of_Return = '0000-00-00') FOR UPDATE");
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

    $updateStmt = $conn->prepare("UPDATE LMS.record SET Date_of_Return = CURDATE(), Dues = GREATEST(DATEDIFF(CURDATE(), Due_Date), 0) WHERE id = ? AND (Date_of_Return IS NULL OR Date_of_Return = '0000-00-00')");
    $updateStmt->bind_param('i', $recordId);
    $updateStmt->execute();
    $updated = $updateStmt->affected_rows === 1;
    $updateStmt->close();
    if (!$updated) {
        throw new RuntimeException('The loan could not be marked as returned.');
    }

    $stockStmt = $conn->prepare('UPDATE LMS.book SET Availability = Availability + 1 WHERE BookId = ?');
    $stockStmt->bind_param('i', $bookId);
    $stockStmt->execute();
    $stockUpdated = $stockStmt->affected_rows === 1;
    $stockStmt->close();
    if (!$stockUpdated) {
        throw new RuntimeException('Book availability could not be restored.');
    }

    $deleteStmt = $conn->prepare('DELETE FROM LMS.return WHERE RollNo = ? AND BookId = ?');
    $deleteStmt->bind_param('si', $rollno, $bookId);
    $deleteStmt->execute();
    $deleted = $deleteStmt->affected_rows === 1;
    $deleteStmt->close();
    if (!$deleted) {
        throw new RuntimeException('The return request could not be cleared.');
    }

    $renewStmt = $conn->prepare('DELETE FROM LMS.renew WHERE RollNo = ? AND BookId = ?');
    $renewStmt->bind_param('si', $rollno, $bookId);
    $renewStmt->execute();
    $renewStmt->close();

    $message = 'Your return of Book ID ' . $bookId . ' has been accepted.';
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

header('Location: ' . $destination . '?status=returned');
exit;
