<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Получение информации о пользователе
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Получение общей статистики пользователя
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT task_id) as total_tasks,
        COUNT(*) as total_attempts,
        SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as correct_attempts
    FROM user_results 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Получаем статистику по предметам
$subjects_query = "SELECT s.id, s.name, 
    COUNT(DISTINCT t.id) as total_tasks,
    COUNT(DISTINCT CASE WHEN ur.is_correct = 1 THEN ur.task_id END) as completed_tasks
    FROM subjects s 
    LEFT JOIN tasks t ON s.id = t.subject_id 
    LEFT JOIN user_results ur ON t.id = ur.task_id AND ur.user_id = ?
    GROUP BY s.id, s.name";
$stmt = $pdo->prepare($subjects_query);
$stmt->execute([$_SESSION['user_id']]);
$subjects_result = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - ОГЭ ГИД</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
        }

        .profile-header {
            background-color: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
        }

        .subject-stats {
            background-color: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .subject-stats h2 {
            margin-bottom: 1.5rem;
        }

        .subject-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .subject-name {
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .progress-bar {
            height: 10px;
            background-color: #f0f0f0;
            border-radius: 5px;
            margin-top: 0.5rem;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background-color: #3498db;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">ОГЭ ГИД</div>
            <ul>
                <li><a href="index.php">Главная</a></li>
                <li><a href="tasks.php">Задания</a></li>
                <li><a href="profile.php">Профиль</a></li>
                <li><a href="logout.php">Выйти</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="profile-container">
            <div class="profile-header">
                <h1>Профиль пользователя</h1>
                <p>Имя пользователя: <?php echo htmlspecialchars($user['username']); ?></p>
                <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
            </div>

            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_tasks']; ?></div>
                    <div class="stat-label">Всего заданий</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_attempts']; ?></div>
                    <div class="stat-label">Всего попыток</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        echo $stats['total_attempts'] > 0 
                            ? round(($stats['correct_attempts'] / $stats['total_attempts']) * 100) 
                            : 0; 
                        ?>%
                    </div>
                    <div class="stat-label">Процент правильных ответов</div>
                </div>
            </div>

            <div class="subject-stats">
                <h2>Статистика по предметам</h2>
                <?php foreach ($subjects_result as $subject): ?>
                    <div class="subject-card">
                        <div class="subject-name"><?php echo htmlspecialchars($subject['name']); ?></div>
                        <div>Выполнено заданий: <?php echo $subject['completed_tasks']; ?> из <?php echo $subject['total_tasks']; ?></div>
                        <div>Процент выполнения: <?php echo $subject['total_tasks'] > 0 ? round(($subject['completed_tasks'] / $subject['total_tasks']) * 100) : 0; ?>%</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 ОГЭ ГИД. Все права защищены.</p>
    </footer>
</body>
</html> 