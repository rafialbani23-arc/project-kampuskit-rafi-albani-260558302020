export function jakartaClock(date = new Date()) {
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    }).formatToParts(date).map(({ type, value }) => [type, value]));
    const dayOfWeek = new Date(Date.UTC(Number(parts.year), Number(parts.month) - 1, Number(parts.day))).getUTCDay() || 7;
    return {
        isoDate: `${parts.year}-${parts.month}-${parts.day}`,
        dayOfWeek,
        time: `${parts.hour}:${parts.minute}:${parts.second}`,
        timeLabel: `${parts.hour}:${parts.minute} WIB`,
        dateLabel: new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }).format(date),
    };
}

export function orderedSchedules(items) {
    return [...items].sort((a, b) => a.day_of_week - b.day_of_week || a.start_time.localeCompare(b.start_time) || a.id - b.id);
}

export function filterSchedules(items, query = '', day = '') {
    const search = query.trim().toLocaleLowerCase('id');
    return orderedSchedules(items).filter((item) => (!day || item.day_of_week === Number(day)) && item.course_name.toLocaleLowerCase('id').includes(search));
}

export function classState(item, clock) {
    if (item.day_of_week !== clock.dayOfWeek) return 'weekly';
    if (item.end_time <= clock.time) return 'finished';
    if (item.start_time <= clock.time) return 'ongoing';
    return 'upcoming';
}

export function scheduleSummary(items, dayOfWeek) {
    const minutes = (time) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));
    return {
        total: items.length,
        active_days: new Set(items.map((item) => item.day_of_week)).size,
        duration_minutes: items.reduce((sum, item) => sum + minutes(item.end_time) - minutes(item.start_time), 0),
        today_count: items.filter((item) => item.day_of_week === dayOfWeek).length,
    };
}

export function weeklySchedule(items, initialClock, options = {}) {
    const normalizeFilters = (filters = {}) => ({
        q: typeof filters.q === 'string' ? filters.q : '',
        day: /^[1-7]$/.test(String(filters.day ?? '')) ? String(filters.day) : '',
    });
    return {
        items: orderedSchedules(items),
        clock: initialClock,
        search: '',
        day: '',
        timer: null,
        visibilityListener: null,
        init() {
            this.refreshClock();
            this.timer = (options.setInterval ?? setInterval)(() => this.refreshClock(), 30000);
            this.visibilityListener = () => {
                if (document.visibilityState === 'visible') this.refreshClock();
            };
            document.addEventListener('visibilitychange', this.visibilityListener);
        },
        destroy() {
            (options.clearInterval ?? clearInterval)(this.timer);
            document.removeEventListener('visibilitychange', this.visibilityListener);
        },
        refreshClock(date = (options.now ?? (() => new Date()))()) {
            this.clock = jakartaClock(date);
        },
        get activeFilters() {
            return normalizeFilters(options.getFilters ? options.getFilters() : { q: this.search, day: this.day });
        },
        get filteredSchedules() {
            return filterSchedules(this.items, this.activeFilters.q, this.activeFilters.day);
        },
        get todayClasses() {
            return this.items.filter((item) => item.day_of_week === this.clock.dayOfWeek);
        },
        get currentClass() {
            return this.todayClasses.find((item) => classState(item, this.clock) === 'ongoing') ?? null;
        },
        get nextClass() {
            return this.todayClasses.find((item) => item.start_time > this.clock.time) ?? null;
        },
        get summary() {
            return scheduleSummary(this.items, this.clock.dayOfWeek);
        },
        matches(id) {
            return this.filteredSchedules.some((item) => item.id === id);
        },
        countInDay(day) {
            return this.filteredSchedules.filter((item) => item.day_of_week === day).length;
        },
        stateOf(id) {
            const item = this.items.find((item) => item.id === id);
            return item ? classState(item, this.clock) : 'weekly';
        },
        stateLabel(id) {
            return { weekly: 'Mingguan', finished: 'Selesai', ongoing: 'Berlangsung', upcoming: 'Akan datang' }[this.stateOf(id)];
        },
        formatDuration(minutes) {
            const hours = Math.floor(minutes / 60);
            const remainder = minutes % 60;
            return [hours ? `${hours} jam` : '', remainder ? `${remainder} menit` : ''].filter(Boolean).join(' ') || '0 menit';
        },
        applyWorkspaceFilters(filters = {}) {
            const active = normalizeFilters(filters);
            this.search = active.q;
            this.day = active.day;
        },
        resetFilters() {
            this.search = ''; this.day = '';
        },
        confirmDeletion(event) {
            if (!(options.confirm ?? ((message) => window.confirm(message)))('Hapus jadwal kuliah ini secara permanen?')) event.preventDefault();
        },
    };
}
