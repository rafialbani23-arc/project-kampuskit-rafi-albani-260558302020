import Alpine from 'alpinejs';
import { registerAlpine } from './register-alpine';

registerAlpine(Alpine);
window.Alpine = Alpine;
Alpine.start();
