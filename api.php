<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function json_response(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = current_user();
if ($user === null) {
    json_response(['success' => false, 'message' => 'Oturumunuz sona erdi.'], 401);
}
if ($user['role'] !== 'student') {
    json_response(['success' => false, 'message' => 'Bu işlem için yetkiniz yok.'], 403);
}

$action = (string) ($_GET['action'] ?? '');
$attemptId = filter_var($_REQUEST['attempt_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($attemptId === false) {
    json_response(['success' => false, 'message' => 'Geçersiz sınav denemesi.'], 400);
}

try {
    if ($action === 'save_answer') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['success' => false, 'message' => 'Yöntem desteklenmiyor.'], 405);
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
        if (!csrf_is_valid($token)) {
            json_response(['success' => false, 'message' => 'Güvenlik doğrulaması başarısız.'], 403);
        }

        $questionId = filter_var($_POST['question_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $optionId = filter_var($_POST['option_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($questionId === false || $optionId === false) {
            json_response(['success' => false, 'message' => 'Geçersiz cevap.'], 400);
        }

        $attempt = save_answer($attemptId, (int) $user['id'], $questionId, $optionId);
        $finished = $attempt['status'] !== 'in_progress';
        json_response([
            'success' => true,
            'status' => $attempt['status'],
            'finished' => $finished,
            'remaining_seconds' => $finished ? 0 : max(0, (int) $attempt['ends_at'] - time()),
            'redirect' => $finished
                ? 'index.php?page=student_result&attempt_id=' . $attemptId
                : null,
        ]);
    }

    if ($action === 'sync_time') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            json_response(['success' => false, 'message' => 'Yöntem desteklenmiyor.'], 405);
        }

        $attempt = student_attempt($attemptId, (int) $user['id']);
        if ($attempt === null) {
            json_response(['success' => false, 'message' => 'Sınav denemesi bulunamadı.'], 404);
        }

        $finished = $attempt['status'] !== 'in_progress';
        json_response([
            'success' => true,
            'status' => $attempt['status'],
            'finished' => $finished,
            'remaining_seconds' => $finished ? 0 : max(0, (int) $attempt['ends_at'] - time()),
            'redirect' => $finished
                ? 'index.php?page=student_result&attempt_id=' . $attemptId
                : null,
        ]);
    }

    json_response(['success' => false, 'message' => 'İşlem bulunamadı.'], 404);
} catch (DomainException $exception) {
    json_response(['success' => false, 'message' => $exception->getMessage()], 400);
}
