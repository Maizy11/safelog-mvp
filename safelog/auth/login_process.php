<?php

error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

require_once '../config/database.php';
require_once '../includes/language.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: ../login.php");
    exit();
}

$email = trim($_POST['email']);
$password = trim($_POST['password']);

$sql = "SELECT * FROM user WHERE email = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// User not found
if (!$user) {
    header("Location: ../login.php?error=" . urlencode(tr('invalid_login')));
    exit();
}

// Hash the entered password
$hashedPassword = hash('sha256', $password);

// Wrong password
if ($hashedPassword != $user['password_encrypted']) {
    header("Location: ../login.php?error=" . urlencode(tr('invalid_login')));
    exit();
}

// Account status
if ($user['account_status'] != 'Active') {
    header("Location: ../login.php?error=" . urlencode(tr('account_status_error', ['{status}' => tr_label($user['account_status'])])));
    exit();
}

// Create session
$_SESSION['user_id']   = $user['user_id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role_id']   = $user['role_id'];

// Go to dashboard
header("Location: ../dashboard/index.php");
exit();
