<?php
/**
 * Fetch Tasks API Endpoint
 * Returns tasks with optional filtering and pagination
 */

session_start();
require_once 'db.php';

header('Content-Type: application/json');

try {
    // Get database connection
    $conn = getConnection();
    
    // Get query parameters
    $status = isset($_GET['status']) && $_GET['status'] !== '' ? normalizeStatus($_GET['status']) : null;
    $priority = isset($_GET['priority']) && $_GET['priority'] !== '' ? normalizePriority($_GET['priority']) : null;
    $project_id = isset($_GET['project_id']) && $_GET['project_id'] !== '' ? (int)$_GET['project_id'] : null;
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 1000; // load all tasks by default
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Build base query
    $query = "
        SELECT t.*, p.project_name, p.color as project_color
        FROM tasks t
        LEFT JOIN projects p ON t.project_id = p.id
        WHERE 1=1
    ";
    
    $params = [];
    $types = '';
    
    if ($user_id !== null) {
        $query .= " AND t.user_id = ?";
        $params[] = $user_id;
        $types .= 'i';
    }

    // Add filters
    if ($status) {
        $query .= " AND t.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if ($priority) {
        $query .= " AND t.priority = ?";
        $params[] = $priority;
        $types .= 's';
    }
    
    if ($project_id) {
        $query .= " AND t.project_id = ?";
        $params[] = $project_id;
        $types .= 'i';
    }
    
    // Add ordering and pagination
    $query .= " ORDER BY t.id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    // Prepare and execute statement
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Fetch tasks
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'due_date' => $row['due_date'],
            'priority' => $row['priority'],
            'status' => $row['status'],
            'completed' => $row['status'] === 'Completed',
            'project_id' => $row['project_id'] ? (int)$row['project_id'] : null,
            'project_name' => $row['project_name'],
            'project_color' => $row['project_color'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }
    
    // Get total count for pagination
    $countQuery = "
        SELECT COUNT(*) as total
        FROM tasks t
        WHERE 1=1
    ";
    
    $countParams = [];
    $countTypes = '';

    if ($user_id !== null) {
        $countQuery .= " AND t.user_id = ?";
        $countParams[] = $user_id;
        $countTypes .= 'i';
    }
    
    if ($status) {
        $countQuery .= " AND t.status = ?";
        $countParams[] = $status;
        $countTypes .= 's';
    }
    
    if ($priority) {
        $countQuery .= " AND t.priority = ?";
        $countParams[] = $priority;
        $countTypes .= 's';
    }
    
    if ($project_id) {
        $countQuery .= " AND t.project_id = ?";
        $countParams[] = $project_id;
        $countTypes .= 'i';
    }
    
    $countStmt = $conn->prepare($countQuery);
    
    if (!empty($countParams)) {
        $countStmt->bind_param($countTypes, ...$countParams);
    }
    
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalTasks = $countResult->fetch_assoc()['total'];
    
    // Send success response
    sendJsonResponse(true, 'Tasks retrieved successfully', [
        'tasks' => $tasks,
        'total' => (int)$totalTasks,
        'limit' => $limit,
        'offset' => $offset,
        'has_more' => ($offset + $limit) < $totalTasks
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching tasks: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to fetch tasks');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
