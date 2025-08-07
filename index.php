<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ОГЭ ГИД - Подготовка к ОГЭ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">ОГЭ ГИД</div>
            <ul>
                <li><a href="index.php">Главная</a></li>
                <li><a href="tasks.php">Задания</a></li>
                <li><a href="profile.php">Профиль</a></li>
                <?php
                session_start();
                if (isset($_SESSION['user_id'])) {
                    echo '<li><a href="logout.php">Выйти</a></li>';
                } else {
                    echo '<li><a href="login.php">Войти</a></li>';
                }
                ?>
            </ul>
        </nav>
    </header>

    <main>
        <section class="hero">
            <h1>Подготовка к ОГЭ</h1>
            <p>Решайте задания, отслеживайте прогресс и готовьтесь к экзаменам</p>
            <a href="tasks.php" class="cta-button">Начать решать</a>
        </section>

        <section class="features">
            <div class="feature">
                <h2>Задания ОГЭ</h2>
                <p>Большая база заданий по всем предметам</p>
            </div>
            <div class="feature">
                <h2>Статистика</h2>
                <p>Отслеживайте свой прогресс</p>
            </div>
            <div class="feature">
                <h2>Объяснения</h2>
                <p>Подробные решения и объяснения</p>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; 2024 ОГЭ ГИД. Все права защищены.</p>
    </footer>

    <script src="js/main.js"></script>
</body>
</html> 