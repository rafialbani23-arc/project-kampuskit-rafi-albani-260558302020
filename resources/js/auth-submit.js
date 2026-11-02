/** Native POST navigation is preserved; inputs and CSRF stay enabled for serialization. */
export function authSubmit() {
    return {
        submitting: false,
        submit(event) {
            if (event.defaultPrevented) return;
            if (this.submitting) {
                event.preventDefault();
                return;
            }
            if (!event.target.checkValidity()) {
                event.preventDefault();
                event.target.reportValidity();
                return;
            }
            this.submitting = true;
        },
        reset() { this.submitting = false; },
    };
}
