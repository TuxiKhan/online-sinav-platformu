<?php

declare(strict_types=1);

function attempt_by_id_for_update(int $attemptId): ?array
{
    $statement = db()->prepare('SELECT * FROM attempts WHERE id = :id FOR UPDATE');
    $statement->execute(['id' => $attemptId]);

    return $statement->fetch() ?: null;
}

function finalize_attempt_locked(array $attempt): array
{
    if ($attempt['status'] !== 'in_progress') {
        return $attempt;
    }

    $pdo = db();
    $now = time();

    $statement = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE exam_id = :exam_id');
    $statement->execute(['exam_id' => $attempt['exam_id']]);
    $total = (int) $statement->fetchColumn();

    $statement = $pdo->prepare('SELECT COUNT(*) FROM attempt_answers WHERE attempt_id = :attempt_id');
    $statement->execute(['attempt_id' => $attempt['id']]);
    $answered = (int) $statement->fetchColumn();

    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM attempt_answers aa
         INNER JOIN options o
             ON o.id = aa.selected_option_id AND o.question_id = aa.question_id
         WHERE aa.attempt_id = :attempt_id AND o.is_correct = 1'
    );
    $statement->execute(['attempt_id' => $attempt['id']]);
    $correct = (int) $statement->fetchColumn();

    $wrong = max(0, $answered - $correct);
    $blank = max(0, $total - $answered);
    $score = $total > 0 ? (int) round(($correct * 100) / $total) : 0;
    $status = $now >= (int) $attempt['ends_at'] ? 'expired' : 'completed';

    $statement = $pdo->prepare(
        'UPDATE attempts
         SET status = :status, submitted_at = :submitted_at, score = :score,
             correct_count = :correct_count, wrong_count = :wrong_count, blank_count = :blank_count
         WHERE id = :id AND status = \'in_progress\''
    );
    $statement->execute([
        'status' => $status,
        'submitted_at' => $now,
        'score' => $score,
        'correct_count' => $correct,
        'wrong_count' => $wrong,
        'blank_count' => $blank,
        'id' => $attempt['id'],
    ]);

    return array_merge($attempt, [
        'status' => $status,
        'submitted_at' => $now,
        'score' => $score,
        'correct_count' => $correct,
        'wrong_count' => $wrong,
        'blank_count' => $blank,
    ]);
}

function finalize_attempt(int $attemptId): ?array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $attempt = attempt_by_id_for_update($attemptId);
        if ($attempt === null) {
            $pdo->commit();
            return null;
        }

        $attempt = finalize_attempt_locked($attempt);
        $pdo->commit();

        return $attempt;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function finalize_expired_attempts(): void
{
    $statement = db()->prepare(
        'SELECT id FROM attempts WHERE status = \'in_progress\' AND ends_at <= :now'
    );
    $statement->execute(['now' => time()]);
    $ids = $statement->fetchAll(PDO::FETCH_COLUMN);

    foreach ($ids as $id) {
        finalize_attempt((int) $id);
    }
}

function student_exams(int $studentId): array
{
    $statement = db()->prepare(
        'SELECT e.id, e.title, e.description, e.duration_minutes,
                a.id AS attempt_id, a.status, a.started_at, a.ends_at, a.submitted_at,
                a.score, a.correct_count, a.wrong_count, a.blank_count
         FROM student_exams se
         INNER JOIN exams e ON e.id = se.exam_id AND e.is_active = 1
         LEFT JOIN attempts a ON a.exam_id = e.id AND a.student_id = se.student_id
         WHERE se.student_id = :student_id
         ORDER BY e.id'
    );
    $statement->execute(['student_id' => $studentId]);

    return $statement->fetchAll();
}

