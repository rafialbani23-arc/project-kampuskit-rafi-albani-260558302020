import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/livewire-demo.js'],
            refresh: true,
            fonts: [
                bunny('Bricolage Grotesque', { weights: [400, 500, 600], optimizedFallbacks: false }),
                bunny('Manrope', { weights: [400, 500, 600], optimizedFallbacks: false }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
