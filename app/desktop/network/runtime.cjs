const fs = require('node:fs');
const { X509Certificate } = require('node:crypto');

function connection(file) {
    const value = JSON.parse(fs.readFileSync(file, 'utf8'));
    const url = new URL(value.url);
    if (
        url.protocol !== 'https:' ||
        url.username ||
        url.password ||
        url.pathname !== '/' ||
        url.search ||
        url.hash ||
        !/^[a-f0-9-]{36}$/.test(value.instance) ||
        ![1, 2, 3].includes(value.terminal) ||
        !/^[a-f0-9]{64}$/i.test(value.caSha256) ||
        typeof value.demo !== 'boolean'
    )
        throw new Error('Configuración de conexión no válida.');
    return { ...value, origin: url.origin, hostname: url.hostname };
}
function allowed(value, config) {
    try {
        const url = new URL(value);
        return url.origin === config.origin && !url.username && !url.password;
    } catch {
        return false;
    }
}
function trusted(request, config) {
    if (request.hostname !== config.hostname) return false;
    const now = Date.now();
    try {
        const pinned = config.caCertificate
            ? new X509Certificate(config.caCertificate)
            : null;
        if (
            pinned &&
            (!pinned.ca ||
                pinned.fingerprint256.replaceAll(':', '').toLowerCase() !==
                    config.caSha256.toLowerCase() ||
                now < Date.parse(pinned.validFrom) ||
                now > Date.parse(pinned.validTo))
        )
            return false;
        let certificate = request.certificate;
        const seen = new Set();
        for (let depth = 0; certificate && depth < 5; depth++) {
            const cert = new X509Certificate(certificate.data);
            if (
                now < Date.parse(cert.validFrom) ||
                now > Date.parse(cert.validTo)
            )
                return false;
            const hash = cert.fingerprint256.replaceAll(':', '').toLowerCase();
            if (seen.has(hash)) return false;
            seen.add(hash);
            if (hash === config.caSha256.toLowerCase()) return cert.ca;
            if (
                depth === 0 &&
                !cert.checkHost(config.hostname) &&
                !cert.checkIP(config.hostname)
            )
                return false;
            const parent =
                certificate.issuerCert &&
                certificate.issuerCert.data !== certificate.data
                    ? certificate.issuerCert
                    : null;
            const issuer = parent ? new X509Certificate(parent.data) : pinned;
            if (
                !issuer ||
                !issuer.ca ||
                !cert.checkIssued(issuer) ||
                !cert.verify(issuer.publicKey) ||
                now < Date.parse(issuer.validFrom) ||
                now > Date.parse(issuer.validTo)
            )
                return false;
            if (
                issuer.fingerprint256.replaceAll(':', '').toLowerCase() ===
                config.caSha256.toLowerCase()
            )
                return true;
            if (!parent) return false;
            certificate = parent;
        }
    } catch {
        return false;
    }
    return false;
}
function assertStatus(value, config) {
    if (
        !value.ready ||
        value.instance !== config.instance ||
        value.demo !== config.demo ||
        value.terminals !== 3
    )
        throw new Error('El servidor no corresponde a esta instalación.');
}
module.exports = { connection, allowed, trusted, assertStatus };
