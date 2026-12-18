<?php
$pageTitle = 'Öğretmen Paneli';
$script = null;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>Öğretmen Paneli</h1>
        <p class="muted">Yalnızca sorumlu olduğunuz sınavın öğrenci sonuçlarını görüntüleyebilirsiniz.</p>
    </div>
</div>

<?php if ($exam === null): ?>
    <div class="alert alert-info">Sorumlu olduğunuz bir sınav bulunmuyor.</div>
<?php else: ?>
    <section class="card exam-overview">
        <div class="card-heading-row">
            <h2><?= e($exam['title']) ?></h2>
            <span class="status status-completed">Aktif</span>
        </div>
        <p><?= e($exam['description']) ?></p>
        <ul class="exam-meta">
            <li><strong><?= e($exam['question_count']) ?></strong> soru</li>
            <li><strong><?= e($exam['duration_minutes']) ?></strong> dakika</li>
            <li>Her soru <strong>20</strong> puan</li>
        </ul>
    </section>

    <section class="card">
        <h2>Öğrenci sonuçları</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>Kullanıcı adı</th>
                    <th>Durum</th>
                    <th>Puan</th>
                    <th>Doğru / Yanlış / Boş</th>
                    <th>Bitiş</th>
                    <th>İşlem</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= e($student['full_name']) ?></td>
                        <td><?= e($student['username']) ?></td>
                        <td>
                            <?php if ($student['status'] === null): ?>
                                <span class="status status-not-started">Başlamadı</span>
                            <?php else: ?>
                                <span class="status status-<?= e($student['status']) ?>">
                                    <?= e(attempt_status_label($student['status'])) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= $student['score'] === null ? '—' : e($student['score']) . ' / 100' ?></td>
                        <td>
                            <?php if ($student['status'] === 'completed' || $student['status'] === 'expired'): ?>
                                <?= e($student['correct_count']) ?> / <?= e($student['wrong_count']) ?> / <?= e($student['blank_count']) ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><?= e(format_timestamp($student['submitted_at'] !== null ? (int) $student['submitted_at'] : null)) ?></td>
                        <td>
                            <?php if ($student['status'] === 'completed' || $student['status'] === 'expired'): ?>
                                <a class="button button-secondary button-small" href="index.php?page=teacher_result&amp;attempt_id=<?= e($student['attempt_id']) ?>">
                                    Cevapları incele
                                </a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
