(function () {
    'use strict';
    function start() {
        const page = document.querySelector('[data-profile-settings]');
        if (!page) return;
        page.querySelectorAll('[data-password-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordToggle), visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.textContent = visible ? 'Hide' : 'Show';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + input.labels[0].textContent.replace('*', '').trim().toLowerCase());
            });
        });
        const password = page.querySelector('[name="new-password"]'), confirmation = page.querySelector('[name="new-password_confirmation"]');
        function checkConfirmation() {
            confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'The new passwords must match.' : '');
        }
        if (password && confirmation) { password.addEventListener('input', checkConfirmation); confirmation.addEventListener('input', checkConfirmation); }
        const photo = page.querySelector('[data-profile-photo]'); let preview;
        const originalAvatar = page.querySelector('#imgPreview')?.src;
        if (photo) photo.addEventListener('change', () => {
            const file = photo.files[0], status = page.querySelector('[data-photo-status]');
            photo.setCustomValidity('');
            if (preview) { URL.revokeObjectURL(preview); preview = null; }
            if (!file) { page.querySelector('#imgPreview').src = originalAvatar; return; }
            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                page.querySelector('#imgPreview').src = originalAvatar; photo.setCustomValidity('Choose a JPG or PNG image.'); status.textContent = 'Choose a JPG or PNG image.'; photo.reportValidity(); return;
            }
            preview = URL.createObjectURL(file); page.querySelector('#imgPreview').src = preview;
            status.textContent = file.name + ' selected. Save photo to apply it.';
        });
        const toggle = page.querySelector('[data-profile-mfa]'), feedback = page.querySelector('[data-profile-security-status]');
        if (!toggle) return;
        let saved = toggle.checked, busy = false;
        function notify(message, error) { feedback.textContent = message; feedback.dataset.state = error ? 'error' : 'ready'; }
        try {
            const message = sessionStorage.getItem('success_message');
            if (message) { notify(message, false); sessionStorage.removeItem('success_message'); }
        } catch (error) { /* Storage is optional. */ }
        toggle.addEventListener('change', async () => {
            if (busy || page.dataset.mfaEnforced === 'true') { toggle.checked = saved; return; }
            const enabled = toggle.checked;
            if (enabled && page.dataset.authenticatorReady !== 'true') {
                toggle.checked = saved; notify('Complete authenticator setup before enabling two-factor authentication.', false);
                if (window.jQuery?.fn.modal) window.jQuery('#modal-google-auth').modal('show');
                return;
            }
            toggle.checked = saved;
            let confirmed;
            if (window.Swal?.fire) {
                const result = await window.Swal.fire({title: enabled ? 'Enable two-factor authentication?' : 'Disable two-factor authentication?', text: enabled ? 'Use an authenticator code when signing in.' : 'Your account will no longer request an authenticator code unless required by your administrator.', icon: 'question', showCancelButton: true, confirmButtonText: enabled ? 'Enable' : 'Disable', cancelButtonText: 'Cancel'});
                confirmed = result.isConfirmed;
            } else confirmed = window.confirm(enabled ? 'Enable two-factor authentication?' : 'Disable two-factor authentication?');
            if (!confirmed) return;
            busy = true; toggle.disabled = true; notify('Updating sign-in settings…', false);
            try {
                const response = await fetch(page.dataset.mfaUrl, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: JSON.stringify({enable_2fa: enabled})});
                const data = await response.json();
                if (!response.ok) throw Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Sign-in settings could not be updated.');
                saved = enabled; toggle.checked = enabled;
                page.querySelectorAll('[data-mfa-state]').forEach(node => { node.textContent = enabled ? 'Enabled' : 'Disabled'; node.dataset.state = enabled ? 'enabled' : 'pending'; });
                notify(data.message || 'Sign-in settings updated.', false);
            } catch (error) { toggle.checked = saved; notify(error.message || 'Sign-in settings could not be updated. Try again.', true); }
            finally { busy = false; toggle.disabled = false; }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

function bindAchievementPoster(share, onFileChange) {
    const canvas = share.querySelector('[data-achievement-poster]');
    const announcement = share.querySelector('[data-achievement-text]');
    const branding = share.closest('[data-achievement-branding]')?.dataset || {};
    const download = share.querySelector('[data-achievement-download]');
    const includePhoto = share.querySelector('[data-achievement-photo]');
    const includeCompanyLogo = share.querySelector('[data-achievement-company-logo]');
    const design = share.querySelector('[data-achievement-design]');
    const context = canvas?.getContext('2d');
    if (!context) return {download: () => false};

    const themes = {
        champion: ['#ac86ff', '#eedfff', '#29164b'],
        contributor: ['#53d9cd', '#d4fff7', '#102e38'],
        streak: ['#ff9d55', '#ffe1c3', '#48221b'],
        safety: ['#ffcc65', '#fff0bf', '#3d2916'],
        environment: ['#6de2a6', '#daffe8', '#16382f'],
        quality: ['#79b8ff', '#dbeaff', '#152d54']
    };
    const descriptions = {
        champion: 'For verified management system contributions.',
        contributor: 'For verified contributions across multiple modules.',
        streak: 'For completing five eligible actions in a row on time.',
        safety: 'For an outstanding contribution to workplace safety.',
        environment: 'For outstanding environmental contributions.',
        quality: 'For an outstanding contribution to quality improvement.'
    };
    const bodyFont = '"CGBOD Inter UI", system-ui, sans-serif';
    const displayFont = 'Georgia, "Times New Roman", serif';
    const theme = share.dataset.posterTheme;
    const [accent, tint, base] = themes[theme] || themes.champion;
    const photo = new Image();
    const brandLogo = new Image();
    const companyLogo = new Image();
    const name = share.dataset.posterName;
    const title = share.dataset.posterTitle;
    const initials = name.trim().split(/\s+/).slice(0, 2).map(part => Array.from(part)[0]).join('').toUpperCase();
    let started = false;
    let ready = false;
    let generation = 0;
    let file = null;
    const filename = 'cgbod-' + title.toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.png';

    function circle(x, y, radius) {
        context.beginPath();
        context.arc(x, y, radius, 0, Math.PI * 2);
    }

    function drawMedal(x, y) {
        context.save();
        context.translate(x, y);
        context.fillStyle = '#8e461f';
        context.beginPath();
        context.moveTo(-29, 16);
        context.lineTo(-23, 55);
        context.lineTo(-3, 44);
        context.lineTo(23, 55);
        context.lineTo(29, 16);
        context.fill();
        const gold = context.createLinearGradient(-43, -43, 43, 43);
        gold.addColorStop(0, '#fff2b4');
        gold.addColorStop(.5, '#ffc763');
        gold.addColorStop(1, '#d68b3e');
        circle(0, 0, 43);
        context.fillStyle = gold;
        context.fill();
        circle(0, 0, 35);
        context.strokeStyle = '#9e612c';
        context.lineWidth = 2;
        context.stroke();
        context.beginPath();
        for (let point = 0; point < 10; point++) {
            const angle = point * Math.PI / 5 - Math.PI / 2;
            const distance = point % 2 === 0 ? 19 : 8;
            const method = point === 0 ? 'moveTo' : 'lineTo';
            context[method](Math.cos(angle) * distance, Math.sin(angle) * distance);
        }
        context.closePath();
        context.fillStyle = '#582e20';
        context.fill();
        context.restore();
    }

    function drawLaurels() {
        for (const direction of [-1, 1]) {
            context.save();
            context.translate(540, 331);
            context.scale(direction, 1);
            context.strokeStyle = '#edbf77';
            context.lineWidth = 3;
            context.beginPath();
            context.moveTo(106, 157);
            context.bezierCurveTo(177, 124, 211, 58, 204, -22);
            context.stroke();
            context.fillStyle = '#edbf77';
            for (let leaf = 0; leaf < 6; leaf++) {
                const angle = .92 - leaf * .19;
                const x = 207 * Math.cos(angle);
                const y = 207 * Math.sin(angle) - 16;
                context.beginPath();
                context.ellipse(x, y, 7, 20, -.6 - leaf * .08, 0, Math.PI * 2);
                context.fill();
                if (leaf < 5) {
                    context.beginPath();
                    context.ellipse(x - 18, y - 8, 6, 16, 1.2 - leaf * .12, 0, Math.PI * 2);
                    context.fill();
                }
            }
            context.restore();
        }
    }

    function drawFittedText(text, y, maxWidth, size, weight, family) {
        context.font = weight + ' ' + size + 'px ' + family;
        const width = context.measureText(text).width;
        if (width > maxWidth) {
            context.font = weight + ' ' + Math.floor(size * maxWidth / width) + 'px ' + family;
        }
        context.fillText(text, 540, y);
    }

    function drawDescription(text, center = 866) {
        const characters = Array.from(text);
        const excerpt = characters.length > 180 ? characters.slice(0, 179).join('').trimEnd() + '…' : text;
        context.font = '500 27px ' + bodyFont;
        const lines = [''];
        for (const word of excerpt.split(/\s+/)) {
            const index = lines.length - 1;
            const line = lines[index] ? lines[index] + ' ' + word : word;
            if (lines[index] && context.measureText(line).width > 805) lines.push(word);
            else lines[index] = line;
        }
        const shown = lines.slice(0, 4);
        if (lines.length > shown.length) shown[shown.length - 1] += '…';
        shown.forEach((line, index) => {
            drawFittedText(line, center + (index - (shown.length - 1) / 2) * 34, 805, 27, '500', bodyFont);
        });
    }

    function drawLogos(dark) {
        context.textBaseline = 'middle';
        if (brandLogo.naturalWidth) {
            const width = 174;
            const height = width * brandLogo.naturalHeight / brandLogo.naturalWidth;
            context.fillStyle = '#ffffff';
            context.fillRect(65, 94 - height / 2 - 8, width + 20, height + 16);
            context.drawImage(brandLogo, 75, 94 - height / 2, width, height);
        } else {
            context.textAlign = 'left';
            context.fillStyle = dark ? '#ffffff' : '#12398b';
            context.font = '700 30px ' + bodyFont;
            context.fillText('cgbod', 75, 98);
        }
        if (includeCompanyLogo?.checked && companyLogo.naturalWidth) {
            const scale = Math.min(174 / companyLogo.naturalWidth, 58 / companyLogo.naturalHeight);
            const width = companyLogo.naturalWidth * scale;
            const height = companyLogo.naturalHeight * scale;
            context.fillStyle = '#ffffff';
            context.fillRect(985 - width - 20, 94 - height / 2 - 8, width + 20, height + 16);
            context.drawImage(companyLogo, 985 - width - 10, 94 - height / 2, width, height);
        }
        context.textAlign = 'center';

    }

    function drawChampionPoster(shield) {
        const colors = {
            safety: ['#60370c', '#a56416', '#fff5dd'],
            environment: ['#07382d', '#177257', '#eaf9f1'],
            quality: ['#18316a', '#3b68b9', '#edf4ff']
        };
        const [ink, ribbon, paper] = colors[theme] || ['#092044', '#155594', '#ebf4ff'];
        const gold = context.createLinearGradient(240, 160, 820, 540);
        gold.addColorStop(0, '#aa6512');
        gold.addColorStop(.28, '#ffda74');
        gold.addColorStop(.52, '#fff1b1');
        gold.addColorStop(.76, '#e9a629');
        gold.addColorStop(1, '#af6612');
        const background = context.createLinearGradient(0, 0, 1080, 1080);
        background.addColorStop(0, paper);
        background.addColorStop(.53, '#ffffff');
        background.addColorStop(1, paper);
        context.fillStyle = background;
        context.fillRect(0, 0, 1080, 1080);
        context.strokeStyle = ribbon;
        context.lineWidth = 2;
        context.strokeRect(30, 30, 1020, 1020);

        drawLogos(false);
        if (shield) {
            context.beginPath();
            context.moveTo(540, 140);
            context.quadraticCurveTo(645, 208, 743, 216);
            context.quadraticCurveTo(782, 423, 540, 531);
            context.quadraticCurveTo(298, 423, 337, 216);
            context.quadraticCurveTo(435, 208, 540, 140);
            context.closePath();
            context.fillStyle = ink;
            context.fill();
            context.lineWidth = 15;
            context.strokeStyle = gold;
            context.stroke();
        }

        drawLaurels();
        context.fillStyle = gold;
        context.beginPath();
        context.moveTo(478, 226);
        context.lineTo(497, 272);
        context.lineTo(583, 272);
        context.lineTo(602, 226);
        context.lineTo(565, 244);
        context.lineTo(540, 198);
        context.lineTo(515, 244);
        context.closePath();
        context.fill();
        context.fillRect(498, 280, 84, 7);
        context.fillStyle = shield ? '#ffffff' : ink;
        drawFittedText('CG', 352, 220, 117, '800', bodyFont);

        context.beginPath();
        context.moveTo(186, 443);
        context.quadraticCurveTo(540, 393, 894, 443);
        context.lineTo(865, 527);
        context.quadraticCurveTo(540, 477, 215, 527);
        context.closePath();
        context.fillStyle = shield ? gold : ribbon;
        context.fill();
        context.strokeStyle = gold;
        context.lineWidth = 4;
        context.stroke();
        context.fillStyle = shield ? ink : '#ffffff';
        drawFittedText(title, 466, 554, 53, '800', bodyFont);

        const hasPhoto = includePhoto?.checked && photo.naturalWidth;
        if (hasPhoto) {
            const square = Math.min(photo.naturalWidth, photo.naturalHeight);
            context.save();
            circle(540, 606, 46);
            context.clip();
            context.drawImage(photo, (photo.naturalWidth - square) / 2, (photo.naturalHeight - square) / 2,
                square, square, 494, 560, 92, 92);
            context.restore();
            circle(540, 606, 47);
            context.strokeStyle = gold;
            context.stroke();
        } else {
            context.fillStyle = '#ac6915';
            drawFittedText('✦  ✦  ✦', 602, 200, 34, '700', bodyFont);
        }

        context.fillStyle = ink;
        drawFittedText(name, 708, 880, 76, '800', bodyFont);
        if (share.dataset.posterPeriod) {
            drawFittedText(share.dataset.posterPeriod, 771, 730, 25, '650', bodyFont);
        }
        drawDescription(announcement?.value.trim() || descriptions[theme] || descriptions.champion, 858);

        context.beginPath();
        context.moveTo(0, 976);
        context.bezierCurveTo(348, 893, 647, 1110, 1080, 931);
        context.lineTo(1080, 1080);
        context.lineTo(0, 1080);
        context.closePath();
        context.fillStyle = ink;
        context.fill();
        context.beginPath();
        context.moveTo(0, 976);
        context.bezierCurveTo(348, 893, 647, 1110, 1080, 931);
        context.strokeStyle = gold;
        context.lineWidth = 8;
        context.stroke();
        context.fillStyle = '#ffffff';
        drawFittedText('www.cgbod.com', 1041, 650, 28, '650', bodyFont);
    }

    function drawClassicPoster() {
        const background = context.createLinearGradient(0, 0, 1080, 1080);
        background.addColorStop(0, '#101123');
        background.addColorStop(.5, base);
        background.addColorStop(1, '#0c0d1b');
        context.fillStyle = background;
        context.fillRect(0, 0, 1080, 1080);

        const halo = context.createRadialGradient(530, 275, 22, 530, 275, 575);
        halo.addColorStop(0, accent + 'a0');
        halo.addColorStop(.55, accent + '28');
        halo.addColorStop(1, accent + '00');
        context.fillStyle = halo;
        context.fillRect(0, 0, 1080, 920);

        const ribbon = context.createLinearGradient(0, 1080, 1080, 0);
        ribbon.addColorStop(0, accent + '65');
        ribbon.addColorStop(.46, accent + '0c');
        ribbon.addColorStop(1, accent + '99');
        context.fillStyle = ribbon;
        context.beginPath();
        context.moveTo(0, 915);
        context.bezierCurveTo(150, 635, 178, 765, 365, 625);
        context.bezierCurveTo(685, 407, 848, 345, 1080, 178);
        context.lineTo(1080, 0);
        context.bezierCurveTo(824, 272, 613, 350, 322, 585);
        context.bezierCurveTo(151, 725, 98, 641, 0, 755);
        context.closePath();
        context.fill();

        context.lineWidth = 1.5;
        context.strokeStyle = accent + '62';
        context.strokeRect(35, 35, 1010, 1010);
        context.strokeStyle = '#f0c981';
        context.lineWidth = 4;
        context.beginPath();
        context.moveTo(35, 133);
        context.lineTo(35, 35);
        context.lineTo(133, 35);
        context.moveTo(947, 1045);
        context.lineTo(1045, 1045);
        context.lineTo(1045, 947);
        context.stroke();

        for (const [x, y, size] of [[258, 205, 10], [813, 199, 11], [167, 365, 6], [921, 385, 7], [318, 471, 5], [767, 477, 5]]) {
            context.fillStyle = '#ffe0a2';
            context.beginPath();
            context.moveTo(x, y - size);
            context.lineTo(x + size / 3, y - size / 3);
            context.lineTo(x + size, y);
            context.lineTo(x + size / 3, y + size / 3);
            context.lineTo(x, y + size);
            context.lineTo(x - size / 3, y + size / 3);
            context.lineTo(x - size, y);
            context.lineTo(x - size / 3, y - size / 3);
            context.fill();
        }

        drawLogos(true);

        circle(540, 339, 155);
        context.fillStyle = accent + '28';
        context.fill();
        circle(540, 339, 145);
        context.strokeStyle = accent;
        context.lineWidth = 3;
        context.stroke();
        context.save();
        circle(540, 339, 132);
        context.clip();
        if (includePhoto?.checked && photo.complete && photo.naturalWidth) {
            const square = Math.min(photo.naturalWidth, photo.naturalHeight);
            context.drawImage(photo, (photo.naturalWidth - square) / 2, (photo.naturalHeight - square) / 2, square, square, 408, 207, 264, 264);
        } else {
            const monogram = context.createLinearGradient(408, 207, 672, 471);
            monogram.addColorStop(0, tint);
            monogram.addColorStop(1, accent);
            context.fillStyle = monogram;
            context.fillRect(408, 207, 264, 264);
            context.fillStyle = base;
            context.font = '700 108px ' + displayFont;
            context.fillText(initials, 540, 348);
        }
        context.restore();
        drawLaurels();
        drawMedal(645, 433);

        if (share.dataset.posterPeriod) {
            context.fillStyle = '#ffe0a2';
            context.font = '650 28px ' + bodyFont;
            context.fillText(share.dataset.posterPeriod, 540, 550);
        }

        context.fillStyle = '#ffffff';
        drawFittedText(title, 630, 900, 92, '700', displayFont);

        context.fillStyle = '#edbf77';
        context.fillRect(504, 698, 72, 2);
        context.fillStyle = tint;
        drawFittedText(name, 755, 850, 53, '650', bodyFont);

        context.fillStyle = '#f4efff';
        drawDescription(announcement?.value.trim() || descriptions[theme] || descriptions.champion);

        context.fillStyle = tint;
        context.font = '600 25px ' + bodyFont;
        context.fillText('cgbod.com', 540, 979);

    }

    function draw() {
        if (design && design.value !== 'classic') {
            drawChampionPoster(design.value === 'shield');
        } else {
            drawClassicPoster();
        }
        const current = ++generation;
        file = null;
        download.disabled = true;
        onFileChange(null);
        canvas.toBlob(blob => {
            if (!blob || current !== generation) return;
            file = new File([blob], filename, {type: 'image/png'});
            download.disabled = false;
            onFileChange(file);
        }, 'image/png');
    }

    function loadImage(image, source) {
        if (!source) return Promise.resolve();
        const url = new URL(source, location.href);
        const inlineImage = /^data:image\/(png|jpeg);base64,/i.test(source);
        if (!inlineImage && url.origin !== location.origin) return Promise.resolve();
        return new Promise(resolve => {
            image.addEventListener('load', resolve, {once: true});
            image.addEventListener('error', resolve, {once: true});
            image.src = url.href;
        });
    }

    async function prepare() {
        if (!share.open || started) return;
        started = true;
        await Promise.all([
            loadImage(brandLogo, branding.posterBrandLogo || share.dataset.posterBrandLogo),
            loadImage(photo, share.dataset.posterPhoto),
            loadImage(companyLogo, branding.posterCompanyLogo || share.dataset.posterCompanyLogo),
            document.fonts?.load('650 32px "CGBOD Inter UI"').catch(() => {})
        ]);
        ready = true;
        draw();
    }

    function redraw() {
        if (ready) draw();
    }

    function downloadPoster() {
        if (!file) return false;
        const url = URL.createObjectURL(file);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        return true;
    }

    share.addEventListener('toggle', prepare);
    prepare();
    design?.addEventListener('change', redraw);
    includePhoto?.addEventListener('change', redraw);
    includeCompanyLogo?.addEventListener('change', redraw);
    announcement?.addEventListener('input', redraw);
    download.addEventListener('click', downloadPoster);
    return {download: downloadPoster};
}

function bindAchievementSharing(share) {
    const preview = share.querySelector('[data-achievement-text]');
    const copy = share.querySelector('[data-achievement-copy]');
    const linkedin = share.querySelector('[data-achievement-linkedin]');
    const status = share.querySelector('[data-achievement-status]');
    const deviceShare = share.querySelector('[data-achievement-device-share]');
    let file;
    const review = share.querySelector('[data-linkedin-review]');
    const updateReview = () => {
        if (review) review.disabled = !file || !preview.value.trim();
    };
    const poster = bindAchievementPoster(share, next => {
        file = next;
        deviceShare.hidden = !next || !navigator.canShare?.({files: [next]});
        updateReview();
    });

    deviceShare.addEventListener('click', async () => {
        if (!file) return;
        try {
            await navigator.share({
                files: [file],
                title: share.dataset.posterTitle,
                text: preview.value.trim()
            });
            status.textContent = 'The shared poster includes your announcement. Your app may omit the separate caption.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = 'This device could not share the file. Download the poster and copy the announcement instead.';
            }
        }
    });

    preview.addEventListener('input', () => {
        status.textContent = '';
        copy.disabled = !preview.value.trim();
        updateReview();
    });
    if (review) bindLinkedinPublishing(share, preview, status, review, () => file);

    async function copyAnnouncement() {
        const announcement = preview.value.trim();
        if (!announcement) {
            status.textContent = 'Enter an announcement to copy first.';
            return false;
        }
        try {
            await navigator.clipboard.writeText(announcement);
            status.textContent = 'Announcement copied. Paste it into your post.';
            return true;
        } catch (error) {
            preview.focus();
            preview.select();
            status.textContent = 'The announcement is selected. Use your device’s copy command.';
            return false;
        }
    }

    copy.addEventListener('click', copyAnnouncement);
    linkedin.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!preview.value.trim()) {
            copyAnnouncement();
            return;
        }
        const copying = copyAnnouncement();
        const tab = window.open('about:blank', '_blank');
        if (tab) tab.opener = null;
        copying.then(copied => {
            if (!copied) {
                tab?.close();
                const fallback = linkedin.cloneNode(false);
                fallback.textContent = 'Open LinkedIn after copying';
                status.append(' ', fallback, '. Use Download poster to get the image.');
                return;
            }
            const downloaded = poster.download();
            status.textContent = downloaded
                ? 'Caption copied and poster download started. In LinkedIn, paste the caption, then choose Add media to attach the PNG.'
                : 'Caption copied. Use Download poster, then attach the PNG in LinkedIn.';
            if (tab) {
                tab.location.href = linkedin.href;
            } else {
                const fallback = linkedin.cloneNode(false);
                fallback.textContent = 'Open LinkedIn';
                status.append(' ', fallback);
            }
        });
    });
}

