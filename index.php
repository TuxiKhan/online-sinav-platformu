<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

function positive_id(mixed $value): int
{
    if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value < 1) {
        return 0;
    }

    return (int) $value;
}

function not_found(): never
{
    http_response_code(404);
    exit('Aradığınız kayıt bulunamadı veya erişim yetkiniz yok.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_GET['action'] ?? '');

    try {
        if ($action === 'login') {
            require_csrf();

            if (current_user() !== null) {
                redirect(dashboard_url(current_user()));
            }

            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            $statement = db()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
            $statement->execute(['username' => $username]);
            $account = $statement->fetch();

            if ($account === false || !password_verify($password, $account['password_hash'])) {
                $error = 'Kullanıcı adı veya parola hatalı.';
                require __DIR__ . '/views/login.php';
                exit;
            }

            if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $statement = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $statement->execute(['hash' => $newHash, 'id' => $account['id']]);
            }

            login_user($account);
            redirect(dashboard_url($account));
        }

        if ($action === 'logout') {
            require_csrf();
            logout_user();
            redirect('index.php?page=login');
        }

        if ($action === 'start_exam') {
            $user = require_role('student');
            require_csrf();
            $examId = positive_id($_POST['exam_id'] ?? null);
            if ($examId === 0) {
                throw new DomainException('Geçersiz sınav bilgisi.');
            }

            $attempt = start_attempt((int) $user['id'], $examId);
            $page = $attempt['status'] === 'in_progress' ? 'student_exam' : 'student_result';
            redirect('index.php?page=' . $page . '&attempt_id=' . (int) $attempt['id']);
        }

        if ($action === 'submit_exam') {
            $user = require_role('student');
            require_csrf();
            $attemptId = positive_id($_POST['attempt_id'] ?? null);
            if ($attemptId === 0) {
                throw new DomainException('Geçersiz sınav denemesi.');
            }

            $answers = $_POST['answers'] ?? [];
            if (!is_array($answers)) {
                throw new DomainException('Gönderilen cevaplar geçersiz.');
            }

            submit_attempt($attemptId, (int) $user['id'], $answers);
            redirect('index.php?page=student_result&attempt_id=' . $attemptId);
        }

        http_response_code(404);
        exit('İşlem bulunamadı.');
    } catch (DomainException $exception) {
        $user = current_user();
        set_flash('error', $exception->getMessage());
        redirect($user === null ? 'index.php?page=login' : dashboard_url($user));
    }
}

$page = (string) ($_GET['page'] ?? 'login');
$user = current_user();

if ($page === 'login') {
    if ($user !== null) {
        redirect(dashboard_url($user));
    }

    $error = null;
    $username = '';
    require __DIR__ . '/views/login.php';
    exit;
}

if ($page === 'student_dashboard') {
    $user = require_role('student');
    $exams = student_exams((int) $user['id']);
    require __DIR__ . '/views/student_dashboard.php';
    exit;
}

if ($page === 'student_exam') {
    $user = require_role('student');
    $attemptId = positive_id($_GET['attempt_id'] ?? null);
    $attempt = $attemptId > 0 ? student_attempt($attemptId, (int) $user['id']) : null;
    if ($attempt === null) {
        not_found();
    }
    if ($attempt['status'] !== 'in_progress') {
        redirect('index.php?page=student_result&attempt_id=' . $attemptId);
    }

    // Doğru cevap sütunu özellikle istenmez; tarayıcıya yalnızca soru ve şıklar gider.
    $questions = exam_content((int) $attempt['exam_id'], $attemptId, false);
    require __DIR__ . '/views/student_exam.php';
    exit;
}

if ($page === 'student_result') {
    $user = require_role('student');
    $attemptId = positive_id($_GET['attempt_id'] ?? null);
    $attempt = $attemptId > 0 ? student_attempt($attemptId, (int) $user['id']) : null;
    if ($attempt === null) {
        not_found();
    }
    if ($attempt['status'] === 'in_progress') {
        redirect('index.php?page=student_exam&attempt_id=' . $attemptId);
    }

    $questions = exam_content((int) $attempt['exam_id'], $attemptId, true);
    require __DIR__ . '/views/student_result.php';
    exit;
}

if ($page === 'teacher_dashboard') {
    $user = require_role('teacher');
    $exam = teacher_exam((int) $user['id']);
    $students = $exam === null ? [] : teacher_students((int) $user['id']);
    require __DIR__ . '/views/teacher_dashboard.php';
    exit;
}

if ($page === 'teacher_result') {
    $user = require_role('teacher');
    $attemptId = positive_id($_GET['attempt_id'] ?? null);
    $attempt = $attemptId > 0 ? teacher_attempt($attemptId, (int) $user['id']) : null;
    if ($attempt === null) {
        not_found();
    }
    if ($attempt['status'] === 'in_progress') {
        set_flash('info', 'Öğrencinin sınavı henüz tamamlanmadı.');
        redirect('index.php?page=teacher_dashboard');
    }

    $questions = exam_content((int) $attempt['exam_id'], $attemptId, true);
    require __DIR__ . '/views/teacher_result.php';
    exit;
}

not_found();
