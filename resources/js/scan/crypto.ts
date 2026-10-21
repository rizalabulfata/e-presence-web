/**
 * Normalize RFID UID into uppercase alphanumeric string.
 */
export function normalizeUid(rawUid: string): string {
    return rawUid.replace(/[^A-Za-z0-9]/g, '').toUpperCase().trim();
}

/**
 * Compute cryptographic HMAC-SHA256 signature using browser WebCrypto API.
 * Exactly matches PHP hash_hmac('sha256', $normalizedUid, $pepper).
 */
export async function computeClientHmac(rawUid: string, pepper: string): Promise<string> {
    const normalized = normalizeUid(rawUid);
    const enc = new TextEncoder();

    const key = await crypto.subtle.importKey(
        'raw',
        enc.encode(pepper),
        { name: 'HMAC', hash: 'SHA-256' },
        false,
        ['sign']
    );

    const signature = await crypto.subtle.sign('HMAC', key, enc.encode(normalized));
    const hashArray = Array.from(new Uint8Array(signature));

    return hashArray.map((byte) => byte.toString(16).padStart(2, '0')).join('');
}
