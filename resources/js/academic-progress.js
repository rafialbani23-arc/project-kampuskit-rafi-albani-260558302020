export function academicProgress(points) {
    return {
        points,
        active: null,
        get selected() { return Number.isInteger(this.active) ? this.points[this.active] ?? null : null; },
        show(index) { if (Number.isInteger(index) && this.points[index]) this.active = index; },
        hide() { this.active = null; },
        leave() {
            if (this.active === null) return; // Escape dismissal persists until another point is entered or focused.
            const focused = this.$el?.querySelector('[data-progress-point]:focus');
            if (focused) this.show(Number(focused.dataset.progressPoint));
            else this.hide();
        },
        move(event, delta) {
            const targets = [...this.$el.querySelectorAll('[data-progress-point]')];
            const index = targets.indexOf(event.currentTarget);
            const next = targets[index + delta];
            if (next) next.focus();
        },
    };
}
