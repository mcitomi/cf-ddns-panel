const PRIMARY_API = 'https://api.ipify.org?format=json';
const BACKUP_API = 'https://api.ip.sb/ip';

function isValidIpv4(value) {
    const ipv4Regex = /^(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}$/;
    return ipv4Regex.test(value);
}

async function fetchIpv4FromIpify() {
    const response = await fetch(PRIMARY_API, {
        headers: { 'Accept': 'application/json' }
    });

    if (!response.ok) {
        throw new Error(`ipify HTTP ${response.status}`);
    }

    const data = await response.json();
    const ip = (data?.ip || '').trim();
    if (!isValidIpv4(ip)) {
        throw new Error('ipify invalid IPv4 response');
    }

    return ip;
}

async function fetchIpv4FromBackup() {
    const response = await fetch(BACKUP_API, {
        headers: { 'Accept': 'text/plain' }
    });

    if (!response.ok) {
        throw new Error(`backup HTTP ${response.status}`);
    }

    const ip = (await response.text()).trim();
    if (!isValidIpv4(ip)) {
        throw new Error('backup invalid IPv4 response');
    }

    return ip;
}

export async function getPublicIpv4() {
    try {
        const ip = await fetchIpv4FromIpify();
        console.log(`Public IP: ${ip}`);
        return ip;
    } catch (primaryError) {
        console.warn(`Primary IP lookup failed: ${primaryError.message}`);
    }

    const fallbackIp = await fetchIpv4FromBackup();
    console.log(`Public IP (backup): ${fallbackIp}`);
    return fallbackIp;
}
