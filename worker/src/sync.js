import { getActiveDnsRecords, getActiveUsers, updateDnsRecordInDb } from './database.js';
import {
    checkDnsRecord,
    syncDnsRecordsFromCloudflare,
    syncZonesFromCloudflare,
    updateCloudflareDnsRecord
} from './cloudflare.js';
import { getPublicIpv4 } from './public-ip.js';

async function processDnsUpdates(user, zone, publicIpv4) {
    const records = await getActiveDnsRecords(zone.id);

    if (records.length === 0) {
        return;
    }

    let updatedCount = 0;

    for (const record of records) {
        if (record.type_name !== 'A') {
            continue;
        }

        const cfRecord = await checkDnsRecord(user.cf_api_token, zone.cf_zone_id, record.cf_record_id);

        if (!cfRecord) {
            continue;
        }

        const oldIp = record.last_known_ip;
        const currentCfIp = cfRecord.content;

        if (currentCfIp !== publicIpv4) {
            console.log(`${record.record_name}: ${currentCfIp} → ${publicIpv4}`);

            const updated = await updateCloudflareDnsRecord(
                user.cf_api_token,
                zone.cf_zone_id,
                record.cf_record_id,
                record.record_name,
                record.is_proxied,
                publicIpv4
            );

            if (updated) {
                await updateDnsRecordInDb(record.id, currentCfIp, publicIpv4, true);
                updatedCount++;
            } else {
                await updateDnsRecordInDb(
                    record.id,
                    currentCfIp,
                    publicIpv4,
                    false,
                    'Cloudflare DNS update failed'
                );
            }
        } else if (oldIp !== publicIpv4) {
            await updateDnsRecordInDb(record.id, oldIp, publicIpv4, true);
        }
    }

    return updatedCount;
}

export async function runDnsSync() {
    console.log(`Sync started: ${new Date().toISOString()}`);

    try {
        const publicIpv4 = await getPublicIpv4();
        const users = await getActiveUsers();

        if (users.length === 0) {
            console.log('No active users with Cloudflare tokens');
            return;
        }

        for (const user of users) {
            console.log(`User: ${user.username}`);

            const zones = await syncZonesFromCloudflare(user.id, user.cf_api_token, user.username);

            if (zones.length === 0) {
                console.log(`No zones found for ${user.username}`);
                continue;
            }

            console.log(`${zones.length} zones found`);

            for (const zone of zones) {
                console.log(`Domain: ${zone.domain_name}`);
                const newRecords = await syncDnsRecordsFromCloudflare(
                    user.id,
                    user.cf_api_token,
                    zone.id,
                    zone.cf_zone_id,
                    zone.domain_name
                );
                if (newRecords > 0) {
                    console.log(`${newRecords} new DNS records`);
                }

                const activeUpdatedCount = await processDnsUpdates(user, zone, publicIpv4);
                if (activeUpdatedCount && activeUpdatedCount > 0) {
                    console.log(`${activeUpdatedCount} active DNS records updated`);
                }
            }
        }

        console.log('Sync complete');
    } catch (error) {
        console.error(`Sync error: ${error.message}`);
    }
}
