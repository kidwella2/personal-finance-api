<?php
require_once __DIR__ . '/bearer_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError(405, 'Method not allowed. Use POST.');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['username']) || !isset($input['password'])) {
    sendJsonError(400, 'Username and password required');
}

$username = $input['username'];
$password = $input['password'];

$pdo = db();
$statement = $pdo->prepare('SELECT password_hash FROM users WHERE username = :username');
$statement->execute([':username' => $username]);
$passwordHash = $statement->fetchColumn();
if ($passwordHash === false || !password_verify($password, $passwordHash)) {
    sendJsonError(401, 'Invalid username or password');
}

$token = generateSecureToken();
$statement = $pdo->prepare(
    'INSERT INTO api_tokens (token_hash, username, expires_at) ' .
    'VALUES (:token_hash, :username, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
);
$statement->execute([':token_hash' => hash('sha256', $token), ':username' => $username]);

sendJsonSuccess([
    'message' => 'Login successful',
    'token' => $token,
    'user' => $username,
    'expires_in' => 3600,
]);