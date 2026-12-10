import {
    defineConfig,
    loadEnv,
} from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from "@tailwindcss/vite";

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const devServerHost = env.VITE_DEV_SERVER_HOST || null;
    const devServerPort = Number(env.VITE_DEV_SERVER_PORT || 5173);
    const hmrProtocol = env.VITE_DEV_SERVER_HMR_PROTOCOL || (devServerHost ? 'wss' : 'ws');
    const appProtocol = hmrProtocol === 'wss' ? 'https' : 'http';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
                fonts: [
                    bunny('IBM Plex Sans', {
                        weights: [400, 500, 600, 700],
                    }),
                ],
            }),
            tailwindcss(),
        ],
        server: {
            // Bind to all interfaces only when a public dev-server host is
            // configured (tunnel/LAN). Otherwise stay on IPv4 loopback so the
            // generated public/hot file is http://127.0.0.1:5173 instead of
            // the unreachable http://[::]:5173.
            host: devServerHost ? true : '127.0.0.1',
            port: devServerPort,
            strictPort: true,
            cors: true,
            origin: devServerHost ? `${appProtocol}://${devServerHost}` : undefined,
            hmr: devServerHost
                ? {
                    host: devServerHost,
                    protocol: hmrProtocol,
                    clientPort: hmrProtocol === 'wss' ? 443 : devServerPort,
                }
                : undefined,
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
