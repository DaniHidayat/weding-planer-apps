import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import inertia from '@inertiajs/vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), 'VITE_');
    const devServerHost = env.VITE_DEV_SERVER_HOST || 'localhost';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.ts', 'resources/js/invitation/main.ts'],
                refresh: true,
            }),
            inertia(),
            vue(),
        ],
        server: {
            host: '0.0.0.0',
            port: 5173,
            origin: `http://${devServerHost}:5173`,
            cors: { origin: true },
            hmr: { host: devServerHost },
        },
    };
});
