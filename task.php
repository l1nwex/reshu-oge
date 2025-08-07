<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получение информации о задании
$stmt = $pdo->prepare("
    SELECT t.*, s.name as subject_name 
    FROM tasks t 
    JOIN subjects s ON t.subject_id = s.id 
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit();
}

// Обработка отправки ответа
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_answer = trim($_POST['answer']);
    $options = json_decode($task['options'], true);
    
    // Проверка ответа
    if (!empty($options)) {
        // Для заданий с вариантами ответов
        $is_correct = (int)$user_answer === (int)$task['correct_answer'];
    } else {
        // Для заданий с открытым ответом
        // Удаляем все пробелы и приводим к нижнему регистру
        $user_answer = strtolower(trim(preg_replace('/\s+/', '', $user_answer)));
        $correct_answer = strtolower(trim(preg_replace('/\s+/', '', $task['correct_answer'])));
        
        // Если ответ содержит только цифры, сравниваем только цифровую часть
        if (is_numeric($user_answer) && is_numeric($correct_answer)) {
            $is_correct = (int)$user_answer === (int)$correct_answer;
        } else {
            $is_correct = $user_answer === $correct_answer;
        }
    }
    
    // Сохранение результата
    $stmt = $pdo->prepare("
        INSERT INTO user_results (user_id, task_id, user_answer, is_correct) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$_SESSION['user_id'], $task_id, $user_answer, $is_correct]);
    
    if ($is_correct) {
        $message = '<div class="success">Правильно! Молодец!</div>';
    } else {
        $message = '<div class="error">Неправильно. Попробуйте еще раз!</div>';
    }
}

