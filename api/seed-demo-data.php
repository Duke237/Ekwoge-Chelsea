<?php
session_start();
require_once 'php/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

try {
    $conn = getConnection();
    $user_id = $_SESSION['user_id'];
    
    // Check if user already has tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as task_count FROM tasks WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $task_count = $result->fetch_assoc()['task_count'];
    
    if ($task_count == 0) {
        // Seed demo tasks
        $demo_tasks = [
            ['Finalize onboarding checklist', 'Complete all onboarding tasks and documentation', '2024-03-25', 'high', 'pending', 1],
            ['Update sprint planning board', 'Review and update the sprint board with new tasks', '2024-03-26', 'medium', 'in_progress', 1],
            ['Submit design review notes', 'Compile and submit design review feedback', '2024-03-27', 'medium', 'pending', 2],
            ['Book annual health checkup', 'Schedule annual health examination', '2024-03-30', 'low', 'pending', 3],
            ['Review Q1 performance metrics', 'Analyze and review quarterly performance data', '2024-03-28', 'high', 'pending', 1]
        ];
        
        foreach ($demo_tasks as $task) {
            $stmt = $conn->prepare("INSERT INTO tasks (title, description, due_date, priority, status, project_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $task[0], $task[1], $task[2], $task[3], $task[4], $task[5]);
            $stmt->execute();
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Demo data seeded successfully',
            'tasks_seeded' => count($demo_tasks)
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'User already has tasks',
            'existing_tasks' => $task_count
        ]);
    }
    
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error seeding demo data: ' . $e->getMessage()
    ]);
}
?>
