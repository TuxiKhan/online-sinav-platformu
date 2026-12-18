<?php
$pageTitle = $attempt['title'];
$script = 'exam.js';
$remainingSeconds = max(0, (int) $attempt['ends_at'] - time());
require __DIR__ . '/../includes/header.php';
?>
<div class="exam-layout">
    <aside class="timer-card card" id="timer-card">
        <span class="timer-label">Kalan süre</span>
        <div class="timer" id="timer" role="timer" aria-label="Kalan sınav süresi">--:--</div>
        <span class="muted">Süre sunucu tarafından kontrol edilir.</span>
    </aside>

    <section class="exam-content">
        <div class="page-heading">
            <div>
                <h1><?= e($attempt['title']) ?></h1>
                <p class="muted">Her soru 20 puandır. Cevaplarınız seçtiğiniz anda sunucuya kaydedilir.</p>
            </div>
        </div>

        <noscript>
            <div class="alert alert-warning">
                Otomatik cevap kaydı ve sayaç için JavaScript gerekir. JavaScript kapalıyken cevaplarınız yalnızca “Sınavı Bitir” düğmesiyle gönderilir.
            </div>
        </noscript>

        <form id="exam-form" method="post" action="index.php?action=submit_exam"
              data-attempt-id="<?= e($attempt['id']) ?>"
              data-csrf-token="<?= e(csrf_token()) ?>"
              data-end-at="<?= e($attempt['ends_at']) ?>"
              data-server-now="<?= e(time()) ?>"
              data-result-url="index.php?page=student_result&amp;attempt_id=<?= e($attempt['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="attempt_id" value="<?= e($attempt['id']) ?>">

            <?php foreach ($questions as $index => $question): ?>
                <fieldset class="card question-card">
                    <legend>Soru <?= e($index + 1) ?></legend>
                    <p class="question-text"><?= e($question['question_text']) ?></p>
                    <div class="options-list">
                        <?php foreach ($question['options'] as $optionIndex => $option): ?>
                            <label class="option-label">
                                <input type="radio"
                                       name="answers[<?= e($question['id']) ?>]"
                                       value="<?= e($option['id']) ?>"
                                       data-question-id="<?= e($question['id']) ?>"
                                       <?= (int) $question['selected_option_id'] === (int) $option['id'] ? 'checked' : '' ?>>
                                <span class="option-letter"><?= chr(65 + $optionIndex) ?></span>
                                <span><?= e($option['option_text']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <div class="card submit-card">
                <p id="save-status" class="muted" aria-live="polite">Cevaplarınız otomatik kaydedilir.</p>
                <button class="button button-danger" id="submit-exam" type="submit">Sınavı Bitir</button>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
