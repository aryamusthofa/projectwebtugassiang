<?php
require_once 'config.php';

$conn = getConnection();

// ====== TABEL TODO LIST ======
$sql = "CREATE TABLE IF NOT EXISTS todo_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task VARCHAR(255) NOT NULL,
    is_completed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Tabel 'todo_list' berhasil dibuat atau sudah ada.<br>";
} else {
    echo "❌ Error membuat tabel todo_list: " . $conn->error . "<br>";
}

echo "<br><b>Setup selesai!</b> <a href='todo.php'>Ke To-Do List</a>";

$conn->close();
?>