function bindLinkedinPublishing(share, preview, status, review, getPoster) {
    const confirmation = share.querySelector('[data-linkedin-confirmation]');
    const audience = share.querySelector('[data-linkedin-audience]');
    const publish = share.querySelector('[data-linkedin-publish]');
    const cancel = share.querySelector('[data-linkedin-cancel]');
    const includePhoto = share.querySelector('[data-achievement-photo]');
    const includeCompanyLogo = share.querySelector('[data-achievement-company-logo]');
    const design = share.querySelector('[data-achievement-design]');
    let draft;

    function returnToEditing() {
        draft = null;
        confirmation.hidden = true;
        review.hidden = false;
        preview.readOnly = false;
        if (design) design.disabled = false;
        if (includePhoto) includePhoto.disabled = false;
        if (includeCompanyLogo) includeCompanyLogo.disabled = false;
        review.focus();
    }

    review.addEventListener('click', () => {
        const file = getPoster();
        const caption = preview.value.trim();
        if (!file || !caption) return;
        draft = {file, caption, attempt: crypto.randomUUID()};
        preview.readOnly = true;
        if (design) design.disabled = true;
        if (includePhoto) includePhoto.disabled = true;
        if (includeCompanyLogo) includeCompanyLogo.disabled = true;
        review.hidden = true;
        confirmation.hidden = false;
        status.textContent = '';
        audience.focus();
    });
    cancel.addEventListener('click', returnToEditing);
    publish.addEventListener('click', async () => {
        if (!draft || publish.disabled) return;
        publish.disabled = cancel.disabled = audience.disabled = true;
        const body = new FormData();
        body.append('poster', draft.file);
        body.append('caption', draft.caption);
        body.append('visibility', audience.value);
        body.append('attempt', draft.attempt);
        body.append('confirmed', '1');
        status.textContent = 'Publishing poster and caption to LinkedIn…';
        try {
            const response = await fetch(publish.dataset.linkedinPublish, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body
            });
            const result = await response.json();
            if (response.ok && result.status === 'published') {
                confirmation.hidden = true;
                status.textContent = result.message;
            } else if (result.status === 'failed' || response.status === 422 || [401, 403, 419].includes(response.status)) {
                returnToEditing();
                status.textContent = result.message || 'LinkedIn could not publish this post.';
                publish.disabled = cancel.disabled = audience.disabled = false;
            } else {
                throw new Error();
            }
        } catch (error) {
            confirmation.hidden = true;
            status.textContent = 'Publication could not be confirmed. Check your LinkedIn activity before submitting again.';
        }
    });
}

function initializeAchievementSharing() {
    document.querySelectorAll('[data-achievement-share]').forEach(bindAchievementSharing);
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeAchievementSharing);
else initializeAchievementSharing();
