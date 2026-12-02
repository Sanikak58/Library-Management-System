<?php
require_once __DIR__ . '/../dbconn.php';
require_once __DIR__ . '/../auth.php';

function connection()
{
    global $conn;
    require_account_type($conn, ['librarian', 'admin']);
    return $conn;
}
