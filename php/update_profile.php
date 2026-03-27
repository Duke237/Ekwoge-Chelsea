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

    // Avatar upload mode
    if (isset($_FILES['profile_picture'])) {
        $file = $_FILES['profile_picture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            sendJsonResponse(false, 'No file uploaded or upload error.');
        }

        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $maxSize = 5 * 1024 * 1024;
        $mimeType = mime_content_type($file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes, true)) {
            sendJsonResponse(false, 'Invalid file type. Only JPG, JPEG, PNG, and WebP files are allowed.');
        }

        if ((int)$file['size'] > $maxSize) {
            sendJsonResponse(false, 'File size too large. Maximum size is 5MB.');
        }

        $uploadDir = '../uploads/profile/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
        $uploadPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            sendJsonResponse(false, 'Failed to upload file.');
        }

        $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        $stmt->bind_param("si", $filename, $user_id);

        if (!$stmt->execute()) {
            sendJsonResponse(false, 'Failed to update profile picture in database.');
        }

        $_SESSION['profile_picture'] = $filename;

        sendJsonResponse(true, 'Profile picture updated successfully', [
            'profile_picture' => $filename
        ]);
    }

    // Profile info update mode
    $data = getRequestData();

    $firstName = trim((string)($data['first_name'] ?? $data['firstName'] ?? ''));
    $lastName = trim((string)($data['last_name'] ?? $data['lastName'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $bio = trim((string)($data['bio'] ?? ''));

    if ($firstName === '' || $lastName === '' || $email === '') {
        sendJsonResponse(false, 'First name, last name, and email are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJsonResponse(false, 'Invalid email format.');
    }

    $emailCheck = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $emailCheck->bind_param("si", $email, $user_id);
    $emailCheck->execute();
    $emailExists = $emailCheck->get_result()->num_rows > 0;

    if ($emailExists) {
        sendJsonResponse(false, 'Email is already in use by another account.');
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET first_name = ?, last_name = ?, email = ?, phone = ?, bio = ?
        WHERE id = ?
    ");
    $stmt->bind_param("sssssi", $firstName, $lastName, $email, $phone, $bio, $user_id);

    if (!$stmt->execute()) {
        sendJsonResponse(false, 'Failed to update profile.');
    }

    $_SESSION['first_name'] = $firstName;
    $_SESSION['last_name'] = $lastName;
    $_SESSION['email'] = $email;

    sendJsonResponse(true, 'Profile updated successfully', [
        'user' => [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'bio' => $bio
        ]
    ]);
} catch (Exception $e) {
    error_log("update_profile error: " . $e->getMessage());
    sendJsonResponse(false, 'Error updating profile.');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
