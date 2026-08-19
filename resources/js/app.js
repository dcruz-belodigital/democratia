import Alpine from 'alpinejs';

/**
 * Every component reads its configuration from `data-*` attributes so no
 * translated copy or application state is duplicated inside this file.
 *
 * A component that reaches into its own markup uses `$root`, never `$el`. The two
 * are the same element during `init()` and differ everywhere else: when a method is
 * called from an expression on a descendant — `x-on:click="refresh()"` on a button,
 * `x-on:change="recount()"` on a checkbox — Alpine binds `$el` to *that* element.
 * A lookup rooted at `$el` then searches inside a button and finds nothing, which
 * fails silently: the handler runs, the query is empty, and nothing happens.
 */

/**
 * Ranking ballot.
 *
 * The per-row `<select>` elements are the authoritative inputs: the ballot can
 * be completed with the keyboard alone, and it still submits correctly with
 * JavaScript disabled. Dragging and the up/down buttons simply rewrite those
 * selects and then reorder the rows to match.
 */
Alpine.data('rankingBallot', () => ({
    dragFrom: null,

    init() {
        this.sortRows();
    },

    rows() {
        return Array.from(this.$root.querySelectorAll('[data-ranking-row]'));
    },

    selectIn(row) {
        return row.querySelector('[data-ranking-position]');
    },

    positionOf(row) {
        return Number(this.selectIn(row).value);
    },

    /** Places the rows in the order their selected positions describe. */
    sortRows() {
        const list = this.$root.querySelector('[data-ranking-list]');
        const ordered = this.rows().sort((a, b) => this.positionOf(a) - this.positionOf(b));

        ordered.forEach((row) => list.appendChild(row));
        this.refreshLabels();
    },

    refreshLabels() {
        this.rows().forEach((row) => {
            const badge = row.querySelector('[data-ranking-badge]');

            if (badge) {
                badge.textContent = String(this.positionOf(row));
            }
        });
    },

    /** Swaps a row with its neighbour, keeping every position unique. */
    move(event, offset) {
        const row = event.target.closest('[data-ranking-row]');
        const position = this.positionOf(row);
        const target = position + offset;
        const neighbour = this.rows().find((candidate) => this.positionOf(candidate) === target);

        if (!neighbour) {
            return;
        }

        this.selectIn(neighbour).value = String(position);
        this.selectIn(row).value = String(target);

        this.sortRows();
        this.focusRowControl(row, offset);
    },

    focusRowControl(row, offset) {
        const selector = offset < 0 ? '[data-ranking-up]' : '[data-ranking-down]';
        const button = row.querySelector(selector);

        if (button && !button.disabled) {
            button.focus();
        } else {
            this.selectIn(row).focus();
        }
    },

    /** Called when a select is changed directly: renumber to stay a permutation. */
    reposition(event) {
        const row = event.target.closest('[data-ranking-row]');
        const desired = Number(event.target.value);
        const others = this.rows().filter((candidate) => candidate !== row);

        others.sort((a, b) => this.positionOf(a) - this.positionOf(b));
        others.splice(desired - 1, 0, row);
        others.forEach((candidate, index) => {
            this.selectIn(candidate).value = String(index + 1);
        });

        this.sortRows();
    },

    onDragStart(event) {
        const row = event.target.closest('[data-ranking-row]');

        this.dragFrom = this.positionOf(row);
        row.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(this.dragFrom));
    },

    onDragOver(event) {
        event.preventDefault();
        event.target.closest('[data-ranking-row]')?.classList.add('is-drop-target');
    },

    onDragLeave(event) {
        event.target.closest('[data-ranking-row]')?.classList.remove('is-drop-target');
    },

    onDrop(event) {
        event.preventDefault();

        const row = event.target.closest('[data-ranking-row]');

        row?.classList.remove('is-drop-target');

        if (this.dragFrom === null || !row) {
            return;
        }

        const moving = this.rows().find((candidate) => this.positionOf(candidate) === this.dragFrom);

        if (moving && moving !== row) {
            this.selectIn(moving).value = this.selectIn(row).value;
            this.reposition({ target: this.selectIn(moving) });
        }

        this.dragFrom = null;
    },

    onDragEnd() {
        this.rows().forEach((row) => row.classList.remove('is-dragging', 'is-drop-target'));
        this.dragFrom = null;
    },
}));

/**
 * Approval ballot. Purely a courtesy: the selection limit is enforced again on
 * the server, which never trusts a disabled input.
 */
