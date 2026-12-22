import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/css/app.css', 'resources/css/admin.css', 'resources/css/main.css', 'resources/js/app.js', 'resources/js/websocket.js'],
            refresh: true,
        }),
    ],

})
