<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

try {
    $conn = getConnection();
    $user_id = (int)$_SESSION['user_id'];

    $conn->begin_transaction();

    $profileStmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $profileStmt->bind_param("i", $user_id);
    if (!$profileStmt->execute()) {
        throw new Exception('Failed to read profile.');
    }
    $profileResult = $profileStmt->get_result();
    $userRow = $profileResult->fetch_assoc();

    $tasksStmt = $conn->prepare("DELETE FROM tasks WHERE user_id = ?");
    $tasksStmt->bind_param("i", $user_id);
    if (!$tasksStmt->execute()) {
        throw new Exception('Failed to delete user tasks.');
    }

    $projectsStmt = $conn->prepare("DELETE FROM projects WHERE user_id = ?");
    $projectsStmt->bind_param("i", $user_id);
    if (!$projectsStmt->execute()) {
        throw new Exception('Failed to delete user projects.');
    }

    $userStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $userStmt->bind_param("i", $user_id);
    if (!$userStmt->execute()) {
        throw new Exception('Failed to delete user account.');
    }

    $conn->commit();

    if (
        $userRow &&
        !empty($userRow['profile_picture']) &&
        $userRow['profile_picture'] !== 'default-avatar.png'
    ) {
        $profilePicturePath = '../uploads/profile/' . $userRow['profile_picture'];
        if (file_exists($profilePicturePath)) {
            @unlink($profilePicturePath);
        }
    }

    session_destroy();

    sendJsonResponse(true, 'Account deleted successfully');
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    error_log("delete_account error: " . $e->getMessage());
    sendJsonResponse(false, 'Error deleting account.');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
