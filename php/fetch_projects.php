<?php
/**
 * Fetch Projects API Endpoint
 * Returns projects with task counts and statistics
 */

session_start();
require_once 'db.php';

header('Content-Type: application/json');

try {
    // Get database connection
    $conn = getConnection();
    
    // Get query parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $include_stats = isset($_GET['include_stats']) ? (bool)$_GET['include_stats'] : true;
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    
    // Build query
    if ($include_stats) {
        $query = "
            SELECT 
                p.*,
                COUNT(t.id) as task_count,
                COALESCE(SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END), 0) as completed_tasks,
                COALESCE(SUM(CASE WHEN t.status = 'Pending' THEN 1 ELSE 0 END), 0) as pending_tasks,
                COALESCE(SUM(CASE WHEN t.status = 'In Progress' THEN 1 ELSE 0 END), 0) as in_progress_tasks,
                COALESCE(SUM(CASE WHEN t.priority = 'High' THEN 1 ELSE 0 END), 0) as high_priority_tasks,
                MAX(t.due_date) as next_due_date
            FROM projects p
            LEFT JOIN tasks t ON p.id = t.project_id AND t.user_id = p.user_id
            WHERE 1=1
    ";

        if ($user_id !== null) {
            $query .= " AND p.user_id = ?";
        }

        $query .= "
            GROUP BY p.id
            ORDER BY p.id DESC
            LIMIT ? OFFSET ?
        ";
    } else {
        $query = "
            SELECT *
            FROM projects
            WHERE 1=1
        ";

        if ($user_id !== null) {
            $query .= " AND user_id = ?";
        }

        $query .= "
            ORDER BY id DESC
            LIMIT ? OFFSET ?
        ";
    }
    
    // Prepare and execute statement
    $stmt = $conn->prepare($query);
    if ($user_id !== null) {
        $stmt->bind_param('iii', $user_id, $limit, $offset);
    } else {
        $stmt->bind_param('ii', $limit, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Fetch projects
    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = [
            'id' => (int)$row['id'],
            'project_name' => $row['project_name'],
            'name' => $row['project_name'],
            'description' => $row['description'],
            'color' => $row['color'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'task_count' => $include_stats ? (int)$row['task_count'] : null,
            'completed_tasks' => $include_stats ? (int)$row['completed_tasks'] : null,
            'pending_tasks' => $include_stats ? (int)$row['pending_tasks'] : null,
            'in_progress_tasks' => $include_stats ? (int)$row['in_progress_tasks'] : null,
            'high_priority_tasks' => $include_stats ? (int)$row['high_priority_tasks'] : null,
            'next_due_date' => $include_stats ? $row['next_due_date'] : null,
            'completion_percentage' => $include_stats && $row['task_count'] > 0 
                ? round(($row['completed_tasks'] / $row['task_count']) * 100, 1) 
                : 0
        ];
    }
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM projects";
    if ($user_id !== null) {
        $countQuery .= " WHERE user_id = ?";
    }

    $countStmt = $conn->prepare($countQuery);
    if ($user_id !== null) {
        $countStmt->bind_param('i', $user_id);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalProjects = $countResult->fetch_assoc()['total'];
    
    // Send success response
    sendJsonResponse(true, 'Projects retrieved successfully', [
        'projects' => $projects,
        'total' => (int)$totalProjects,
        'limit' => $limit,
        'offset' => $offset,
        'has_more' => ($offset + $limit) < $totalProjects
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching projects: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to fetch projects');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
