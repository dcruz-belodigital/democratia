import Alpine from 'alpinejs';

/**
 * Every component reads its configuration from `data-*` attributes so no
 * translated copy or application state is duplicated inside this file.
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
        return Array.from(this.$el.querySelectorAll('[data-ranking-row]'));
    },

    selectIn(row) {
        return row.querySelector('[data-ranking-position]');
    },

    positionOf(row) {
        return Number(this.selectIn(row).value);
    },

    /** Places the rows in the order their selected positions describe. */
    sortRows() {
        const list = this.$el.querySelector('[data-ranking-list]');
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
        this.max = Number(this.$el.dataset.max || 1);
        this.countTemplate = this.$el.dataset.countLabel || '';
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
        return Array.from(this.$el.querySelectorAll('[data-approval-option]'));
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
        this.deadline = Date.parse(this.$el.dataset.deadline);
        this.labels = {
            day: this.$el.dataset.labelDay,
            hour: this.$el.dataset.labelHour,
            minute: this.$el.dataset.labelMinute,
            second: this.$el.dataset.labelSecond,
            elapsed: this.$el.dataset.labelElapsed,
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
        const value = this.$el.dataset.value;

        try {
            await navigator.clipboard.writeText(value);
        } catch {
            const field = this.$el.querySelector('[data-copy-source]');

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

/** Simple toggle used for menus and progressive disclosure. */
Alpine.data('toggle', () => ({
    shown: false,

    init() {
        this.shown = this.$el.dataset.shown === 'true';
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

    init() {
        this.votingMethod = this.$el.dataset.votingMethod || '';
        this.visibility = this.$el.dataset.visibility || '';
    },

    get needsApprovalLimit() {
        return this.votingMethod === 'approval';
    },

    get needsInvitations() {
        return this.visibility === 'private';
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
        this.endpoint = this.$el.dataset.endpoint;
        this.minimum = Number(this.$el.dataset.minChars || 2);

        try {
            this.chosen = JSON.parse(this.$el.dataset.chosen || '[]');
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

        this.$el.querySelectorAll('[data-nav-item]').forEach((item) => {
            const matches = term === '' || (item.dataset.navTitle || '').includes(term);

            item.hidden = !matches;

            if (matches) {
                this.visibleCount += 1;
            }
        });

        // A section heading with nothing under it is noise.
        this.$el.querySelectorAll('[data-nav-group]').forEach((group) => {
            const anyVisible = Array.from(group.querySelectorAll('[data-nav-item]')).some((item) => !item.hidden);

            group.hidden = !anyVisible;
        });
    },
}));

window.Alpine = Alpine;
Alpine.start();
