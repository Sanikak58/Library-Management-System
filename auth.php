<?php
function require_account_type(mysqli $conn, array $allowedTypes, string $portalBase = '../'): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $rollno = trim((string) ($_SESSION['RollNo'] ?? ''));
    if ($rollno === '') {
        header('Location: ' . $portalBase . 'index.php');
        exit;
    }

    $stmt = $conn->prepare('SELECT Type FROM LMS.user WHERE RollNo = ? LIMIT 1');
    $stmt->bind_param('s', $rollno);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $accountType = strtolower(trim((string) ($account['Type'] ?? '')));
    $allowedTypes = array_map('strtolower', $allowedTypes);

    if (!in_array($accountType, $allowedTypes, true)) {
        $destinations = [
            'admin' => 'admin/index.php',
            'librarian' => 'librarian/index.php',
            'staff' => 'staff/index.php',
            'student' => 'student/index.php',
        ];
        header('Location: ' . $portalBase . ($destinations[$accountType] ?? 'index.php'));
        exit;
    }

    return $accountType;
}

function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function valid_csrf_token($token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}
