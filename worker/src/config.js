import mysql from 'mysql2/promise.js';

const databaseUser = process.env.DB_USER;
const databasePassword = process.env.DB_PASSWORD;

if (!databaseUser || !databasePassword) {
    throw new Error('DB_USER and DB_PASSWORD must be configured');
}

export const pool = mysql.createPool({
    host: process.env.DB_HOST || 'db',
    port: Number(process.env.DB_PORT || 3306),
    user: databaseUser,
    password: databasePassword,
    database: process.env.DB_NAME || 'cf_dns_db',
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
});

export const RUN_INTERVAL = parseInt(process.env.RUN_INTERVAL || '300', 10);
