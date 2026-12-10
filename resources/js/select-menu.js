let installed = false;

/** Enhance the native control's popup only; values, validation and change bindings stay native. */
export function installSelectMenus(doc = globalThis.document) {
    if (installed || !doc?.addEventListener || !globalThis.window?.addEventListener) return;
    installed = true;
    let active = null;
    let popup = null;
    let selected = -1;
    let entries = [];
    const close = () => {
        active?.removeAttribute('aria-controls');
        active?.removeAttribute('aria-activedescendant');
        active?.removeAttribute('aria-expanded');
        popup?.remove();
        popup = active = null;
        entries = [];
    };
    const highlight = index => {
        if (!entries.length) return;
        selected = (index + entries.length) % entries.length;
        entries.forEach((entry, i) => entry.node.setAttribute('aria-selected', String(i === selected)));
        active.setAttribute('aria-activedescendant', entries[selected].node.id);
        entries[selected].node.scrollIntoView({ block: 'nearest' });
    };
    const choose = index => {
        const control = active;
        if (!control || !entries[index] || control.disabled || !control.isConnected) return close();
        control.value = entries[index].option.value;
        close();
        control.dispatchEvent(new Event('input', { bubbles: true }));
        control.dispatchEvent(new Event('change', { bubbles: true }));
        control.focus({ preventScroll: true });
    };
    const open = control => {
        close();
        active = control;
        control.focus({ preventScroll: true });
        if (innerHeight - control.getBoundingClientRect().bottom < 120) control.scrollIntoView({ block: 'center', behavior: 'instant' });
        const rect = control.getBoundingClientRect();
        popup = doc.createElement('div');
        popup.className = 'workspace-select-popup';
        popup.id = 'workspace-select-options';
        popup.setAttribute('role', 'listbox');
        popup.setAttribute('aria-label', control.labels?.[0]?.textContent?.trim() || 'Pilihan');
        popup.style.left = `${Math.max(8, Math.min(rect.left, innerWidth - rect.width - 8))}px`;
        popup.style.top = `${rect.top}px`;
        popup.style.width = `${Math.min(rect.width, innerWidth - 16)}px`;
        popup.style.maxHeight = `${Math.max(40, Math.min(280, innerHeight - rect.top - 12))}px`;
        for (const option of control.options) {
            if (option.hidden) continue;
            const node = doc.createElement('div');
            const index = entries.length;
            node.className = 'workspace-select-option';
            node.id = `workspace-select-option-${index}`;
            node.setAttribute('role', 'option');
            node.setAttribute('aria-disabled', String(option.disabled || option.parentElement?.disabled === true));
            node.textContent = option.label;
            popup.append(node);
            if (node.getAttribute('aria-disabled') === 'true') { node.removeAttribute('id'); continue; }
            node.id = `workspace-select-option-${entries.length}`;
            entries.push({ node, option });
            node.addEventListener('pointerdown', event => event.preventDefault());
            node.addEventListener('click', () => choose(index));
        }
        doc.body.append(popup);
        control.setAttribute('aria-controls', popup.id);
        control.setAttribute('aria-expanded', 'true');
        highlight(Math.max(0, entries.findIndex(entry => entry.option.selected)));
    };
    const eligible = el => el?.tagName === 'SELECT' && !el.disabled && !el.multiple && el.size <= 1 && el.closest('.dashboard-body');
    doc.addEventListener('pointerdown', event => {
        const control = event.target;
        if (eligible(control)) {
            event.preventDefault();
            active === control ? close() : open(control);
        } else if (!popup?.contains(event.target)) close();
    }, true);
    doc.addEventListener('keydown', event => {
        const control = event.target;
        if (!eligible(control)) return;
        if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' ', 'Escape'].includes(event.key)) {
            if (!active && event.key === 'Escape') return;
            event.preventDefault();
            if (!active) return open(control);
            if (event.key === 'Escape') return close();
            if (event.key === 'Enter' || event.key === ' ') return choose(selected);
            highlight(event.key === 'Home' ? 0 : event.key === 'End' ? entries.length - 1 : selected + (event.key === 'ArrowUp' ? -1 : 1));
        } else if (event.key === 'Tab') close();
        else if (active && event.key.length === 1 && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            const index = entries.findIndex(entry => entry.option.label.toLocaleLowerCase('id').startsWith(event.key.toLocaleLowerCase('id')));
            if (index >= 0) highlight(index);
        }
    });
    doc.addEventListener('submit', close, true);
    doc.addEventListener('livewire:navigating', close);
    window.addEventListener('resize', close);
    window.addEventListener('scroll', event => { if (popup && !popup.contains(event.target)) close(); }, true);
}
