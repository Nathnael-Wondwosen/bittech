import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// One small stylesheet per selectable font (Website → Appearance → Typography); pages load only the ones in use.
const fonts = readdirSync('resources/css/fonts')
    .filter((file) => file.endsWith('.css'))
    .map((file) => `resources/css/fonts/${file}`);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css', ...fonts],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
