import { pool, RUN_INTERVAL } from './config.js';
import { runDnsSync } from './sync.js';

async function startWorker() {
    console.log(`Worker started (interval: ${RUN_INTERVAL}s)`);

    let isRunning = false;

    const tick = async () => {
        if (isRunning) {
            console.log('Previous run is still in progress; skipping this cycle');
            return;
        }

        isRunning = true;
        try {
            await runDnsSync();
        } finally {
            isRunning = false;
        }
    };

    await tick();
    setInterval(tick, RUN_INTERVAL * 1000);

    process.on('SIGTERM', async () => {
        console.log('Worker shutting down...');
        await pool.end();
        process.exit(0);
    });
}

startWorker();
