import mysql from 'mysql2/promise.js';

export const pool = mysql.createPool({
    host: process.env.DB_HOST || 'db',
    port: process.env.DB_PORT || 3306,
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || 'root',
    database: process.env.DB_NAME || 'cf_dns_db',
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
});

export const RUN_INTERVAL = parseInt(process.env.RUN_INTERVAL || '300', 10);