// Получение статистики пользователя по этому заданию
$stmt = $pdo->prepare("
    SELECT COUNT(*) as attempts, 
           SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as correct_attempts
    FROM user_results 
    WHERE user_id = ? AND task_id = ?
");
$stmt->execute([$_SESSION['user_id'], $task_id]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Задание <?php echo $task['task_number']; ?> - ОГЭ ГИД</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .task-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .task-header {
            margin-bottom: 2rem;
        }

        .task-subject {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .task-content {
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .answer-form {
            margin-bottom: 2rem;
        }

        .answer-form textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 1rem;
            min-height: 100px;
        }

        .stats {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .success {
            color: #2e7d32;
            background-color: #e8f5e9;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .error {
            color: #c62828;
            background-color: #ffebee;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .explanation {
            margin-top: 2rem;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 4px;
        }

        .options {
            margin-bottom: 1rem;
        }

        .option {
            margin-bottom: 0.5rem;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            transition: background-color 0.2s;
        }

        .option:hover {
            background-color: #f8f9fa;
        }

        .option input[type="radio"] {
            margin-right: 0.5rem;
        }

        .option label {
            cursor: pointer;
            display: block;
            padding: 0.5rem;
        }

        .graph-container {
            margin: 2rem 0;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 4px;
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
        <div class="task-container">
            <div class="task-header">
                <div class="task-subject"><?php echo htmlspecialchars($task['subject_name']); ?></div>
                <h1>Задание <?php echo $task['task_number']; ?></h1>
            </div>

            <?php if ($message): ?>
                <?php echo $message; ?>
            <?php endif; ?>

            <div class="stats">
                <p>Попыток: <?php echo $stats['attempts']; ?></p>
                <p>Правильных ответов: <?php echo $stats['correct_attempts']; ?></p>
            </div>

            <div class="task-content">
                <?php echo nl2br(htmlspecialchars($task['content'])); ?>
                
                <?php if ($task['subject_id'] == 1 && $task['task_number'] == 5): ?>
                <div class="graph-container">
                    <canvas id="functionGraph"></canvas>
                </div>
                <script>
                    const ctx = document.getElementById('functionGraph').getContext('2d');
                    const x = Array.from({length: 100}, (_, i) => -5 + i * 0.1);
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: x,
                            datasets: [
                                {
                                    label: 'y = 2x',
                                    data: x.map(x => 2 * x),
                                    borderColor: 'rgb(255, 99, 132)',
                                    tension: 0.1
                                },
                                {
                                    label: 'y = -2x',
                                    data: x.map(x => -2 * x),
                                    borderColor: 'rgb(54, 162, 235)',
                                    tension: 0.1
                                },
                                {
                                    label: 'y = x²',
                                    data: x.map(x => x * x),
                                    borderColor: 'rgb(75, 192, 192)',
                                    tension: 0.1
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                x: {
                                    type: 'linear',
                                    position: 'center',
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                },
                                y: {
                                    type: 'linear',
                                    position: 'center',
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                }
                            }
                        }
                    });
                </script>
                <?php elseif ($task['subject_id'] == 1 && $task['task_number'] == 2): ?>
                <div class="graph-container">
                    <canvas id="numberLine"></canvas>
                </div>
                <script>
                    const ctx2 = document.getElementById('numberLine').getContext('2d');
                    new Chart(ctx2, {
                        type: 'scatter',
                        data: {
                            datasets: [{
                                label: 'Точки',
                                data: [
                                    {x: 8, y: 0},
                                    {x: 8.5, y: 0},
                                    {x: 9, y: 0},
                                    {x: 9.5, y: 0},
                                    {x: 76/9, y: 0}
                                ],
                                backgroundColor: ['red', 'red', 'red', 'red', 'blue'],
                                pointRadius: 8
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                x: {
                                    type: 'linear',
                                    position: 'center',
                                    min: 7.5,
                                    max: 10,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                },
                                y: {
                                    type: 'linear',
                                    position: 'center',
                                    min: -1,
                                    max: 1,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                }
                            },
                            plugins: {
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const labels = ['A', 'B', 'C', 'D', '76/9'];
                                            return labels[context.dataIndex];
                                        }
                                    }
                                }
                            }
                        }
                    });
                </script>
                <?php elseif ($task['subject_id'] == 3 && $task['task_number'] == 1): ?>
                <div class="graph-container">
                    <canvas id="circularMotion"></canvas>
                </div>
                <script>
                    const ctx3 = document.getElementById('circularMotion').getContext('2d');
                    const t = Array.from({length: 100}, (_, i) => i * 2 * Math.PI / 100);
                    const x = t.map(t => Math.cos(t));
                    const y = t.map(t => Math.sin(t));
                    new Chart(ctx3, {
                        type: 'line',
                        data: {
                            labels: x,
                            datasets: [{
                                label: 'Траектория',
                                data: x.map((x, i) => ({x: x, y: y[i]})),
                                borderColor: 'rgb(75, 192, 192)',
                                tension: 0.1,
                                fill: false
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                x: {
                                    type: 'linear',
                                    position: 'center',
                                    min: -1.5,
                                    max: 1.5,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                },
                                y: {
                                    type: 'linear',
                                    position: 'center',
                                    min: -1.5,
                                    max: 1.5,
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                }
                            }
                        }
                    });
                </script>
                <?php elseif ($task['subject_id'] == 3 && $task['task_number'] == 4): ?>
                <div class="graph-container">
                    <canvas id="verticalMotion"></canvas>
                </div>
                <script>
                    const ctx4 = document.getElementById('verticalMotion').getContext('2d');
                    const t = Array.from({length: 100}, (_, i) => i * 4 / 100);
                    const h = t.map(t => 20 * t - 5 * t * t);
                    new Chart(ctx4, {
                        type: 'line',
                        data: {
                            labels: t,
                            datasets: [{
                                label: 'Высота',
                                data: h,
                                borderColor: 'rgb(255, 99, 132)',
                                tension: 0.1,
                                fill: false
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                x: {
                                    type: 'linear',
                                    position: 'bottom',
                                    title: {
                                        display: true,
                                        text: 'Время, с'
                                    },
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                },
                                y: {
                                    type: 'linear',
                                    position: 'left',
                                    title: {
                                        display: true,
                                        text: 'Высота, м'
                                    },
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.1)'
                                    }
                                }
                            }
                        }
                    });
                </script>
                <?php elseif ($task['subject_id'] == 4 && $task['task_number'] == 6): ?>
                <div class="graph-container">
                    <div id="programSteps" style="font-family: monospace; padding: 1rem; background: #f8f9fa; border-radius: 4px;">
                        <div>Шаг 1: a := 5</div>
                        <div>Шаг 2: b := 3</div>
                        <div>Шаг 3: c := a + b = 8</div>
                        <div>Шаг 4: a := c - a = 3</div>
                        <div>Шаг 5: b := c - b = 5</div>
                        <div>Итог: c = 8</div>
                    </div>
                </div>
                <?php elseif ($task['subject_id'] == 4 && $task['task_number'] == 7): ?>
                <div class="graph-container">
                    <div id="arrayVisualization" style="font-family: monospace; padding: 1rem; background: #f8f9fa; border-radius: 4px;">
                        <div style="display: flex; justify-content: space-around; margin-bottom: 1rem;">
                            <?php
                            $array = [5, 1, 6, 7, 3, 9, 2, 0, 8, 4];
                            for ($i = 0; $i < 10; $i++) {
                                $color = ($i == 3 || $i == 7) ? 'color: blue;' : '';
                                echo "<div style='padding: 0.5rem; border: 1px solid #ddd; {$color}'>";
                                echo "<div style='text-align: center;'>{$i}</div>";
                                echo "<div style='text-align: center;'>{$array[$i]}</div>";
                                echo "</div>";
                            }
                            ?>
                        </div>
                        <div style="text-align: center; color: #666;">
                            A[3] = 7, значит A[A[3]] = A[7] = 0
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <form method="POST" class="answer-form">
                <?php
                $options = json_decode($task['options'], true);
                if (!empty($options)) {
                    echo '<div class="options">';
                    foreach ($options as $index => $option) {
                        echo '<div class="option">';
                        echo '<input type="radio" name="answer" id="option' . $index . '" value="' . ($index + 1) . '" required>';
                        echo '<label for="option' . $index . '">' . htmlspecialchars($option) . '</label>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<textarea name="answer" placeholder="Введите ваш ответ" required></textarea>';
                }
                ?>
                <button type="submit" class="cta-button">Проверить ответ</button>
            </form>

            <?php if (isset($_POST['answer']) && strtolower($_POST['answer']) === strtolower($task['correct_answer'])): ?>
                <div class="explanation">
                    <h3>Объяснение:</h3>
                    <?php echo nl2br(htmlspecialchars($task['explanation'])); ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 ОГЭ ГИД. Все права защищены.</p>
    </footer>
</body>
</html> 