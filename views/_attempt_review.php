<?php
/** @var array $attempt */
/** @var array $questions */
/** @var bool $teacherView */
?>
<section class="review-list" aria-label="Sınav cevap ayrıntıları">
    <?php foreach ($questions as $index => $question): ?>
        <?php
        $selectedId = $question['selected_option_id'] !== null ? (int) $question['selected_option_id'] : null;
        $selectedIsCorrect = false;
        foreach ($question['options'] as $option) {
            if ((int) $option['id'] === $selectedId && (int) $option['is_correct'] === 1) {
                $selectedIsCorrect = true;
                break;
            }
        }
        $answerState = $selectedId === null ? 'blank' : ($selectedIsCorrect ? 'correct' : 'wrong');
        $stateLabel = match ($answerState) {
            'correct' => 'Doğru',
            'wrong' => 'Yanlış',
            default => 'Boş',
        };
        ?>
        <article class="card review-card review-<?= e($answerState) ?>">
            <div class="card-heading-row">
                <h2>Soru <?= e($index + 1) ?></h2>
                <span class="answer-state answer-state-<?= e($answerState) ?>"><?= e($stateLabel) ?></span>
            </div>
            <p class="question-text"><?= e($question['question_text']) ?></p>
            <ul class="review-options">
                <?php foreach ($question['options'] as $optionIndex => $option): ?>
                    <?php
                    $isCorrect = (int) $option['is_correct'] === 1;
                    $isSelected = $selectedId === (int) $option['id'];
                    $classes = ['review-option'];
                    if ($isCorrect) {
                        $classes[] = 'correct-answer';
                    }
                    if ($isSelected) {
                        $classes[] = 'selected-answer';
                    }
                    if ($isSelected && !$isCorrect) {
                        $classes[] = 'wrong-selection';
                    }
                    ?>
                    <li class="<?= e(implode(' ', $classes)) ?>">
                        <span class="option-letter"><?= chr(65 + $optionIndex) ?></span>
                        <span><?= e($option['option_text']) ?></span>
                        <span class="review-badges">
                            <?php if ($isCorrect): ?><span class="badge badge-correct">Doğru cevap</span><?php endif; ?>
                            <?php if ($isSelected): ?>
                                <span class="badge badge-selected"><?= $teacherView ? 'Öğrencinin cevabı' : 'İşaretlediğiniz cevap' ?></span>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($selectedId === null): ?>
                <p class="muted review-note"><?= $teacherView ? 'Öğrenci bu soruyu boş bıraktı.' : 'Bu soruyu boş bıraktınız.' ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
