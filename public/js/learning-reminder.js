(() => {
    const panel = document.querySelector('[data-learning-reminder]');
    if (!panel) return;

    const name = panel.querySelector('[data-lesson-name]');
    const link = panel.querySelector('[data-lesson-link]');
    let currentKey = null;
    let dismissed = null;

    panel.querySelector('[data-lesson-dismiss]').addEventListener('click', () => {
        dismissed = currentKey;
        try {
            sessionStorage.setItem('cgbod.dismissed-lesson', dismissed);
        } catch (error) {
            // A private browsing policy may disallow storage.
        }
        panel.hidden = true;
    });

    async function checkDueLesson() {
        if (document.hidden || document.querySelector('.modal.show') || document.activeElement.matches('input, textarea, select, [contenteditable]')) return;
        try {
            const response = await fetch(panel.dataset.learningReminder, {headers: {Accept: 'application/json'}});
            if (!response.ok) return;
            const lesson = await response.json();
            let previous = dismissed;
            try {
                previous = sessionStorage.getItem('cgbod.dismissed-lesson') || previous;
            } catch (error) {
                // Keep dismissal in memory when storage is unavailable.
            }
            if (!lesson || !lesson.key || lesson.key === previous) {
                panel.hidden = true;
                return;
            }
            currentKey = lesson.key;
            name.textContent = lesson.lesson;
            link.href = lesson.url;
            panel.hidden = false;
        } catch (error) {
            // A reminder must never prevent the current page from working.
        }
    }

    checkDueLesson();
    window.setInterval(checkDueLesson, 300000);
})();
