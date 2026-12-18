/**
 * The share button on place pages, the button that copies a place's embed
 * code, and the button that loads the rest of the overflows table. On a touch screen with a share sheet the button
 * shares the page; elsewhere (most desktops) it copies the link.
 */
export function initShareControls(): void {
    const canShare = typeof navigator.share === 'function' && window.matchMedia('(pointer: coarse)').matches;

    document.querySelectorAll<HTMLElement>('[data-copy-link]').forEach((button) => {
        const label = button.querySelector<HTMLElement>('[data-copy-link-label]');
        const url = button.dataset.copyLink;
        const restingLabel = canShare ? 'Share' : 'Copy link';

        if (!label || !url) {
            return;
        }

        if (canShare) {
            label.textContent = restingLabel;
            button.setAttribute('aria-label', `Share ${button.dataset.shareTitle}`);
            button.querySelector('[data-copy-link-icon]')?.setAttribute('hidden', '');
            button.querySelector('[data-share-icon]')?.removeAttribute('hidden');
        }

        button.addEventListener('click', async () => {
            if (canShare) {
                try {
                    await navigator.share({ title: document.title, url });
                } catch {
                    // Closing the share sheet rejects too; there is nothing to report.
                }

                return;
            }

            try {
                await navigator.clipboard.writeText(url);
                label.textContent = 'Link copied';
            } catch {
                label.textContent = 'Copy failed';
            }

            setTimeout(() => { label.textContent = restingLabel; }, 2000);
        });
    });

    // Copies the embed code beside it (components/embed-snippet). Shown only here, as it does nothing without script.
    document.querySelectorAll<HTMLElement>('[data-copy-text]').forEach((button) => {
        const label = button.querySelector<HTMLElement>('[data-copy-text-label]');
        const source = document.getElementById(button.dataset.copyText ?? '');

        if (!label || !(source instanceof HTMLTextAreaElement)) {
            return;
        }

        const restingLabel = label.textContent;
        button.hidden = false;

        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(source.value);
                label.textContent = 'Code copied';
            } catch {
                source.select();
                label.textContent = /Mac|iPhone|iPad/.test(navigator.platform) ? 'Press Cmd+C to copy' : 'Press Ctrl+C to copy';
            }

            setTimeout(() => { label.textContent = restingLabel; }, 2000);
        });
    });

    // The Dark and Slim switches beside it: each adds its parameter to the image's address, in the preview and the code.
    document.querySelectorAll<HTMLTextAreaElement>('textarea[data-embed-template]').forEach((code) => {
        const section = code.closest('section');
        const preview = section?.querySelector<HTMLImageElement>('[data-embed-preview]');
        const switches = [...(section?.querySelectorAll<HTMLInputElement>('[data-embed-option]') ?? [])];
        const { embedTemplate, embedImage, embedHeight, embedStripHeight } = code.dataset;

        if (!preview || !embedTemplate || !embedImage || !embedHeight || !embedStripHeight) {
            return;
        }

        const update = (): void => {
            const options = switches.filter((option) => option.checked).map((option) => option.dataset.embedOption ?? '');
            const src = options.length === 0 ? embedImage : `${embedImage}?${options.join('&')}`;
            const height = options.includes('size=strip') ? embedStripHeight : embedHeight;

            preview.src = src;
            preview.height = Number(height);
            code.value = embedTemplate.replace('{src}', () => src.replace(/&/g, '&amp;')).replace('{height}', () => height);
        };

        switches.forEach((option) => {
            const label = option.closest('label');

            if (label) {
                label.hidden = false;
            }

            option.addEventListener('change', update);
        });

        // A reloaded page can keep the switches as they were left.
        update();
    });

    document.querySelectorAll<HTMLElement>('[data-more-monitors]').forEach((control) => {
        const button = control.querySelector<HTMLButtonElement>('[data-more-monitors-button]');
        const loading = control.querySelector<HTMLElement>('[data-more-monitors-loading]');
        const rows = control.closest('section')?.querySelector<HTMLElement>('[data-monitor-rows]');
        const moreUrl = control.dataset.moreMonitors;

        if (!button || !loading || !rows || !moreUrl) {
            return;
        }

        button.addEventListener('click', async () => {
            button.hidden = true;
            loading.hidden = false;

            try {
                const response = await fetch(moreUrl, { headers: { Accept: 'text/html' } });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                rows.insertAdjacentHTML('beforeend', await response.text());
                control.remove();
            } catch {
                loading.hidden = true;
                button.hidden = false;
                button.textContent = 'Could not load them, try again';
            }
        });
    });
}
