<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    sendJsonResponse(false, 'Invalid request method');
}

try {
    $conn = getConnection();
    $user_id = (int)$_SESSION['user_id'];

    $userStmt = $conn->prepare("
        SELECT first_name, last_name, email, phone, bio, profile_picture, created_at
        FROM users
        WHERE id = ?
    ");
    $userStmt->bind_param("i", $user_id);
    $userStmt->execute();
    $user = $userStmt->get_result()->fetch_assoc();

    $tasksStmt = $conn->prepare("
        SELECT id, title, description, due_date, priority, status, project_id, created_at, updated_at
        FROM tasks
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $tasksStmt->bind_param("i", $user_id);
    $tasksStmt->execute();
    $tasksResult = $tasksStmt->get_result();
    $tasks = [];
    while ($row = $tasksResult->fetch_assoc()) {
        $tasks[] = $row;
    }

    $projectsStmt = $conn->prepare("
        SELECT id, project_name, description, color, created_at, updated_at
        FROM projects
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $projectsStmt->bind_param("i", $user_id);
    $projectsStmt->execute();
    $projectsResult = $projectsStmt->get_result();
    $projects = [];
    while ($row = $projectsResult->fetch_assoc()) {
        $projects[] = $row;
    }

    sendJsonResponse(true, 'Data exported successfully', [
        'export_date' => date('Y-m-d H:i:s'),
        'user' => $user,
        'tasks' => $tasks,
        'projects' => $projects
    ]);
} catch (Exception $e) {
    error_log("export_data error: " . $e->getMessage());
    sendJsonResponse(false, 'Error exporting data.');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
