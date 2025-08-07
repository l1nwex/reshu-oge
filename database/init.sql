CREATE DATABASE IF NOT EXISTS reshu_oge;
USE reshu_oge;

-- Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Таблица предметов
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT
);

-- Таблица заданий
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT,
    task_number INT NOT NULL,
    content TEXT NOT NULL,
    correct_answer TEXT NOT NULL,
    explanation TEXT,
    difficulty INT DEFAULT 1,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

-- Таблица результатов пользователей
CREATE TABLE IF NOT EXISTS user_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    task_id INT,
    user_answer TEXT,
    is_correct BOOLEAN,
    attempt_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (task_id) REFERENCES tasks(id)
);

-- Вставка базовых предметов
INSERT INTO subjects (name, description) VALUES
('Математика', 'Задания по математике ОГЭ'),
('Русский язык', 'Задания по русскому языку ОГЭ'),
('Физика', 'Задания по физике ОГЭ'),
('Информатика', 'Задания по информатике ОГЭ'); 