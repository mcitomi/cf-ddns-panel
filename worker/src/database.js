import { pool } from './config.js';

export async function getActiveUsers() {
    const conn = await pool.getConnection();
    try {
        const [users] = await conn.query(`
      SELECT u.id, u.username, u.cf_api_token
      FROM users u
      JOIN user_statuses s ON s.id = u.status_id
      WHERE s.status_name = 'active'
        AND (u.expires_at IS NULL OR u.expires_at > CURRENT_TIMESTAMP)
        AND u.cf_api_token != ''
    `);
        return users;
    } finally {
        conn.release();
    }
}

export async function getActiveDnsRecords(zoneId) {
    const conn = await pool.getConnection();
    try {
        const [records] = await conn.query(`
            SELECT dr.id, dr.cf_record_id, dr.record_name, dt.type_name,
                dr.last_known_ip, dr.is_proxied
            FROM dns_records dr
            JOIN dns_types dt ON dr.type_id = dt.id
            WHERE dr.zone_id = ? AND dr.is_active = 1
    `, [zoneId]);
        return records;
    } finally {
        conn.release();
    }
}

export async function updateDnsRecordInDb(recordId, oldIp, newIp, success, errorMsg = null) {
    const conn = await pool.getConnection();
    try {
        await conn.beginTransaction();

        if (success) {
            await conn.query(
                'UPDATE dns_records SET last_known_ip = ? WHERE id = ?',
                [newIp, recordId]
            );
        }

        await conn.query(
            `INSERT INTO update_logs (record_id, old_ip, new_ip, is_success, error_message)
                VALUES (?, ?, ?, ?, ?)`,
            [recordId, oldIp, newIp, success ? 1 : 0, errorMsg]
        );

        await conn.commit();
    } catch (error) {
        await conn.rollback();
        console.error(`Database error: ${error.message}`);
    } finally {
        conn.release();
    }
}
