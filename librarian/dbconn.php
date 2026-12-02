<?php
require_once __DIR__ . '/../dbconn.php';
require_once __DIR__ . '/../auth.php';

$accountType = require_account_type($conn, ['librarian', 'admin']);
