import { postJson, toast } from './http';

/*
 * Marks entry. Every typed mark goes into a queue kept in localStorage and is
 * removed only when the server confirms it, so a dropped connection, a closed
 * tab or an expired session never loses what was typed.
 */
export default (config) => ({
    students: config.students.map((s) => ({ ...s, saved: s.value, error: '' })),
    messages: config.messages,
    locked: config.locked,
    mode: 'one',
    index: 0,
    pending: {},
    state: 'ok', // ok | saving | retrying | signedOut | forbidden
    submitting: false,
    notice: '',
    retryDelay: 2000,
    retryTimer: null,
    flushing: null,

    init() {
        this.mode = config.startMode ?? (window.matchMedia('(min-width: 1024px)').matches ? 'table' : 'one');

        try {
            this.pending = this.locked ? {} : JSON.parse(localStorage.getItem(config.storageKey)) || {};
        } catch {
            this.pending = {};
        }

        this.students.forEach((s) => {
            if (this.pending[s.id] !== undefined) s.value = this.pending[s.id];
        });

        const first = this.students.findIndex((s) => s.value === '');
        this.index = first === -1 ? 0 : first;

        window.addEventListener('online', () => this.flush());
        window.addEventListener('pagehide', () => this.current && this.commit(this.current));
        window.addEventListener('beforeunload', (e) => {
            if (this.pendingCount) e.preventDefault();
        });

        if (this.pendingCount) this.flush();
        this.focus();
    },

    get current() {
        return this.students[this.index];
    },
    get pendingCount() {
        return Object.keys(this.pending).length;
    },
    get entered() {
        return this.students.filter((s) => s.value !== '' && !s.error).length;
    },
    get missing() {
        return this.students.length - this.entered;
    },
    get average() {
        const marks = this.students.filter((s) => !s.error && s.value !== '' && s.value !== 'AB').map((s) => Number(s.value));
        return marks.length ? (marks.reduce((a, b) => a + b, 0) / marks.length).toFixed(2) : '—';
    },
    get banner() {
        return { retrying: this.messages.retrying, signedOut: this.messages.signedOut, forbidden: this.messages.forbidden }[this.state] || '';
    },
    text(key, values) {
        return Object.entries(values).reduce((t, [k, v]) => t.replace(':' + k, v), this.messages[key]);
    },

    /** Returns the cleaned value, or null if it is not a mark. */
    clean(raw) {
        const value = String(raw).trim().replace(',', '.');
        if (value === '') return '';
        if (value.toUpperCase() === 'AB') return 'AB';
        if (!/^\d{1,3}(\.\d{1,2})?$/.test(value) || Number(value) > 100) return null;
        return String(Number(value));
    },

    check(student) {
        student.error = this.clean(student.value) === null ? this.messages.invalid : '';
    },

    /** Queue the student's value if it is valid and changed. */
    commit(student) {
        if (this.locked) return true;

        const value = this.clean(student.value);
        if (value === null) {
            student.error = this.messages.invalid;
            return false;
        }

        student.error = '';
        student.value = value;

        if (value !== (this.pending[student.id] ?? student.saved)) {
            this.pending[student.id] = value;
            this.persist();
            this.flush();
        }

        return true;
    },

    persist() {
        try {
            if (this.pendingCount) localStorage.setItem(config.storageKey, JSON.stringify(this.pending));
            else localStorage.removeItem(config.storageKey);
        } catch {
            // Private browsing: the in-memory queue still retries.
        }
    },

    flush() {
        this.flushing ??= this.send().finally(() => (this.flushing = null));
        return this.flushing;
    },

    async send() {
        clearTimeout(this.retryTimer);
        let sentAny = false;

        while (this.pendingCount) {
            const id = Object.keys(this.pending)[0];
            const value = this.pending[id];
            const student = this.students.find((s) => String(s.id) === id);

            if (!student) {
                delete this.pending[id];
                this.persist();
                continue;
            }

            if (this.state !== 'retrying') this.state = 'saving';

            let response;
            try {
                response = await postJson(config.saveUrl, { student_id: Number(id), value });
            } catch {
                return this.retryLater();
            }

            if (response.status === 401 || response.status === 419) {
                this.state = 'signedOut';
                return;
            }
            if (response.status === 403) {
                this.state = 'forbidden';
                return;
            }
            if (response.status === 422) {
                const body = await response.json().catch(() => ({}));
                student.error = body.message || this.messages.invalid;
                if (body.errors?.term) {
                    this.locked = true;
                    this.notice = body.message;
                }
                delete this.pending[id];
                this.persist();
                continue;
            }
            if (!response.ok) return this.retryLater();

            student.saved = value;
            sentAny = true;
            // The teacher may have typed a newer value while this one was in flight.
            if (this.pending[id] === value) delete this.pending[id];
            this.persist();
            this.retryDelay = 2000;
        }

        this.state = 'ok';
        if (sentAny) toast(this.messages.saved);
    },

    retryLater() {
        this.state = 'retrying';
        this.retryTimer = setTimeout(() => this.flush(), this.retryDelay);
        this.retryDelay = Math.min(this.retryDelay * 2, 30000);
    },

    focus() {
        this.$nextTick(() => {
            if (this.mode === 'one') {
                this.$refs.single?.focus();
                this.$refs.single?.select();
            }
        });
    },

    setMode(mode) {
        if (this.mode === 'one' && this.current && !this.commit(this.current)) return;
        this.mode = mode;
        this.notice = '';
        this.focus();
    },

    go(index) {
        if (this.current && !this.commit(this.current)) return;
        this.index = Math.max(0, Math.min(this.students.length - 1, Number(index)));
        this.focus();
    },

    next() {
        if (!this.commit(this.current)) return;
        if (this.index === this.students.length - 1) return this.setMode('review');
        this.index++;
        this.focus();
    },

    absent(student) {
        student.value = 'AB';
        this.commit(student);
    },

    /** Table mode: Enter / arrows move between rows. */
    move(event, step) {
        const inputs = [...this.$root.querySelectorAll('input[data-row]')];
        const next = inputs[inputs.indexOf(event.target) + step];
        if (next) {
            next.focus();
            next.select();
        } else {
            event.target.blur();
        }
    },

    async submit() {
        this.notice = '';
        if (this.students.some((s) => s.error)) return (this.notice = this.messages.fix);

        this.submitting = true;
        try {
            await this.flush();
            if (this.students.some((s) => s.error)) return (this.notice = this.messages.fix);
            if (this.pendingCount) return (this.notice = this.messages.wait);

            const question = this.missing ? this.text('confirmMissing', { count: this.missing }) : this.messages.confirm;
            if (!window.confirm(question)) return;

            let response = await postJson(config.submitUrl, { confirm_missing: this.missing > 0 });

            // Someone else may have cleared marks since this page was opened.
            if (response.status === 409) {
                const progress = await response.json();
                if (!window.confirm(this.text('confirmMissing', { count: progress.missing }))) return;
                response = await postJson(config.submitUrl, { confirm_missing: true });
            }

            if (response.ok) {
                window.location.href = (await response.json()).redirect;
                return;
            }

            const body = await response.json().catch(() => ({}));
            this.notice = response.status === 422 ? body.message : this.messages.retrying;
        } catch {
            this.notice = this.messages.retrying;
        } finally {
            this.submitting = false;
        }
    },
});