function start_attempt(int $studentId, int $examId): array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            'SELECT e.*
             FROM exams e
             INNER JOIN student_exams se ON se.exam_id = e.id
             WHERE e.id = :exam_id AND se.student_id = :student_id AND e.is_active = 1
             LIMIT 1'
        );
        $statement->execute(['exam_id' => $examId, 'student_id' => $studentId]);
        $exam = $statement->fetch();

        if ($exam === false) {
            throw new DomainException('Bu sınava erişim yetkiniz yok.');
        }

        $statement = $pdo->prepare(
            'SELECT * FROM attempts WHERE student_id = :student_id AND exam_id = :exam_id FOR UPDATE'
        );
        $statement->execute(['student_id' => $studentId, 'exam_id' => $examId]);
        $attempt = $statement->fetch();

        if ($attempt === false) {
            $startedAt = time();
            $endsAt = $startedAt + ((int) $exam['duration_minutes'] * 60);
            $statement = $pdo->prepare(
                'INSERT INTO attempts (exam_id, student_id, status, started_at, ends_at)
                 VALUES (:exam_id, :student_id, \'in_progress\', :started_at, :ends_at)'
            );
            $statement->execute([
                'exam_id' => $examId,
                'student_id' => $studentId,
                'started_at' => $startedAt,
                'ends_at' => $endsAt,
            ]);

            $attempt = attempt_by_id_for_update((int) $pdo->lastInsertId());
        } elseif ($attempt['status'] === 'in_progress' && time() >= (int) $attempt['ends_at']) {
            $attempt = finalize_attempt_locked($attempt);
        }

        $pdo->commit();

        return $attempt;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function student_attempt(int $attemptId, int $studentId): ?array
{
    $statement = db()->prepare(
        'SELECT a.*, e.title, e.description, e.duration_minutes, u.full_name AS student_name
         FROM attempts a
         INNER JOIN exams e ON e.id = a.exam_id
         INNER JOIN users u ON u.id = a.student_id
         WHERE a.id = :attempt_id AND a.student_id = :student_id
         LIMIT 1'
    );
    $statement->execute(['attempt_id' => $attemptId, 'student_id' => $studentId]);

    return $statement->fetch() ?: null;
}

function teacher_attempt(int $attemptId, int $teacherId): ?array
{
    $statement = db()->prepare(
        'SELECT a.*, e.title, e.description, e.duration_minutes, e.teacher_id,
                u.full_name AS student_name, u.username AS student_username
         FROM attempts a
         INNER JOIN exams e ON e.id = a.exam_id
         INNER JOIN users u ON u.id = a.student_id
         WHERE a.id = :attempt_id AND e.teacher_id = :teacher_id
         LIMIT 1'
    );
    $statement->execute(['attempt_id' => $attemptId, 'teacher_id' => $teacherId]);

    return $statement->fetch() ?: null;
}

function exam_content(int $examId, int $attemptId, bool $includeCorrect = false): array
{
    $statement = db()->prepare(
        'SELECT id, question_order, question_text
         FROM questions WHERE exam_id = :exam_id ORDER BY question_order, id'
    );
    $statement->execute(['exam_id' => $examId]);
    $questions = $statement->fetchAll();

    if ($questions === []) {
        return [];
    }

    $correctColumn = $includeCorrect ? ', o.is_correct' : '';
    $statement = db()->prepare(
        'SELECT o.question_id, o.id, o.option_order, o.option_text' . $correctColumn . ',
                aa.selected_option_id
         FROM options o
         INNER JOIN questions q ON q.id = o.question_id
         LEFT JOIN attempt_answers aa
             ON aa.question_id = o.question_id AND aa.attempt_id = :attempt_id
         WHERE q.exam_id = :exam_id
         ORDER BY o.question_id, o.option_order, o.id'
    );
    $statement->execute(['attempt_id' => $attemptId, 'exam_id' => $examId]);

    $grouped = [];
    foreach ($questions as $question) {
        $question['options'] = [];
        $question['selected_option_id'] = null;
        $grouped[(int) $question['id']] = $question;
    }

    foreach ($statement->fetchAll() as $option) {
        $questionId = (int) $option['question_id'];
        if ($option['selected_option_id'] !== null) {
            $grouped[$questionId]['selected_option_id'] = (int) $option['selected_option_id'];
        }
        $option['id'] = (int) $option['id'];
        $grouped[$questionId]['options'][] = $option;
    }

    return array_values($grouped);
}

function save_answer_locked(array $attempt, int $questionId, int $optionId): void
{
    $statement = db()->prepare(
        'SELECT q.id
         FROM questions q
         INNER JOIN options o ON o.question_id = q.id
         WHERE q.id = :question_id AND q.exam_id = :exam_id AND o.id = :option_id
         LIMIT 1'
    );
    $statement->execute([
        'question_id' => $questionId,
        'exam_id' => $attempt['exam_id'],
        'option_id' => $optionId,
    ]);

    if ($statement->fetchColumn() === false) {
        throw new DomainException('Soru veya cevap seçeneği geçersiz.');
    }

    $statement = db()->prepare(
        'INSERT INTO attempt_answers (attempt_id, question_id, selected_option_id)
         VALUES (:attempt_id, :question_id, :selected_option_id)
         ON DUPLICATE KEY UPDATE selected_option_id = VALUES(selected_option_id)'
    );
    $statement->execute([
        'attempt_id' => $attempt['id'],
        'question_id' => $questionId,
        'selected_option_id' => $optionId,
    ]);
}

function save_answer(int $attemptId, int $studentId, int $questionId, int $optionId): array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $attempt = attempt_by_id_for_update($attemptId);
        if ($attempt === null || (int) $attempt['student_id'] !== $studentId) {
            throw new DomainException('Sınav denemesi bulunamadı veya erişim yetkiniz yok.');
        }

        if ($attempt['status'] === 'in_progress') {
            if (time() < (int) $attempt['ends_at']) {
                save_answer_locked($attempt, $questionId, $optionId);
            } else {
                $attempt = finalize_attempt_locked($attempt);
            }
        }

        $pdo->commit();

        return $attempt;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function submit_attempt(int $attemptId, int $studentId, array $answers): array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $attempt = attempt_by_id_for_update($attemptId);
        if ($attempt === null || (int) $attempt['student_id'] !== $studentId) {
            throw new DomainException('Sınav denemesi bulunamadı veya erişim yetkiniz yok.');
        }

        if ($attempt['status'] === 'in_progress') {
            if (time() < (int) $attempt['ends_at']) {
                foreach ($answers as $questionId => $optionId) {
                    if (!ctype_digit((string) $questionId) || !is_scalar($optionId)
                        || !ctype_digit((string) $optionId)) {
                        throw new DomainException('Gönderilen cevap biçimi geçersiz.');
                    }

                    save_answer_locked($attempt, (int) $questionId, (int) $optionId);
                }
            }

            // Süre dolmuşsa yeni gelen cevaplar kaydedilmez; yalnızca daha önce
            // sunucuya kaydedilmiş cevaplar puanlamaya alınır.
            $attempt = finalize_attempt_locked($attempt);
        }

        $pdo->commit();

        return $attempt;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function teacher_exam(int $teacherId): ?array
{
    $statement = db()->prepare(
        'SELECT e.*,
                (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
         FROM exams e WHERE e.teacher_id = :teacher_id LIMIT 1'
    );
    $statement->execute(['teacher_id' => $teacherId]);

    return $statement->fetch() ?: null;
}

function teacher_students(int $teacherId): array
{
    $statement = db()->prepare(
        'SELECT u.id AS student_id, u.full_name, u.username, e.title AS exam_title,
                a.id AS attempt_id, a.status, a.started_at, a.ends_at,
                a.submitted_at, a.score, a.correct_count, a.wrong_count, a.blank_count
         FROM exams e
         INNER JOIN student_exams se ON se.exam_id = e.id
         INNER JOIN users u ON u.id = se.student_id
         LEFT JOIN attempts a ON a.exam_id = e.id AND a.student_id = u.id
         WHERE e.teacher_id = :teacher_id
         ORDER BY u.full_name'
    );
    $statement->execute(['teacher_id' => $teacherId]);

    return $statement->fetchAll();
}
