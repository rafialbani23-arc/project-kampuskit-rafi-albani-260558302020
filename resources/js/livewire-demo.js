// Opt-in Livewire pages use this entry (legacy filename retained). Never load with app.js.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { registerWorkspaceRequests } from './workspace-requests';
import { registerTaskFilterRequests } from './task-filter-requests';
import { registerAlpine } from './register-alpine';

registerAlpine(Alpine);
window.Alpine = Alpine;
registerTaskFilterRequests(Livewire);
registerWorkspaceRequests(Livewire);
Livewire.start();
