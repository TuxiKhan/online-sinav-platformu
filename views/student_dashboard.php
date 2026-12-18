<?php
$pageTitle = 'Öğrenci Paneli';
$script = null;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>Öğrenci Paneli</h1>
        <p class="muted">Size atanmış sınavı ve sınav sonucunuzu buradan görebilirsiniz.</p>
    </div>
</div>

<?php if ($exams === []): ?>
    <div class="alert alert-info">Size atanmış aktif bir sınav bulunmuyor.</div>
<?php endif; ?>

<div class="card-grid">
    <?php foreach ($exams as $exam): ?>
        <article class="card exam-card">
            <div class="card-heading-row">
                <h2><?= e($exam['title']) ?></h2>
                <?php if ($exam['status'] !== null): ?>
                    <span class="status status-<?= e($exam['status']) ?>">
                        <?= e(attempt_status_label($exam['status'])) ?>
                    </span>
                <?php else: ?>
                    <span class="status status-not-started">Başlamadı</span>
                <?php endif; ?>
            </div>
            <p><?= e($exam['description']) ?></p>
            <ul class="exam-meta">
                <li><strong>5</strong> soru</li>
                <li><strong><?= e($exam['duration_minutes']) ?></strong> dakika</li>
                <li><strong>100</strong> puan</li>
            </ul>

            <?php if ($exam['attempt_id'] === null): ?>
                <div class="alert alert-warning">
                    Sınavı başlattığınızda süre sunucuda başlar. Sayfayı kapatsanız bile süre işlemeye devam eder.
                </div>
                <form method="post" action="index.php?action=start_exam">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="exam_id" value="<?= e($exam['id']) ?>">
                    <button class="button button-primary" type="submit">Sınavı başlat</button>
                </form>
            <?php elseif ($exam['status'] === 'in_progress'): ?>
                <p class="muted">Başlangıç: <?= e(format_timestamp((int) $exam['started_at'])) ?></p>
                <a class="button button-primary" href="index.php?page=student_exam&amp;attempt_id=<?= e($exam['attempt_id']) ?>">
                    Sınava devam et
                </a>
            <?php else: ?>
                <div class="score-inline">
                    <strong><?= e($exam['score']) ?> / 100</strong>
                    <span><?= e($exam['correct_count']) ?> doğru · <?= e($exam['wrong_count']) ?> yanlış · <?= e($exam['blank_count']) ?> boş</span>
                </div>
                <a class="button button-secondary" href="index.php?page=student_result&amp;attempt_id=<?= e($exam['attempt_id']) ?>">
                    Sonucu ve cevapları gör
                </a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
