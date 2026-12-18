<?php
$pageTitle = 'Öğrenci Cevapları';
$script = null;
$teacherView = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1><?= e($attempt['student_name']) ?> · <?= e($attempt['title']) ?></h1>
        <p class="muted">Öğrenci kullanıcı adı: <?= e($attempt['student_username']) ?></p>
    </div>
    <a class="button button-secondary" href="index.php?page=teacher_dashboard">Panele dön</a>
</div>

<section class="card result-summary">
    <div class="score-circle"><strong><?= e($attempt['score']) ?></strong><span>/ 100</span></div>
    <div class="result-details">
        <h2><?= e(attempt_status_label($attempt['status'])) ?></h2>
        <div class="result-counts">
            <span class="text-correct"><strong><?= e($attempt['correct_count']) ?></strong> doğru</span>
            <span class="text-wrong"><strong><?= e($attempt['wrong_count']) ?></strong> yanlış</span>
            <span><strong><?= e($attempt['blank_count']) ?></strong> boş</span>
        </div>
        <p class="muted">Başlangıç: <?= e(format_timestamp((int) $attempt['started_at'])) ?><br>
        Bitiş: <?= e(format_timestamp((int) $attempt['submitted_at'])) ?></p>
    </div>
</section>

<?php require __DIR__ . '/_attempt_review.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
