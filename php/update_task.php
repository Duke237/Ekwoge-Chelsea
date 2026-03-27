<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

header('Content-Type: application/json');

// Only allow POST/PUT requests
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
    sendJsonResponse(false, 'Method not allowed');
}

try {
    $data = getRequestData();
    
    // Validate required fields
    if (!isset($data['task_id']) || empty($data['task_id'])) {
        sendJsonResponse(false, 'Task ID is required');
    }
    
    $taskId = (int)$data['task_id'];
    $user_id = (int)$_SESSION['user_id'];
    $action = isset($data['action']) ? $data['action'] : 'update';
    
    // Get database connection
    $conn = getConnection();
    
    // Check if task exists and belongs to user
    $checkQuery = "SELECT id FROM tasks WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('ii', $taskId, $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        sendJsonResponse(false, 'Task not found');
    }
    
    // Handle different actions
    switch ($action) {
        case 'toggle_complete':
            // Toggle task completion status
            $toggleQuery = "
                UPDATE tasks 
                SET status = CASE 
                    WHEN LOWER(status) = 'completed' THEN 'Pending'
                    ELSE 'Completed'
                END
                WHERE id = ? AND user_id = ?
            ";
            
            $stmt = $conn->prepare($toggleQuery);
            $stmt->bind_param('ii', $taskId, $user_id);
            
            if ($stmt->execute()) {
                // Get updated task
                $fetchQuery = "
                    SELECT 
                        t.*,
                        p.project_name
                    FROM tasks t
                    LEFT JOIN projects p ON t.project_id = p.id
                    WHERE t.id = ? AND t.user_id = ?
                ";
                
                $fetchStmt = $conn->prepare($fetchQuery);
                $fetchStmt->bind_param('ii', $taskId, $user_id);
                $fetchStmt->execute();
                $result = $fetchStmt->get_result();
                $taskData = $result->fetch_assoc();
                
                $task = [
                    'id' => (int)$taskData['id'],
                    'title' => $taskData['title'],
                    'description' => $taskData['description'],
                    'due_date' => $taskData['due_date'],
                    'priority' => $taskData['priority'],
                    'status' => $taskData['status'],
                    'project_id' => $taskData['project_id'] ? (int)$taskData['project_id'] : null,
                    'project_name' => $taskData['project_name'],
                    'created_at' => $taskData['created_at']
                ];
                
                sendJsonResponse(true, 'Task status updated successfully', ['task' => $task]);
            } else {
                throw new Exception('Failed to update task status');
            }
            break;
            
        case 'update':
            // Update task fields
            $updateFields = [];
            $params = [];
            $types = '';
            
            // Check which fields to update
            $updatableFields = ['title', 'description', 'due_date', 'priority', 'status', 'project_id'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $value = $data[$field];

                    if ($field === 'priority') {
                        $value = normalizePriority($value);
                    }

                    if ($field === 'status') {
                        $value = normalizeStatus($value);
                    }

                    if ($field === 'due_date' && ($value === '' || $value === null)) {
                        $updateFields[] = "due_date = NULL";
                        continue;
                    }

                    if ($field === 'project_id') {
                        if ($value === '' || $value === null) {
                            $updateFields[] = "project_id = NULL";
                            continue;
                        }
                        $value = (int)$value;
                    }

                    $updateFields[] = "$field = ?";
                    $params[] = $value;
                    
                    // Determine parameter type
                    if (in_array($field, ['project_id'])) {
                        $types .= 'i';
                    } else {
                        $types .= 's';
                    }
                }
            }
            
            if (empty($updateFields)) {
                sendJsonResponse(false, 'No fields to update');
            }
            
            // Validate project_id if provided
            if (isset($data['project_id']) && !empty($data['project_id'])) {
                $projectCheck = $conn->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
                $projectId = (int)$data['project_id'];
                $projectCheck->bind_param('ii', $projectId, $user_id);
                $projectCheck->execute();
                $projectResult = $projectCheck->get_result();
                
                if ($projectResult->num_rows === 0) {
                    sendJsonResponse(false, 'Invalid project ID');
                }
            }
            
            // Build update query
            $updateQuery = "UPDATE tasks SET " . implode(', ', $updateFields) . " WHERE id = ? AND user_id = ?";
            $params[] = $taskId;
            $params[] = $user_id;
            $types .= 'ii';
            
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                // Get updated task
                $fetchQuery = "
                    SELECT 
                        t.*,
                        p.project_name
                    FROM tasks t
                    LEFT JOIN projects p ON t.project_id = p.id
                    WHERE t.id = ? AND t.user_id = ?
                ";
                
                $fetchStmt = $conn->prepare($fetchQuery);
                $fetchStmt->bind_param('ii', $taskId, $user_id);
                $fetchStmt->execute();
                $result = $fetchStmt->get_result();
                $taskData = $result->fetch_assoc();
                
                $task = [
                    'id' => (int)$taskData['id'],
                    'title' => $taskData['title'],
                    'description' => $taskData['description'],
                    'due_date' => $taskData['due_date'],
                    'priority' => $taskData['priority'],
                    'status' => $taskData['status'],
                    'project_id' => $taskData['project_id'] ? (int)$taskData['project_id'] : null,
                    'project_name' => $taskData['project_name'],
                    'created_at' => $taskData['created_at']
                ];
                
                sendJsonResponse(true, 'Task updated successfully', ['task' => $task]);
            } else {
                throw new Exception('Failed to update task');
            }
            break;
            
        case 'delete':
            // Delete task
            $deleteQuery = "DELETE FROM tasks WHERE id = ? AND user_id = ?";
            $stmt = $conn->prepare($deleteQuery);
            $stmt->bind_param('ii', $taskId, $user_id);
            
            if ($stmt->execute()) {
                sendJsonResponse(true, 'Task deleted successfully');
            } else {
                throw new Exception('Failed to delete task');
            }
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
    
} catch (Exception $e) {
    error_log("Error updating task: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to update task: ' . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
