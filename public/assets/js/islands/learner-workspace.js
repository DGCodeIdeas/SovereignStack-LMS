import { createSpaApiClient, SpaApiError } from '../spa-api.js';

const ICONS = {
    info: '\uE88E',
    success: '\uF0BE',
    warning: '\uF083',
    error: '\uF8B6',
};

function rootElement() {
    return document.querySelector('[data-learner-workspace]');
}

if (rootElement()) {
    initWorkspace(rootElement());
}

function initWorkspace(root) {
    const apiBase = root.dataset.apiBase ?? '';
    const csrfToken = root.dataset.csrfToken ?? '';
    const panels = new Map();
    const links = new Map();
    const positions = new Map();
    let selectedLessonId = root.dataset.selectedLesson ?? '';
    let state = null;

    root.querySelectorAll('[data-lesson-panel]').forEach((panel) => {
        const lessonId = panel.dataset.lessonPanel;
        if (lessonId) {
            panels.set(lessonId, panel);
        }
    });

    root.querySelectorAll('[data-lesson-link]').forEach((link) => {
        const lessonId = link.dataset.lessonLink;
        if (lessonId) {
            links.set(lessonId, link);
        }
    });

    if (!panels.has(selectedLessonId)) {
        selectedLessonId = panels.keys().next().value ?? '';
    }

    const banner = root.querySelector('[data-workspace-banner]');
    const bannerBody = root.querySelector('[data-workspace-banner-body]');
    const bannerIcon = root.querySelector('[data-workspace-banner-icon]');
    const reloadButton = root.querySelector('[data-workspace-reload]');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const client = createSpaApiClient({
        baseUrl: apiBase,
        csrfToken,
        onUnauthorized() {
            state = null;
            window.location.replace('/login');
        },
    });

    function setText(selector, value) {
        root.querySelectorAll(selector).forEach((element) => {
            element.textContent = value;
        });
    }

    function showBanner(kind, message, showReload = false) {
        if (!(banner instanceof HTMLElement) || !(bannerBody instanceof HTMLElement) || !(bannerIcon instanceof HTMLElement)) {
            return;
        }
        const isAlert = kind === 'error' || kind === 'warning' || kind === 'danger';
        banner.className = `m3-banner m3-banner--${kind}`;
        banner.setAttribute('role', isAlert ? 'alert' : 'status');
        bannerBody.textContent = message;
        bannerIcon.textContent = ICONS[kind] ?? ICONS.info;
        if (reloadButton instanceof HTMLElement) {
            reloadButton.hidden = !showReload;
        }
        banner.hidden = false;
    }

    function hideBanner() {
        if (banner instanceof HTMLElement) {
            banner.hidden = true;
        }
    }

    function setSanitizedHtml(element, html) {
        if (!html) {
            renderEmptyContent(element);
            return;
        }
        const documentFragment = new DOMParser().parseFromString(html, 'text/html');
        element.replaceChildren(...documentFragment.body.childNodes);
    }

    function renderEmptyContent(element) {
        const fallback = document.createElement('p');
        fallback.className = 'm3-supporting-text';
        fallback.textContent = 'No content has been published for this lesson yet.';
        element.replaceChildren(fallback);
    }

    function selectLesson(lessonId, { focus = false, pushHistory = false, restoreScroll = true } = {}) {
        if (!panels.has(lessonId)) {
            return;
        }

        const previous = selectedLessonId;
        if (restoreScroll && previous && previous !== lessonId) {
            positions.set(previous, window.scrollY);
        }

        selectedLessonId = lessonId;
        root.dataset.selectedLesson = lessonId;

        panels.forEach((panel, id) => {
            panel.hidden = id !== lessonId;
        });
        links.forEach((link, id) => {
            if (id === lessonId) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        const panel = panels.get(lessonId);
        if (!(panel instanceof HTMLElement)) {
            return;
        }

        if (pushHistory) {
            const link = links.get(lessonId);
            if (link instanceof HTMLAnchorElement) {
                window.history.pushState({ lessonId }, '', link.href);
            }
        }

        if (focus) {
            const heading = panel.querySelector('[data-lesson-title]');
            if (heading instanceof HTMLElement) {
                heading.focus({ preventScroll: true });
            }
        }

        if (restoreScroll) {
            const saved = positions.get(lessonId);
            if (saved !== undefined) {
                window.scrollTo({ top: saved, behavior: 'auto' });
            } else if (focus) {
                panel.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' });
            }
        }
    }

    function applyWorkspace(workspace) {
        if (!workspace || typeof workspace !== 'object') {
            return;
        }
        state = workspace;
        const enrollment = workspace.enrollment ?? {};
        const enrollmentStatus = typeof enrollment.status === 'string' ? enrollment.status : 'active';

        root.dataset.enrollmentStatus = enrollmentStatus;
        setText('[data-enrollment-status-label]', enrollmentStatus);
        setText('[data-enrollment-status-text]', enrollmentStatus);
        setText('[data-enrollment-completed-at]', enrollment.completedAt ?? '—');
        setText('[data-enrollment-cancelled-at]', enrollment.cancelledAt ?? '—');

        const completionChip = root.querySelector('[data-completion-chip]');
        if (completionChip instanceof HTMLElement) {
            if (enrollment.completion && typeof enrollment.completion.completedAt === 'string') {
                completionChip.textContent = `Course completion recorded at ${enrollment.completion.completedAt}`;
                completionChip.hidden = false;
            } else {
                completionChip.textContent = '';
                completionChip.hidden = true;
            }
        }

        const actions = root.querySelector('[data-enrollment-actions]');
        if (actions instanceof HTMLElement) {
            actions.hidden = enrollmentStatus !== 'active';
        }

        const modules = Array.isArray(workspace.modules) ? workspace.modules : [];
        let totalLessons = 0;
        let completedLessons = 0;

        modules.forEach((module) => {
            if (!module || typeof module.id !== 'string') {
                return;
            }
            const moduleStatus = root.querySelector(`[data-module-status="${module.id}"]`);
            if (moduleStatus instanceof HTMLElement) {
                moduleStatus.textContent = `Status: ${typeof module.status === 'string' ? module.status : 'not_started'}`;
            }

            const lessons = Array.isArray(module.lessons) ? module.lessons : [];
            lessons.forEach((lesson) => {
                if (!lesson || typeof lesson.id !== 'string') {
                    return;
                }
                totalLessons += 1;
                const lessonStatus = typeof lesson.status === 'string' ? lesson.status : 'not_started';
                if (lessonStatus === 'completed') {
                    completedLessons += 1;
                }

                root.querySelectorAll(`[data-lesson-status-chip="${lesson.id}"]`).forEach((chip) => {
                    chip.textContent = lessonStatus;
                });

                const panel = panels.get(lesson.id);
                if (!(panel instanceof HTMLElement)) {
                    return;
                }

                const title = panel.querySelector('[data-lesson-title]');
                if (title instanceof HTMLElement && typeof lesson.title === 'string') {
                    title.textContent = lesson.title;
                }

                const content = panel.querySelector('[data-lesson-content]');
                if (content instanceof HTMLElement && typeof lesson.contentHtml === 'string') {
                    setSanitizedHtml(content, lesson.contentHtml);
                }

                const progressActions = panel.querySelector('[data-progress-actions]');
                if (progressActions instanceof HTMLElement) {
                    progressActions.hidden = enrollmentStatus !== 'active';
                }
            });
        });

        setText('[data-progress-summary]', `${completedLessons} of ${totalLessons} lessons completed`);
    }

    function setFormBusy(form, busy) {
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
        form.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
    }

    function handleError(error) {
        if (error instanceof SpaApiError) {
            if (error.status === 401) {
                return;
            }
            if (error.status === 409) {
                showBanner(
                    'warning',
                    'This enrollment changed while you were working. Reload the latest progress before trying again.',
                    true,
                );
                return;
            }
            showBanner('error', error.message, error.status === 0);
            return;
        }
        showBanner('error', 'Something went wrong. Please try again.', true);
    }

    async function loadWorkspace() {
        try {
            const workspace = await client.get('');
            applyWorkspace(workspace);
            hideBanner();
            selectLesson(selectedLessonId, { restoreScroll: false });
        } catch (error) {
            handleError(error);
        }
    }

    root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const link = target.closest('[data-lesson-link]');
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }
        const lessonId = link.dataset.lessonLink;
        if (!lessonId || !panels.has(lessonId)) {
            return;
        }
        event.preventDefault();
        selectLesson(lessonId, { focus: true, pushHistory: true });
    });

    window.addEventListener('popstate', () => {
        const requested = new URL(window.location.href).searchParams.get('lesson');
        if (requested && panels.has(requested)) {
            selectLesson(requested, { restoreScroll: false });
        }
    });

    root.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.matches('[data-progress-form]')) {
            event.preventDefault();
            const panel = form.closest('[data-lesson-panel]');
            const lessonId = panel instanceof HTMLElement ? panel.dataset.lessonPanel : null;
            const status = form.dataset.progressForm;
            if (!lessonId || !status) {
                return;
            }
            hideBanner();
            setFormBusy(form, true);
            try {
                const workspace = await client.post(`/lessons/${encodeURIComponent(lessonId)}/progress`, { status });
                applyWorkspace(workspace);
                showBanner('success', typeof workspace.message === 'string' ? workspace.message : 'Lesson progress saved.');
                selectLesson(selectedLessonId, { restoreScroll: false });
                const heading = panel.querySelector('[data-lesson-title]');
                if (heading instanceof HTMLElement) {
                    heading.focus({ preventScroll: true });
                }
            } catch (error) {
                handleError(error);
            } finally {
                setFormBusy(form, false);
            }
            return;
        }

        if (form.matches('[data-complete-form]')) {
            event.preventDefault();
            hideBanner();
            setFormBusy(form, true);
            try {
                const workspace = await client.post('/complete', {});
                applyWorkspace(workspace);
                showBanner('success', typeof workspace.message === 'string' ? workspace.message : 'Course completed.');
            } catch (error) {
                handleError(error);
            } finally {
                setFormBusy(form, false);
            }
            return;
        }

        if (form.matches('[data-cancel-form]')) {
            event.preventDefault();
            hideBanner();
            setFormBusy(form, true);
            try {
                const workspace = await client.post('/cancel', {});
                applyWorkspace(workspace);
                showBanner('success', typeof workspace.message === 'string' ? workspace.message : 'Enrollment cancelled.');
            } catch (error) {
                handleError(error);
            } finally {
                setFormBusy(form, false);
            }
        }
    });

    if (reloadButton instanceof HTMLButtonElement) {
        reloadButton.addEventListener('click', () => {
            hideBanner();
            loadWorkspace();
        });
    }

    window.addEventListener('pagehide', () => {
        state = null;
    });

    selectLesson(selectedLessonId, { restoreScroll: false });
    loadWorkspace();
}
