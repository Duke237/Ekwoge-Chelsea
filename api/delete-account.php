<?php
session_start();
require_once '../php/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn = getConnection();
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete user tasks
            $stmt = $conn->prepare("DELETE FROM tasks WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            
            // Delete user projects
            $stmt = $conn->prepare("DELETE FROM projects WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            
            // Delete user profile picture if exists
            $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if ($user && $user['profile_picture'] && $user['profile_picture'] !== 'default-avatar.png') {
                $profilePicturePath = '../uploads/profile/' . $user['profile_picture'];
                if (file_exists($profilePicturePath)) {
                    unlink($profilePicturePath);
                }
            }
            
            // Delete user account
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Destroy session
            session_destroy();
            
            echo json_encode([
                'success' => true,
                'message' => 'Account deleted successfully'
            ]);
            
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            throw $e;
        }
        
        $conn->close();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
