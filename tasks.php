<?php
session_start();
require_once 'config/database.php';

// Получение списка предметов
$stmt = $pdo->query("SELECT * FROM subjects");
$subjects = $stmt->fetchAll();

// Получение выбранного предмета
$selected_subject = isset($_GET['subject']) ? (int)$_GET['subject'] : null;

// Получение заданий для выбранного предмета
if ($selected_subject) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE subject_id = ? ORDER BY task_number");
    $stmt->execute([$selected_subject]);
    $tasks = $stmt->fetchAll();
} else {
    $tasks = [];
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Задания - ОГЭ ГИД</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .tasks-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .subject-selector {
            margin-bottom: 2rem;
        }

        .subject-selector select {
            padding: 0.5rem;
            font-size: 1rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 200px;
        }

        .tasks-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }

        .task-card {
            background-color: white;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }

        .task-card:hover {
            transform: translateY(-2px);
        }

        .task-number {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .task-content {
            margin-bottom: 1rem;
        }

        .task-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .difficulty {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .difficulty-1 { background-color: #e8f5e9; color: #2e7d32; }
        .difficulty-2 { background-color: #fff3e0; color: #ef6c00; }
        .difficulty-3 { background-color: #ffebee; color: #c62828; }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">ОГЭ ГИД</div>
            <ul>
                <li><a href="index.php">Главная</a></li>
                <li><a href="tasks.php">Задания</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="profile.php">Профиль</a></li>
                    <li><a href="logout.php">Выйти</a></li>
                <?php else: ?>
                    <li><a href="login.php">Войти</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <div class="tasks-container">
            <div class="subject-selector">
                <select onchange="window.location.href='tasks.php?subject=' + this.value">
                    <option value="">Выберите предмет</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($selected_subject): ?>
                <div class="tasks-list">
                    <?php foreach ($tasks as $task): ?>
                        <div class="task-card">
                            <div class="task-number">Задание <?php echo $task['task_number']; ?></div>
                            <div class="task-content">
                                <?php echo htmlspecialchars(substr($task['content'], 0, 150)) . '...'; ?>
                            </div>
                            <div class="task-actions">
                                <span class="difficulty difficulty-<?php echo $task['difficulty']; ?>">
                                    <?php
                                    switch ($task['difficulty']) {
                                        case 1: echo 'Легкое'; break;
                                        case 2: echo 'Среднее'; break;
                                        case 3: echo 'Сложное'; break;
                                    }
                                    ?>
                                </span>
                                <a href="task.php?id=<?php echo $task['id']; ?>" class="cta-button">Решить</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Выберите предмет, чтобы увидеть задания</p>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 ОГЭ ГИД. Все права защищены.</p>
    </footer>
</body>
</html> 