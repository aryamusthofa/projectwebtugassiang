<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To-Do List - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        .todo-input-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .todo-input-container input {
            flex: 1;
            padding: 0.8rem 1rem;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            background: var(--bg-input);
            color: var(--text-main);
            font-size: 1rem;
        }
        .todo-input-container input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.15);
        }
        .todo-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .todo-item {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 0.75rem;
            border: 1px solid var(--border);
            transition: all 0.2s;
            box-shadow: var(--shadow);
        }
        .todo-item:hover {
            transform: translateX(4px);
        }
        .todo-item.completed {
            opacity: 0.7;
        }
        .todo-item.completed .todo-text {
            text-decoration: line-through;
            color: var(--text-muted);
        }
        .todo-checkbox {
            appearance: none;
            width: 24px;
            height: 24px;
            border: 2px solid var(--border);
            border-radius: 50%;
            margin-right: 1rem;
            cursor: pointer;
            position: relative;
            background: var(--bg-input);
            transition: all 0.2s;
        }
        .todo-checkbox:checked {
            background: var(--success);
            border-color: var(--success);
        }
        .todo-checkbox:checked::after {
            content: '✓';
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 14px;
        }
        .todo-text {
            flex: 1;
            font-size: 1rem;
            color: var(--text-main);
        }
        .todo-delete {
            background: none;
            border: none;
            color: var(--danger);
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0.5rem;
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .todo-delete:hover {
            opacity: 1;
        }
        
        /* Empty State */
        .empty-tasks {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Dashboard</a>

        <header class="header">
            <h1>📝 To-Do List</h1>
            <p>Catat tugasmu agar tidak lupa (Auto-Save)</p>
            <div class="theme-switcher">
                <select id="theme-select">
                    <option value="minimalist">Minimalist</option>
                    <option value="dark">Dark</option>
                    <option value="cyberpunk">Cyberpunk</option>
                    <option value="light">Light</option>
                    <option value="rgb">RGB</option>
                    <option value="vintage">Vintage</option>
                    <option value="specialforyou">Special For You</option>
                </select>
            </div>
        </header>

        <div class="todo-input-container">
            <input type="text" id="new-task" placeholder="Tambah tugas baru..." onkeypress="handleKeyPress(event)">
            <button onclick="addTask()" class="btn btn-primary" id="add-btn">Tambah</button>
        </div>

        <ul id="todo-list" class="todo-list">
            <!-- Tasks will be loaded here via JS -->
            <li class="empty-tasks">Memuat tugas...</li>
        </ul>
    </div>

    <script>
    // Theme Handling
    const themeSelect = document.getElementById('theme-select');
    function setCookie(n,v,d){let e="";if(d){const dt=new Date();dt.setTime(dt.getTime()+(d*24*60*60*1000));e="; expires="+dt.toUTCString()}document.cookie=n+"="+(v||"")+e+"; path=/"}
    function getCookie(n){const eq=n+"=";const ca=document.cookie.split(';');for(let i=0;i<ca.length;i++){let c=ca[i];while(c.charAt(0)==' ')c=c.substring(1,c.length);if(c.indexOf(eq)==0)return c.substring(eq.length,c.length)}return null}
    function applyTheme(t){document.body.setAttribute('data-theme',t);if(themeSelect)themeSelect.value=t}
    const currentTheme=getCookie('theme')||'minimalist';applyTheme(currentTheme);
    if(themeSelect){themeSelect.addEventListener('change',function(){const st=themeSelect.value;setCookie('theme',st,365);applyTheme(st)})}

    // === TO-DO LIST LOGIC ===
    const todoList = document.getElementById('todo-list');
    const taskInput = document.getElementById('new-task');
    const addBtn = document.getElementById('add-btn');

    // Fetch Tasks on Load
    document.addEventListener('DOMContentLoaded', fetchTasks);

    function fetchTasks() {
        fetch('todo_ajax.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    renderTasks(data.data);
                } else {
                    console.error('Fetch error:', data.message);
                }
            })
            .catch(err => console.error('Error fetching tasks:', err));
    }

    function escapeHtml(text) {
        if (!text) return text;
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function renderTasks(tasks) {
        todoList.innerHTML = '';
        if (tasks.length === 0) {
            todoList.innerHTML = '<li class="empty-tasks">Belum ada tugas. Tambahkan sekarang!</li>';
            return;
        }

        tasks.forEach(task => {
            const li = document.createElement('li');
            li.className = `todo-item ${task.is_completed == 1 ? 'completed' : ''}`;
            li.innerHTML = `
                <input type="checkbox" class="todo-checkbox" 
                       ${task.is_completed == 1 ? 'checked' : ''} 
                       onchange="toggleTask(${task.id}, this)">
                <span class="todo-text">${escapeHtml(task.task)}</span>
                <button class="todo-delete" onclick="deleteTask(${task.id})">🗑️</button>
            `;
            todoList.appendChild(li);
        });
    }

    function addTask() {
        const task = taskInput.value.trim();
        if (!task) return;

        taskInput.disabled = true;
        addBtn.disabled = true;

        fetch('todo_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', task: task })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                taskInput.value = '';
                fetchTasks(); // Reload list
            } else {
                alert('Gagal menambah tugas: ' + data.message);
            }
        })
        .catch(err => console.error('Error adding task:', err))
        .finally(() => {
            taskInput.disabled = false;
            addBtn.disabled = false;
            taskInput.focus();
        });
    }

    function toggleTask(id, checkbox) {
        const isCompleted = checkbox.checked;
        const li = checkbox.closest('.todo-item');
        if (isCompleted) li.classList.add('completed');
        else li.classList.remove('completed');

        fetch('todo_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'toggle', id: id, completed: isCompleted })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') {
                checkbox.checked = !isCompleted;
                if (!isCompleted) li.classList.add('completed');
                else li.classList.remove('completed');
                alert('Gagal update status tugas');
            }
        })
        .catch(err => {
            console.error('Error toggling task:', err);
             checkbox.checked = !isCompleted; // Revert
        });
    }

    function deleteTask(id) {
        if (!confirm('Hapus tugas ini?')) return;

        fetch('todo_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', id: id })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                fetchTasks();
            } else {
                alert('Gagal menghapus tugas');
            }
        })
        .catch(err => console.error('Error deleting task:', err));
    }

    function handleKeyPress(e) {
        if (e.key === 'Enter') addTask();
    }
    </script>
</body>
</html>