Alpine.data('approvalBallot', () => ({
    max: 1,
    selected: 0,
    countTemplate: '',

    init() {
        this.max = Number(this.$root.dataset.max || 1);
        this.countTemplate = this.$root.dataset.countLabel || '';
        this.recount();
    },

    recount() {
        this.selected = this.boxes().filter((box) => box.checked).length;
    },

    /** Fills the translated sentence rendered by the server. */
    get countLabel() {
        return this.countTemplate.replace('%count%', String(this.selected));
    },

    boxes() {
        return Array.from(this.$root.querySelectorAll('[data-approval-option]'));
    },

    get atLimit() {
        return this.selected >= this.max;
    },

    disabledFor(box) {
        return this.atLimit && !box.checked;
    },
}));

/** Live countdown to the next phase change. */
Alpine.data('countdown', () => ({
    remaining: '',
    finished: false,
    timer: null,

    init() {
        this.deadline = Date.parse(this.$root.dataset.deadline);
        this.labels = {
            day: this.$root.dataset.labelDay,
            hour: this.$root.dataset.labelHour,
            minute: this.$root.dataset.labelMinute,
            second: this.$root.dataset.labelSecond,
            elapsed: this.$root.dataset.labelElapsed,
        };

        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    tick() {
        const distance = this.deadline - Date.now();

        if (Number.isNaN(distance) || distance <= 0) {
            this.finished = true;
            this.remaining = this.labels.elapsed;
            clearInterval(this.timer);

            return;
        }

        const seconds = Math.floor(distance / 1000);
        const parts = [
            [Math.floor(seconds / 86400), this.labels.day],
            [Math.floor((seconds % 86400) / 3600), this.labels.hour],
            [Math.floor((seconds % 3600) / 60), this.labels.minute],
        ];

        if (seconds < 3600) {
            parts.push([seconds % 60, this.labels.second]);
        }

        this.remaining = parts
            .filter(([value], index) => value > 0 || index === parts.length - 1)
            .map(([value, label]) => `${value}${label}`)
            .join(' ');
    },
}));

/** Copies the participant link to the clipboard. */
Alpine.data('copyToClipboard', () => ({
    copied: false,

    async copy() {
        const value = this.$root.dataset.value;

        try {
            await navigator.clipboard.writeText(value);
        } catch {
            const field = this.$root.querySelector('[data-copy-source]');

            field?.select();
            document.execCommand('copy');
        }

        this.copied = true;
        setTimeout(() => {
            this.copied = false;
        }, 2500);
    },
}));

/**
 * Confirmation for destructive submissions. Uses a native `<dialog>` so focus
 * trapping, Escape and the backdrop come from the platform.
 */
Alpine.data('confirmable', () => ({
    open() {
        this.$refs.dialog.showModal();
    },

    close() {
        this.$refs.dialog.close();
    },

    proceed() {
        this.$refs.dialog.close();
        this.$refs.form.requestSubmit();
    },
}));

/**
 * The consequences of a poll settings change, shown between the owner pressing save
 * and anything being written.
 *
 * The dialog arrives from the server already `open`, so the panel is readable
 * without any script at all. Here it is closed and reopened as a modal, which is
 * the only way to get focus trapping, Escape and an inert background — and the
 * reason the two states are styled apart in the template.
 */
Alpine.data('pollUpdateConfirmation', () => ({
    init() {
        const dialog = this.$refs.dialog;

        if (!dialog) {
            return;
        }

        // showModal() throws on a dialog that is already open, and this one is.
        dialog.close();
        dialog.showModal();
    },

    close() {
        this.$refs.dialog?.close();
    },
}));

/**
 * The daily reward prompt shown once after signing in.
 *
 * Opened from the component's `x-init` rather than by a click, which is the one case
 * where a dialog appearing unasked is the intent. `showModal()` gives focus trapping,
 * Escape and an inert background from the platform.
 *
 * Dismissing is not a decision that needs remembering: the prompt is already once per
 * sign-in, because the session flag is removed as it renders.
 */
Alpine.data('dailyRewardPrompt', () => ({
    open() {
        // Guarded: a dialog already open throws on a second showModal().
        if (!this.$refs.dialog?.open) {
            this.$refs.dialog?.showModal();
        }
    },

    close() {
        this.$refs.dialog?.close();
    },
}));

/**
 * A pop-up menu that manages its own focus.
 *
 * Opening moves focus to the first row so the keyboard lands inside the panel;
 * closing puts focus back on the trigger, which is what stops a reader who
 * pressed Escape from being dropped at the top of the document. Focus is not
 * trapped: the template closes the menu when focus leaves it, so Tab walks out
 * of the panel into the rest of the page.
 */
Alpine.data('menu', () => ({
    open: false,

    toggle() {
        this.open ? this.close() : this.show();
    },

    show() {
        this.open = true;

        this.$nextTick(() => {
            const first = this.$refs.panel?.querySelector(
                'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
            );

            first?.focus();
        });
    },

    close() {
        if (!this.open) {
            return;
        }

        this.open = false;
        this.$refs.trigger?.focus();
    },
}));

/**
 * A block of poll information that can be re-fetched on demand.
 *
 * Democratia has no live updates, and this does not add any: there is no interval,
 * no reconnect, no background work. A person presses a button, the region asks the
 * server for its own markup again, and it stops.
 *
 * Fetching HTML rather than JSON is the important choice. The server decides which
 * actions a viewer may take, and those decisions move with the poll's status — so
 * replacing the region wholesale is what stops a refreshed status appearing beside
 * a stale button. The response comes from our own authorized endpoint, which
 * re-runs every policy check.
 *
 * Every translated string arrives through `data-*` attributes, so no copy lives in
 * this file.
 */
Alpine.data('refreshRegion', () => ({
    busy: false,
    failed: false,
    error: '',

    init() {
        this.error = this.$root.dataset.error || '';
    },

    /**
     * Sends the icon round once, however recently it last went.
     *
     * Done by hand rather than through `x-bind:class`, because restarting a CSS animation
     * needs the element to *observe* the class leaving. Alpine flushes reactive effects on
     * a scheduler, so setting a flag false and true again never reaches the DOM as two
     * states — the animation is not considered new and a second press does nothing.
     *
     * Reading layout between the two calls is what forces that observation. It is not a
     * timer: a frame-based version would stall exactly when frames do, so a reader who
     * pressed refresh and switched tabs would come back to an icon that had never turned.
     *
     * Whether the motion happens at all stays in CSS — `motion-safe` on the class and the
     * reduced-motion rule at the foot of app.css — so the preference is honoured in one
     * place rather than two. The class name is carried on the element so the stylesheet
     * and this file cannot disagree about it, and so Tailwind sees it in the template.
     */
    turn() {
        const icon = this.$root.querySelector('[data-refresh-icon]');
        const turnClass = icon?.dataset.turnClass;

        if (!icon || !turnClass) {
            return;
        }

        icon.classList.remove(turnClass);
        icon.getBoundingClientRect();
        icon.classList.add(turnClass);
    },

    async refresh() {
        if (this.busy) {
            return;
        }

        this.turn();

        this.busy = true;
        this.failed = false;

        try {
            const response = await fetch(this.$root.dataset.url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                // Stated rather than relied on as a default: without the session cookie
                // every one of these endpoints answers 403, and the failure would look
                // like a bug in the fragment rather than a missing credential.
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`${response.status} ${response.statusText}`);
            }

            // Replacing innerHTML discards the old subtree, so any Alpine component
            // inside the region is torn down and re-initialised from the new markup.
            this.$refs.content.innerHTML = await response.text();
        } catch (reason) {
            // A failed refresh leaves the last good markup in place. Showing stale
            // information with an error beside it beats blanking the region.
            this.failed = true;

            // The reason goes to the console, not on screen. A reader cannot act on
            // "403" — but swallowing it entirely, as this used to, makes a real failure
            // impossible to diagnose from a screenshot.
            console.error('[refresh]', this.$root.dataset.url, reason);
        } finally {
            this.busy = false;
        }
    },
}));

