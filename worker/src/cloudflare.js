import { pool } from './config.js';

const CF_API_BASE = 'https://api.cloudflare.com/client/v4';

export async function syncZonesFromCloudflare(userId, apiToken, username) {
    try {
        const response = await fetch(`${CF_API_BASE}/zones?per_page=100`, {
            headers: {
                'Authorization': `Bearer ${apiToken}`,
                'Content-Type': 'application/json'
            }
        });

        const data = await response.json();

        if (!data.success) {
            console.error(`${username}: failed to fetch zones - ${data.errors?.[0]?.message}`);
            return [];
        }

        const conn = await pool.getConnection();
        try {
            const zones = [];
            const cfZoneIds = [];

            for (const cfZone of data.result) {
                cfZoneIds.push(cfZone.id);

                const [existing] = await conn.query(
                    'SELECT id FROM zones WHERE user_id = ? AND cf_zone_id = ?',
                    [userId, cfZone.id]
                );

                let zoneId;
                if (existing.length === 0) {
                    const [result] = await conn.query(
                        'INSERT INTO zones (user_id, domain_name, cf_zone_id) VALUES (?, ?, ?)',
                        [userId, cfZone.name, cfZone.id]
                    );
                    zoneId = result.insertId;
                    console.log(`New zone: ${cfZone.name}`);
                } else {
                    zoneId = existing[0].id;
                }

                zones.push({
                    id: zoneId,
                    cf_zone_id: cfZone.id,
                    domain_name: cfZone.name
                });
            }

            if (cfZoneIds.length > 0) {
                const placeholders = cfZoneIds.map(() => '?').join(', ');
                const [deleteResult] = await conn.query(
                    `DELETE FROM zones WHERE user_id = ? AND cf_zone_id NOT IN (${placeholders})`,
                    [userId, ...cfZoneIds]
                );

                if (deleteResult.affectedRows > 0) {
                    console.log(`${deleteResult.affectedRows} removed zones`);
                }
            } else {
                const [deleteResult] = await conn.query('DELETE FROM zones WHERE user_id = ?', [userId]);
                if (deleteResult.affectedRows > 0) {
                    console.log(`${deleteResult.affectedRows} zones removed (no zones found in Cloudflare)`);
                }
            }

            return zones;
        } finally {
            conn.release();
        }
    } catch (error) {
        console.error(`${username}: Cloudflare API error - ${error.message}`);
        return [];
    }
}

export async function syncDnsRecordsFromCloudflare(userId, apiToken, zoneId, cfZoneId, domainName) {
    try {
        const response = await fetch(
            `${CF_API_BASE}/zones/${cfZoneId}/dns_records?per_page=100`,
            {
                headers: {
                    'Authorization': `Bearer ${apiToken}`,
                    'Content-Type': 'application/json'
                }
            }
        );

        const data = await response.json();

        if (!data.success) {
            console.error(`${domainName}: failed to fetch DNS records`);
            return 0;
        }

        const conn = await pool.getConnection();
        let syncedCount = 0;

        try {
            const cfManagedRecordIds = [];

            for (const cfRecord of data.result) {
                if (!['A', 'AAAA'].includes(cfRecord.type)) {
                    continue;
                }

                cfManagedRecordIds.push(cfRecord.id);

                const [dnsType] = await conn.query(
                    'SELECT id FROM dns_types WHERE type_name = ?',
                    [cfRecord.type]
                );

                if (dnsType.length === 0) {
                    continue;
                }

                const [existing] = await conn.query(
                    'SELECT id FROM dns_records WHERE zone_id = ? AND cf_record_id = ?',
                    [zoneId, cfRecord.id]
                );

                if (existing.length === 0) {
                    await conn.query(
                        `INSERT INTO dns_records (zone_id, type_id, record_name, cf_record_id, last_known_ip, is_active, is_proxied)
             VALUES (?, ?, ?, ?, ?, 0, ?)`,
                        [zoneId, dnsType[0].id, cfRecord.name, cfRecord.id, cfRecord.content, cfRecord.proxied ? 1 : 0]
                    );
                    syncedCount++;
                    console.log(`New inactive DNS record: ${cfRecord.type} ${cfRecord.name}`);
                } else {
                    await conn.query(
                        'UPDATE dns_records SET last_known_ip = ?, is_proxied = ? WHERE id = ?',
                        [cfRecord.content, cfRecord.proxied ? 1 : 0, existing[0].id]
                    );
                }
            }

            if (cfManagedRecordIds.length > 0) {
                const recordPlaceholders = cfManagedRecordIds.map(() => '?').join(', ');
                const [deleteResult] = await conn.query(
                    `DELETE dr
           FROM dns_records dr
           JOIN dns_types dt ON dt.id = dr.type_id
           WHERE dr.zone_id = ?
             AND dt.type_name IN ('A', 'AAAA')
             AND dr.cf_record_id NOT IN (${recordPlaceholders})`,
                    [zoneId, ...cfManagedRecordIds]
                );

                if (deleteResult.affectedRows > 0) {
                    console.log(`${deleteResult.affectedRows} removed DNS records`);
                }
            } else {
                const [deleteResult] = await conn.query(
                    `DELETE dr
           FROM dns_records dr
           JOIN dns_types dt ON dt.id = dr.type_id
           WHERE dr.zone_id = ?
             AND dt.type_name IN ('A', 'AAAA')`,
                    [zoneId]
                );

                if (deleteResult.affectedRows > 0) {
                    console.log(`${deleteResult.affectedRows} DNS records removed (no A/AAAA records in Cloudflare)`);
                }
            }
        } finally {
            conn.release();
        }

        return syncedCount;
    } catch (error) {
        console.error(`${domainName}: Cloudflare API error - ${error.message}`);
        return 0;
    }
}

export async function checkDnsRecord(apiToken, cfZoneId, recordId) {
    try {
        const response = await fetch(
            `${CF_API_BASE}/zones/${cfZoneId}/dns_records/${recordId}`,
            {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${apiToken}`,
                    'Content-Type': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.errors?.[0]?.message || 'Unknown error');
        }

        const record = data.result;
        return {
            id: record.id,
            name: record.name,
            type: record.type,
            content: record.content,
            proxied: record.proxied,
            ttl: record.ttl
        };
    } catch (error) {
        console.error(`Failed to fetch DNS record: ${error.message}`);
        return null;
    }
}

export async function updateCloudflareDnsRecord(apiToken, cfZoneId, recordId, recordName, proxied, newIpv4) {
    try {
        const response = await fetch(
            `${CF_API_BASE}/zones/${cfZoneId}/dns_records/${recordId}`,
            {
                method: 'PATCH',
                headers: {
                    'Authorization': `Bearer ${apiToken}`,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    type: 'A',
                    name: recordName,
                    content: newIpv4,
                    proxied: Boolean(proxied)
                })
            }
        );

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.errors?.[0]?.message || 'Unknown error');
        }

        return data.result;
    } catch (error) {
        console.error(`Cloudflare DNS update failed: ${error.message}`);
        return null;
    }
}
