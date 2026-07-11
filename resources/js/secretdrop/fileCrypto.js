// resources/js/secretdrop/fileCrypto.js
//
// Zero-knowledge FILE crypto for SecretDrop (spec: client-crypto / Slice 3).
//
// Files are encrypted in the browser with the SAME Layer-1 AES-256-GCM dataKey
// used for text (Slice 2). Each file's blob is stored as `iv(12) || ciphertext`
// so the client can recover the IV on download without the server keeping a
// separate column. Chunks are raw slices of that blob for resumable upload.
//
// The dataKey lives ONLY in the URL fragment (#dataKey) and is NEVER sent to the
// server. The blob's sha256 (computed here) is the integrity checksum stored in
// secret_files.checksum; the server verifies it on finalize.

import { bytesToBase64, base64ToBytes, bytesToBase64Url } from './crypto.js';

const AES_KEY_BITS = 256;
const IV_BYTES = 12; // 96-bit IV recommended for AES-GCM
const ALGO = 'AES-GCM';

async function importAesKey(keyBytes) {
  return crypto.subtle.importKey('raw', keyBytes, { name: ALGO }, false, ['encrypt', 'decrypt']);
}

/**
 * Encrypt a File with an existing Layer-1 dataKey (raw bytes).
 * @returns {Promise<{ iv: Uint8Array, ciphertext: Uint8Array }>}
 */
export async function encryptFileWithKey(file, keyBytes) {
  const iv = crypto.getRandomValues(new Uint8Array(IV_BYTES));
  const key = await importAesKey(keyBytes);
  const plain = new Uint8Array(await file.arrayBuffer());
  const ciphertext = new Uint8Array(
    await crypto.subtle.encrypt({ name: ALGO, iv }, key, plain)
  );
  return { iv, ciphertext };
}

/**
 * Encrypt a text payload with an existing Layer-1 dataKey (raw bytes).
 * Returns base64 ciphertext + iv for the server's secret row (so a secret can
 * carry both text and files under one dataKey).
 * @returns {Promise<{ ciphertext: string, iv: string }>}
 */
export async function encryptTextWithKey(plaintext, keyBytes) {
  const iv = crypto.getRandomValues(new Uint8Array(IV_BYTES));
  const key = await importAesKey(keyBytes);
  const ciphertext = new Uint8Array(
    await crypto.subtle.encrypt({ name: ALGO, iv }, key, new TextEncoder().encode(plaintext))
  );
  return { ciphertext: bytesToBase64(ciphertext), iv: bytesToBase64(iv) };
}

/**
 * Build the stored blob = iv(12) || ciphertext. The client splits the first 12
 * bytes off as the IV on download.
 * @param {Uint8Array} iv
 * @param {Uint8Array} ciphertext
 * @returns {Uint8Array}
 */
export function buildFileBlob(iv, ciphertext) {
  const blob = new Uint8Array(IV_BYTES + ciphertext.length);
  blob.set(iv, 0);
  blob.set(ciphertext, IV_BYTES);
  return blob;
}

/**
 * Split a blob into chunks of at most `chunkSize` bytes (for resumable upload).
 * @param {Uint8Array} blob
 * @param {number} chunkSize
 * @returns {Uint8Array[]}
 */
export function chunkBlob(blob, chunkSize) {
  const chunks = [];
  for (let off = 0; off < blob.length; off += chunkSize) {
    chunks.push(blob.subarray(off, Math.min(off + chunkSize, blob.length)));
  }
  return chunks;
}

/**
 * sha256 of arbitrary bytes, lowercase hex (matches PHP hash('sha256', ...)).
 * @param {Uint8Array} bytes
 * @returns {Promise<string>}
 */
export async function sha256Hex(bytes) {
  const digest = await crypto.subtle.digest('SHA-256', bytes);
  return [...new Uint8Array(digest)]
    .map((b) => b.toString(16).padStart(2, '0'))
    .join('');
}

/**
 * Decrypt a downloaded file blob using the fragment dataKey.
 * @param {Uint8Array} blob iv(12) || ciphertext
 * @param {Uint8Array} keyBytes
 * @returns {Promise<Uint8Array>} plaintext bytes
 */
export async function decryptFileBlob(blob, keyBytes) {
  const iv = blob.subarray(0, IV_BYTES);
  const ciphertext = blob.subarray(IV_BYTES);
  const key = await importAesKey(keyBytes);
  const plain = await crypto.subtle.decrypt({ name: ALGO, iv }, key, ciphertext);
  return new Uint8Array(plain);
}

export { bytesToBase64Url, base64ToBytes };
