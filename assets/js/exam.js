'use strict';

(() => {
    const form = document.getElementById('exam-form');
    if (!form) {
        return;
    }

    const timer = document.getElementById('timer');
    const timerCard = document.getElementById('timer-card');
    const saveStatus = document.getElementById('save-status');
    const submitButton = document.getElementById('submit-exam');
    const attemptId = form.dataset.attemptId;
    const csrfToken = form.dataset.csrfToken;

    let remainingSeconds = Math.max(0, Number(form.dataset.endAt) - Number(form.dataset.serverNow));
    let syncedAt = performance.now();
    let expired = false;
    let submitting = false;

    function syncRemaining(serverSeconds) {
        remainingSeconds = Math.max(0, Number(serverSeconds));
        syncedAt = performance.now();
        renderTimer();
    }

    function currentRemaining() {
        const elapsed = (performance.now() - syncedAt) / 1000;
        return Math.max(0, Math.ceil(remainingSeconds - elapsed));
    }

    function renderTimer() {
        const secondsLeft = currentRemaining();
        const minutes = Math.floor(secondsLeft / 60);
        const seconds = secondsLeft % 60;
        timer.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        timerCard.classList.toggle('timer-urgent', secondsLeft <= 60);

        if (secondsLeft === 0 && !expired && !submitting) {
            finishExpiredExam();
        }
    }

    function finishExpiredExam() {
        if (expired || submitting) {
            return;
        }

        expired = true;
        saveStatus.textContent = 'Süre doldu. Kaydedilen cevaplarınız gönderiliyor...';
        saveStatus.className = 'text-wrong';
        submitButton.disabled = true;
        form.querySelectorAll('input[type="radio"]').forEach((input) => {
            input.disabled = true;
        });

        // Sunucu, bitiş zamanı geçmişse bu formdaki yeni cevapları kabul etmez.
        // Daha önce kaydedilen cevaplarla denemeyi otomatik olarak puanlar.
        HTMLFormElement.prototype.submit.call(form);
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'İstek tamamlanamadı.');
        }

        if (data.finished) {
            window.location.href = data.redirect;
            return null;
        }

        syncRemaining(data.remaining_seconds);
        return data;
    }

    async function saveAnswer(input) {
        if (expired || submitting) {
            return;
        }

        saveStatus.textContent = 'Cevap kaydediliyor...';
        saveStatus.className = 'muted';

        const body = new URLSearchParams({
            csrf_token: csrfToken,
            attempt_id: attemptId,
            question_id: input.dataset.questionId,
            option_id: input.value,
        });

        try {
            const data = await request('api.php?action=save_answer', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-CSRF-Token': csrfToken,
                },
                body: body.toString(),
            });

            if (data !== null) {
                saveStatus.textContent = 'Cevap sunucuya kaydedildi.';
                saveStatus.className = 'text-correct';
            }
        } catch (error) {
            saveStatus.textContent = `Cevap kaydedilemedi: ${error.message}`;
            saveStatus.className = 'text-wrong';
        }
    }

    async function syncWithServer() {
        if (expired || submitting) {
            return;
        }

        try {
            await request(`api.php?action=sync_time&attempt_id=${encodeURIComponent(attemptId)}`);
        } catch (error) {
            saveStatus.textContent = `Süre sunucuyla eşitlenemedi: ${error.message}`;
            saveStatus.className = 'text-wrong';
        }
    }

    form.querySelectorAll('input[type="radio"]').forEach((input) => {
        input.addEventListener('change', () => saveAnswer(input));
    });

    form.addEventListener('submit', (event) => {
        if (expired) {
            event.preventDefault();
            return;
        }

        const questionCards = Array.from(form.querySelectorAll('.question-card'));
        const unanswered = questionCards.filter((card) => card.querySelector('input:checked') === null).length;
        let message = 'Sınavı bitirmek istediğinizden emin misiniz? Bu işlem geri alınamaz.';
        if (unanswered > 0) {
            message += `\n\n${unanswered} soruyu boş bıraktınız.`;
        }

        if (!window.confirm(message)) {
            event.preventDefault();
            return;
        }

        submitting = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Sınav bitiriliyor...';
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            syncWithServer();
        }
    });

    renderTimer();
    window.setInterval(renderTimer, 250);
    window.setInterval(syncWithServer, 30000);
})();