/**
 * One temporary on-screen notification.
 *
 * Dismisses itself after five seconds, and pauses that countdown while the card is
 * hovered or contains focus — somebody reading a card, or tabbing to its link,
 * should not have it vanish mid-sentence.
 *
 * The countdown running out and the reader pressing close are deliberately two
 * different methods. They were one, and the close button did nothing as a result:
 * reaching the button means the pointer is over the card, so `held` is true by the
 * time the click lands, and a single guarded method refused the very press that was
 * asking for the card to go. Holding may cancel a timer; it may never cancel a
 * decision the reader made.
 *
 * Nothing here builds a sentence: the text was rendered and translated by the
 * server before this component ever ran.
 */
Alpine.data('flashNotification', () => ({
    shown: true,
    timer: null,
    held: false,

    init() {
        this.start();
    },

    destroy() {
        clearTimeout(this.timer);
    },

    start() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.expire(), 5000);
    },

    hold() {
        this.held = true;
        clearTimeout(this.timer);
    },

    release() {
        this.held = false;
        this.start();
    },

    /** The countdown reaching zero, which a held card ignores. */
    expire() {
        if (this.held) {
            return;
        }

        this.shown = false;
    },

    /** The reader closing the card, which always closes it. */
    dismiss() {
        clearTimeout(this.timer);
        this.shown = false;
    },
}));

