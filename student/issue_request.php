<?php
require('dbconn.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book.php');
    exit;
}

$bookId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($bookId === false || $bookId === null || $bookId < 1 || !valid_csrf_token($_POST['csrf_token'] ?? null)) {
    header('Location: book.php?request=invalid');
    exit;
}

$rollno = $_SESSION['RollNo'];
$conn->begin_transaction();

try {
    $accountStmt = $conn->prepare('SELECT RollNo FROM LMS.user WHERE RollNo = ? FOR UPDATE');
    $accountStmt->bind_param('s', $rollno);
    $accountStmt->execute();
    $accountExists = $accountStmt->get_result()->num_rows === 1;
    $accountStmt->close();

    $bookStmt = $conn->prepare('SELECT Availability FROM LMS.book WHERE BookId = ? FOR UPDATE');
    $bookStmt->bind_param('i', $bookId);
    $bookStmt->execute();
    $book = $bookStmt->get_result()->fetch_assoc();
    $bookStmt->close();

    if (!$accountExists || $book === null) {
        $conn->rollback();
        header('Location: book.php?request=invalid');
        exit;
    }

    if ((int) $book['Availability'] < 1) {
        $conn->rollback();
        header('Location: book.php?request=unavailable');
        exit;
    }

    $openRequestStmt = $conn->prepare("SELECT id FROM LMS.record WHERE RollNo = ? AND BookId = ? AND (Date_of_Return IS NULL OR Date_of_Return = '0000-00-00') LIMIT 1");
    $openRequestStmt->bind_param('si', $rollno, $bookId);
    $openRequestStmt->execute();
    $hasOpenRequest = $openRequestStmt->get_result()->num_rows > 0;
    $openRequestStmt->close();

    if ($hasOpenRequest) {
        $conn->rollback();
        header('Location: book.php?request=duplicate');
        exit;
    }

    $requestStmt = $conn->prepare("INSERT INTO LMS.record (RollNo, BookId, Date_of_Issue, Due_Date, Date_of_Return, Dues, Renewals_left, Time) VALUES (?, ?, '0000-00-00', '0000-00-00', '0000-00-00', 0, 0, CURTIME())");
    $requestStmt->bind_param('si', $rollno, $bookId);
    $requestStmt->execute();
    $requestStmt->close();
    $conn->commit();
} catch (Throwable $exception) {
    $conn->rollback();
    throw $exception;
}

header('Location: book.php?request=sent');
exit;
