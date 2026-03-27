<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method.');
}

try {
    $conn = getConnection();
    $user_id = (int)$_SESSION['user_id'];
    $data = getRequestData();

    $current_password = $data['current_password'] ?? $data['currentPassword'] ?? '';
    $new_password = $data['new_password'] ?? $data['newPassword'] ?? '';
    $confirm_password = $data['confirm_password'] ?? $data['confirmPassword'] ?? $new_password;

    $errors = [];
    if (trim($current_password) === '') $errors[] = 'Current password is required';
    if (trim($new_password) === '') $errors[] = 'New password is required';
    if (trim($confirm_password) === '') $errors[] = 'Confirm password is required';
    if ($new_password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (strlen($new_password) < 6) $errors[] = 'Password must be at least 6 characters';

    if (!empty($errors)) {
        sendJsonResponse(false, implode(', ', $errors));
    }

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        sendJsonResponse(false, 'User not found');
    }

    $user = $result->fetch_assoc();
    if (!password_verify($current_password, $user['password'])) {
        sendJsonResponse(false, 'Current password is incorrect');
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $updateStmt->bind_param("si", $hashed_password, $user_id);

    if (!$updateStmt->execute()) {
        sendJsonResponse(false, 'Failed to update password');
    }

    sendJsonResponse(true, 'Password updated successfully');
} catch (Exception $e) {
    error_log("update_password error: " . $e->getMessage());
    sendJsonResponse(false, 'Error updating password.');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
