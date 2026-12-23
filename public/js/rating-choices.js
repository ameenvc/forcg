(() => {
    'use strict';

    for (const selector of ['.impactbtn', '.likelihoodbtn', '.benefitbtn']) {
        const groups = new Map();
        for (const button of document.querySelectorAll('input[type="button"]' + selector)) {
            const rating = button.value.trim().toLowerCase();
            if (!['high', 'moderate', 'low'].includes(rating)) continue;
            const parent = button.parentElement;
            if (!groups.has(parent)) groups.set(parent, []);
            const card = document.createElement('span');
            card.className = 'rating-choice';
            card.dataset.rating = rating;
            button.before(card);
            card.append(button);
            groups.get(parent).push(button);
        }
        for (const [parent, buttons] of groups) {
            const field = parent.querySelector('input[type="hidden"]');
            const update = selected => {
                for (const button of buttons) {
                    button.setAttribute('aria-pressed', String(button === selected));
                }
            };
            const restore = () => update(buttons.find(button => button.value === field?.value) ||
                buttons.find(button => button.classList.contains('clicked')));
            for (const button of buttons) button.addEventListener('click', () => update(button));
            field?.form?.addEventListener('reset', () => setTimeout(restore, 0));
            restore();
        }
    }
})();
