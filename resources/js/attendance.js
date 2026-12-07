import { postJson } from './http';

/* Daily attendance: everyone is present until marked absent. */
export default (config) => ({
    students: config.students,
    mode: 'quick',
    text: '',
    unknown: [],
    submitting: false,
    notice: '',

    init() {
        this.mode = window.matchMedia('(min-width: 768px)').matches ? 'quick' : 'tap';
        this.syncText();
    },

    get absentees() {
        return this.students.filter((s) => s.absent);
    },
    get countText() {
        const present = this.students.filter((s) => !s.absent);
        return this.fill(config.messages.count, {
            present: present.length,
            total: this.students.length,
            boys: present.filter((s) => s.gender === 'M').length,
            girls: present.filter((s) => s.gender === 'F').length,
        });
    },
    get unknownText() {
        return this.fill(config.messages.unknown, { numbers: this.unknown.join(', ') });
    },
    fill(message, values) {
        return Object.entries(values).reduce((t, [k, v]) => t.replace(':' + k, v), message);
    },

    syncText() {
        this.text = this.absentees.map((s) => s.no).join(' ');
        this.unknown = [];
    },

    /** Reads the typed admission numbers. A number still being typed is not flagged yet. */
    parse(finished = false) {
        const parts = this.text.split(/[\s,]+/).filter(Boolean);
        const typing = !finished && !/[\s,]$/.test(this.text);
        const byNumber = new Map(this.students.map((s) => [String(s.no).toUpperCase(), s]));
        const wanted = new Set();
        this.unknown = [];

        parts.forEach((part, i) => {
            const student = byNumber.get(part.toUpperCase());
            if (student) wanted.add(student.id);
            else if (!(typing && i === parts.length - 1)) this.unknown.push(part);
        });

        this.students.forEach((s) => (s.absent = wanted.has(s.id)));
    },

    remove(student) {
        student.absent = false;
        const keep = this.unknown;
        this.text = this.text
            .split(/[\s,]+/)
            .filter((p) => p && p.toUpperCase() !== String(student.no).toUpperCase())
            .join(' ');
        this.unknown = keep;
    },

    toggle(student) {
        student.absent = !student.absent;
        this.syncText();
    },

    async submit() {
        this.notice = '';
        if (this.mode === 'quick') {
            this.parse(true);
            if (this.unknown.length) return;
        }

        if (!window.confirm(this.fill(config.messages.confirm, { date: config.date, count: this.absentees.length }))) return;

        this.submitting = true;
        try {
            const response = await postJson(config.url, { date: config.date, absent: this.absentees.map((s) => s.id) });

            if (response.ok) {
                window.location.href = (await response.json()).redirect;
                return;
            }

            const body = await response.json().catch(() => ({}));
            this.notice = [401, 419].includes(response.status) ? config.messages.signedOut
                : response.status === 422 ? body.message : config.messages.notSaved;
        } catch {
            this.notice = config.messages.notSaved;
        }
        this.submitting = false;
    },
});
