import { installSelectMenus } from './select-menu.js';
import { authSubmit } from './auth-submit.js';
import { academicProgress } from './academic-progress.js';
import { dashboard } from './dashboard.js';
import { kanban } from './kanban.js';
import { weeklySchedule } from './weekly-schedule.js';
import { noteEditor } from './note-editor.js';
import { targetSimulator } from './target-simulator.js';
import { starRating } from './star-rating.js';

export function registerAlpine(Alpine) {
    installSelectMenus();
    Alpine.data('authSubmit', authSubmit);
    Alpine.data('academicProgress', academicProgress);
    Alpine.data('dashboard', dashboard);
    Alpine.data('kanban', kanban);
    Alpine.data('weeklySchedule', weeklySchedule);
    Alpine.data('noteEditor', noteEditor);
    Alpine.data('starRating', starRating);
    Alpine.data('targetSimulator', targetSimulator);

}