/**
 * A message the reader can close.
 *
 * `shown` starts true rather than being read from the markup, which is the whole
 * difference between this and `toggle`: an alert is on the page because the server put
 * it there, so it must never be hidden for the instant it takes Alpine to decide
 * otherwise. Nothing is remembered — a session flash is gone on the next request, so
 * there is no state here worth keeping.
 */
Alpine.data('dismissible', () => ({
    shown: true,

    dismiss() {
        this.shown = false;
    },
}));

/** Simple toggle used for menus and progressive disclosure. */
Alpine.data('toggle', () => ({
    shown: false,

    init() {
        this.shown = this.$root.dataset.shown === 'true';
    },

    toggle() {
        this.shown = !this.shown;
    },

    hide() {
        this.shown = false;
    },
}));

/** Reveals the fields that only apply to certain poll configurations. */
Alpine.data('pollForm', () => ({
    votingMethod: '',
    visibility: '',
    optionMode: '',

    init() {
        this.votingMethod = this.$root.dataset.votingMethod || '';
        this.visibility = this.$root.dataset.visibility || '';
        this.optionMode = this.$root.dataset.optionMode || '';
    },

    get needsApprovalLimit() {
        return this.votingMethod === 'approval';
    },

    get needsInvitations() {
        return this.visibility === 'private';
    },

    get needsOptionApproval() {
        return this.optionMode === 'open_to_participants';
    },
}));

/** Searches registered people to invite, against a JSON endpoint. */
Alpine.data('userSearch', () => ({
    term: '',
    results: [],
    chosen: [],
    searching: false,
    searched: false,
    debounce: null,

    init() {
        this.endpoint = this.$root.dataset.endpoint;
        this.minimum = Number(this.$root.dataset.minChars || 2);

        try {
            this.chosen = JSON.parse(this.$root.dataset.chosen || '[]');
        } catch {
            this.chosen = [];
        }
    },

    onInput() {
        clearTimeout(this.debounce);
        this.debounce = setTimeout(() => this.search(), 250);
    },

    async search() {
        if (this.term.trim().length < this.minimum) {
            this.results = [];
            this.searched = false;

            return;
        }

        this.searching = true;

        try {
            const url = new URL(this.endpoint, window.location.origin);

            url.searchParams.set('term', this.term.trim());

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            this.results = response.ok ? await response.json() : [];
        } catch {
            this.results = [];
        } finally {
            this.searching = false;
            this.searched = true;
        }
    },

    isChosen(id) {
        return this.chosen.some((person) => person.id === id);
    },

    choose(person) {
        if (!this.isChosen(person.id)) {
            this.chosen.push(person);
        }

        this.term = '';
        this.results = [];
        this.searched = false;
    },

    drop(id) {
        this.chosen = this.chosen.filter((person) => person.id !== id);
    },
}));

/**
 * Filters the documentation and changelog sidebar. Purely a convenience: every
 * page remains reachable by its own URL with JavaScript disabled.
 */
Alpine.data('markdownNav', () => ({
    term: '',

    get noMatches() {
        return this.term.trim() !== '' && this.visibleCount === 0;
    },

    visibleCount: 0,

    init() {
        this.$watch('term', () => this.apply());
        this.apply();
    },

    apply() {
        const term = this.term.trim().toLowerCase();

        this.visibleCount = 0;

        this.$root.querySelectorAll('[data-nav-item]').forEach((item) => {
            const matches = term === '' || (item.dataset.navTitle || '').includes(term);

            item.hidden = !matches;

            if (matches) {
                this.visibleCount += 1;
            }
        });

        // A section heading with nothing under it is noise.
        this.$root.querySelectorAll('[data-nav-group]').forEach((group) => {
            const anyVisible = Array.from(group.querySelectorAll('[data-nav-item]')).some((item) => !item.hidden);

            group.hidden = !anyVisible;
        });
    },
}));

window.Alpine = Alpine;
Alpine.start();
