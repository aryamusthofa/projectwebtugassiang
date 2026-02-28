<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

function sendResponse($status, $message, $data = []) {
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit();
}

if ($method === 'GET') {
    $sql = "SELECT * FROM todo_list WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $tasks]);
    exit();

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    if ($action === 'add') {
        $task = trim($input['task'] ?? '');
        if (empty($task)) {
            sendResponse('error', 'Task cannot be empty');
        }
        $stmt = $conn->prepare("INSERT INTO todo_list (user_id, task) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $task);
        if ($stmt->execute()) {
            sendResponse('success', 'Task added', ['id' => $conn->insert_id, 'task' => $task, 'is_completed' => 0]);
        } else {
            sendResponse('error', 'Failed to add task');
        }

    } elseif ($action === 'toggle') {
        $id = $input['id'] ?? 0;
        $completed = isset($input['completed']) && $input['completed'] ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE todo_list SET is_completed = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $completed, $id, $user_id);
        if ($stmt->execute()) {
            sendResponse('success', 'Task updated');
        } else {
            sendResponse('error', 'Failed to update task');
        }

    } elseif ($action === 'delete') {
        $id = $input['id'] ?? 0;
        $stmt = $conn->prepare("DELETE FROM todo_list WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        if ($stmt->execute()) {
            sendResponse('success', 'Task deleted');
        } else {
            sendResponse('error', 'Failed to delete task');
        }
    } else {
        sendResponse('error', 'Invalid action');
    }
}

$conn->close();
?>
