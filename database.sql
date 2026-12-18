-- Online Sınav Platformu - XAMPP / MySQL
CREATE DATABASE IF NOT EXISTS online_sinav
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_turkish_ci;

USE online_sinav;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS attempt_answers;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS student_exams;
DROP TABLE IF EXISTS options;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS exams;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('student', 'teacher') NOT NULL,
    created_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE exams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 8,
    teacher_id INT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_exams_teacher FOREIGN KEY (teacher_id) REFERENCES users(id),
    CONSTRAINT chk_exams_duration CHECK (duration_minutes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id INT UNSIGNED NOT NULL,
    question_order TINYINT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    UNIQUE KEY uq_questions_order (exam_id, question_order),
    CONSTRAINT fk_questions_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    option_order TINYINT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_options_order (question_id, option_order),
    UNIQUE KEY uq_options_id_question (id, question_id),
    CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE student_exams (
    student_id INT UNSIGNED NOT NULL,
    exam_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (student_id, exam_id),
    CONSTRAINT fk_student_exams_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_exams_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    status ENUM('in_progress', 'completed', 'expired') NOT NULL DEFAULT 'in_progress',
    started_at INT UNSIGNED NOT NULL,
    ends_at INT UNSIGNED NOT NULL,
    submitted_at INT UNSIGNED NULL,
    score TINYINT UNSIGNED NULL,
    correct_count TINYINT UNSIGNED NULL,
    wrong_count TINYINT UNSIGNED NULL,
    blank_count TINYINT UNSIGNED NULL,
    UNIQUE KEY uq_attempt_student_exam (student_id, exam_id),
    KEY idx_attempts_expiry (status, ends_at),
    CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id) REFERENCES exams(id),
    CONSTRAINT fk_attempts_student FOREIGN KEY (student_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE attempt_answers (
    attempt_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    selected_option_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (attempt_id, question_id),
    KEY idx_answer_option_question (selected_option_id, question_id),
    CONSTRAINT fk_answers_attempt FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES questions(id),
    CONSTRAINT fk_answers_option_question FOREIGN KEY (selected_option_id, question_id)
        REFERENCES options(id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Görünen adlar ve kullanıcı adları istenen biçimde saklanmıştır.
-- Parolaların yalnızca güvenli bcrypt karmaları veritabanına yazılır.
INSERT INTO users (id, username, password_hash, full_name, role, created_at) VALUES
(1, 'nesibe_aydın', '$2y$10$Wu4M.x.OqWZoUe0QO3eYKOpSu//8O4HRKl7sTAOPXIb6CMPRTbKFa', 'nesibe aydın', 'teacher', UNIX_TIMESTAMP()),
(2, 'ali_fuat_başgil', '$2y$10$m6Rydc4Ndstfo0orWoQwXusc4t8tmnzxyJQgrSSOihoCuekWvpJua', 'ali fuat başgil', 'teacher', UNIX_TIMESTAMP()),
(3, 'Ruhi_Subaşı', '$2y$10$WEzAgYoiiLGPTf0xvlk27.q45S8xRIGf6LAQuDxyUbC9rT/KNiLVS', 'Ruhi Subaşı', 'student', UNIX_TIMESTAMP()),
(4, 'Kaan_Bİlgeç', '$2y$10$TA/RboDBh5UnC1mFSzsvA.hXyZrb6Fr59rjulVviIPO7EAJGTPdWO', 'Kaan Bilgeç', 'student', UNIX_TIMESTAMP());

INSERT INTO exams (id, title, description, duration_minutes, teacher_id) VALUES
(1, 'Ortaokul Matematik', 'Beş soruluk ortaokul matematik sınavı. Her soru 20 puandır.', 8, 1),
(2, 'Ortaokul Sosyal Bilgiler', 'Beş soruluk ortaokul sosyal bilgiler sınavı. Her soru 20 puandır.', 8, 2);

INSERT INTO questions (id, exam_id, question_order, question_text) VALUES
(1, 1, 1, '(-3) + 8 - 2 işleminin sonucu kaçtır?'),
(2, 1, 2, '3/4 + 1/8 işleminin sonucu kaçtır?'),
(3, 1, 3, '2x + 5 = 17 denkleminde x kaçtır?'),
(4, 1, 4, 'Bir üçgenin iki iç açısı 55° ve 65° ise üçüncü iç açısı kaç derecedir?'),
(5, 1, 5, '%30’u 60 olan sayı kaçtır?'),
(6, 2, 1, 'Türkiye Büyük Millet Meclisi hangi tarihte açılmıştır?'),
(7, 2, 2, 'Yasama, yürütme ve yargı yetkilerinin farklı organlar tarafından kullanılması hangi ilkedir?'),
(8, 2, 3, 'Haritadaki uzunluğun gerçek uzunluğa oranına ne ad verilir?'),
(9, 2, 4, 'Aşağıdakilerden hangisi yenilenebilir enerji kaynağıdır?'),
(10, 2, 5, 'Demokrasilerde yöneticilerin halk tarafından seçimle belirlenmesi hangi ilkeyle ilişkilidir?');

INSERT INTO options (id, question_id, option_order, option_text, is_correct) VALUES
(1, 1, 1, '7', 0),
(2, 1, 2, '3', 1),
(3, 1, 3, '5', 0),
(4, 1, 4, '-7', 0),
(5, 2, 1, '5/8', 0),
(6, 2, 2, '7/8', 1),
(7, 2, 3, '4/12', 0),
(8, 2, 4, '1', 0),
(9, 3, 1, '5', 0),
(10, 3, 2, '6', 1),
(11, 3, 3, '7', 0),
(12, 3, 4, '11', 0),
(13, 4, 1, '50°', 0),
(14, 4, 2, '55°', 0),
(15, 4, 3, '60°', 1),
(16, 4, 4, '70°', 0),
(17, 5, 1, '180', 0),
(18, 5, 2, '200', 1),
(19, 5, 3, '220', 0),
(20, 5, 4, '240', 0),
(21, 6, 1, '23 Nisan 1920', 1),
(22, 6, 2, '29 Ekim 1923', 0),
(23, 6, 3, '23 Nisan 1923', 0),
(24, 6, 4, '29 Ekim 1920', 0),
(25, 7, 1, 'Kuvvetler birliği', 0),
(26, 7, 2, 'Kuvvetler ayrılığı', 1),
(27, 7, 3, 'Saltanat', 0),
(28, 7, 4, 'Üniter yapı', 0),
(29, 8, 1, 'Lejant', 0),
(30, 8, 2, 'Ölçek', 1),
(31, 8, 3, 'Meridyen', 0),
(32, 8, 4, 'Paralel', 0),
(33, 9, 1, 'Kömür', 0),
(34, 9, 2, 'Petrol', 0),
(35, 9, 3, 'Güneş enerjisi', 1),
(36, 9, 4, 'Doğal gaz', 0),
(37, 10, 1, 'Halk egemenliği', 1),
(38, 10, 2, 'Monarşi', 0),
(39, 10, 3, 'Teokrasi', 0),
(40, 10, 4, 'Oligarşi', 0);

INSERT INTO student_exams (student_id, exam_id) VALUES
(3, 1),
(4, 2);
