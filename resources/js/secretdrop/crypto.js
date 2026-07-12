// resources/js/secretdrop/crypto.js
//
// Zero-knowledge client crypto for SecretDrop (spec: client-crypto).
//
// Layer-1 (Slice 2): the browser generates a 256-bit AES-GCM dataKey, encrypts
// the plaintext locally, and POSTs ONLY { ciphertext, iv } to the server. The
// dataKey is handed to the recipient exclusively through the URL FRAGMENT
// (#dataKey). Per HTTP semantics the fragment is NEVER sent to the server, so
// the operator cannot decrypt stored secrets.
//
// KEY HANDOFF (fragment): the share URL is
//     https://host/s/{id}#{dataKey}
// The server stores only ciphertext + iv and returns just { id }; the client
// appends the fragment. The decryption key therefore lives only in the
// recipient's browser address bar / clipboard and is stripped before any
// network request. NEVER log the full URL with its fragment.
//
// Layer-2 password wrapping is implemented below (Slice 5). When a password is
// set, the browser ALSO derives a key from it (PBKDF2, 310k iters, SHA-256) and
// uses that key to AES-256-GCM *wrap* the dataKey. The server stores only the
// wrapped_key + wrap_iv + salt (plus a client-computed gate verifier). The
// password and the dataKey NEVER leave the browser. This is REAL crypto, not a
// gate/security theater: the server cannot decrypt even though it gates access.

const AES_KEY_BITS = 256;
const IV_BYTES = 12; // 96-bit IV recommended for AES-GCM
const ALGO = 'AES-GCM';

const encoder = new TextEncoder();
const decoder = new TextDecoder();

// ---- base64 / base64url helpers -------------------------------------------

export function bytesToBase64(bytes) {
  let binary = '';
  const chunk = 0x8000;
  for (let i = 0; i < bytes.length; i += chunk) {
    binary += String.fromCharCode.apply(null, bytes.subarray(i, i + chunk));
  }
  return btoa(binary);
}

export function base64ToBytes(base64) {
  const binary = atob(base64);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
  return bytes;
}

export function bytesToBase64Url(bytes) {
  return bytesToBase64(bytes).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

export function base64UrlToBytes(b64url) {
  let b64 = b64url.replace(/-/g, '+').replace(/_/g, '/');
  while (b64.length % 4) b64 += '=';
  return base64ToBytes(b64);
}

// ---- key generation --------------------------------------------------------

/**
 * Generate a fresh 256-bit dataKey as raw bytes.
 * @returns {Uint8Array} 32 random bytes (CSPRNG via crypto.getRandomValues).
 */
export function generateDataKeyBytes() {
  return crypto.getRandomValues(new Uint8Array(AES_KEY_BITS / 8));
}

// ---- AES-256-GCM -----------------------------------------------------------

async function importDataKey(keyBytes) {
  return crypto.subtle.importKey('raw', keyBytes, { name: ALGO }, false, ['encrypt', 'decrypt']);
}

/**
 * Encrypt plaintext with a freshly generated dataKey (Layer-1).
 * @param {string} plaintext
 * @returns {Promise<{ ciphertext: string, iv: string, dataKey: string }>}
 *   ciphertext/iv are base64 (server storage format); dataKey is base64url
 *   (placed in the URL fragment, never sent to the server).
 */
export async function encryptText(plaintext) {
  const keyBytes = generateDataKeyBytes();
  const iv = crypto.getRandomValues(new Uint8Array(IV_BYTES));
  const cryptoKey = await importDataKey(keyBytes);

  const cipherBuffer = await crypto.subtle.encrypt(
    { name: ALGO, iv },
    cryptoKey,
    encoder.encode(plaintext)
  );

  return {
    ciphertext: bytesToBase64(new Uint8Array(cipherBuffer)),
    iv: bytesToBase64(iv),
    dataKey: bytesToBase64Url(keyBytes), // goes into #fragment only
  };
}

/**
 * Decrypt stored ciphertext using the fragment dataKey (Layer-1).
 * @param {string} ciphertext base64
 * @param {string} iv base64
 * @param {string} dataKey base64url (from location.hash)
 * @returns {Promise<string>} plaintext
 */
export async function decryptText(ciphertext, iv, dataKey) {
  const keyBytes = base64UrlToBytes(dataKey);
  const cryptoKey = await importDataKey(keyBytes);

  const plainBuffer = await crypto.subtle.decrypt(
    { name: ALGO, iv: base64ToBytes(iv) },
    cryptoKey,
    base64ToBytes(ciphertext)
  );

  return decoder.decode(plainBuffer);
}

// ---- share URL --------------------------------------------------------------

/**
 * Build the share URL. The dataKey is placed ONLY in the fragment (#dataKey)
 * which the browser strips before any request. Never log the returned string.
 * @param {string} id server-returned secret id
 * @param {string} dataKey base64url
 * @param {string} [host] optional origin; defaults to current origin
 */
export function buildShareUrl(id, dataKey, host = window.location.origin) {
  return `${host}/s/${encodeURIComponent(id)}#${dataKey}`;
}

// ---------------------------------------------------------------------------
// Layer-2 password wrapping (Slice 5) — REAL crypto, NOT a gate/security theater.
//
// When a password is set, the browser ALSO derives a key from it (PBKDF2,
// 310k iters, SHA-256) and uses that key to AES-256-GCM *wrap* the dataKey.
// The server stores only the wrapped_key + wrap_iv + salt (plus a client-
// computed gate verifier). The password and the dataKey NEVER leave the
// browser. To open the secret, the recipient re-derives the password key,
// unwraps the dataKey, then decrypts the payload with Layer-1.
//
// The server's `password_hash` is a one-way GATE verifier
// (SHA-256(PBKDF2(password, salt))) — it proves password knowledge without the
// server ever seeing the password. It is NOT the encryption key, so the server
// still cannot decrypt even though it can gate.
// ---------------------------------------------------------------------------

const PBKDF2_ITERATIONS = 310000; // tunable; ~310k per OWASP 2023 guidance
const SALT_BYTES = 16; // 128-bit salt for PBKDF2

export function generateSaltBytes() {
  return crypto.getRandomValues(new Uint8Array(SALT_BYTES));
}

/** Derive the password key (key2) via PBKDF2. Runs only in the browser. */
async function derivePasswordKey(password, saltBytes) {
  const baseKey = await crypto.subtle.importKey(
    'raw',
    encoder.encode(password),
    { name: 'PBKDF2' },
    false,
    ['deriveKey']
  );
  return crypto.subtle.deriveKey(
    {
      name: 'PBKDF2',
      salt: saltBytes,
      iterations: PBKDF2_ITERATIONS,
      hash: 'SHA-256',
    },
    baseKey,
    { name: ALGO, length: AES_KEY_BITS },
    false,
    ['encrypt', 'decrypt']
  );
}

/**
 * Wrap the dataKey under a password-derived key (Layer-2).
 * @param {Uint8Array} dataKeyBytes raw 32-byte dataKey (Layer-1).
 * @returns {Promise<{ wrapped_key: string, wrap_iv: string }>} base64-encoded.
 */
export async function wrapDataKey(dataKeyBytes, password, saltBytes) {
  const pwKey = await derivePasswordKey(password, saltBytes);
  const wrapIv = crypto.getRandomValues(new Uint8Array(IV_BYTES));
  const wrapped = await crypto.subtle.encrypt(
    { name: ALGO, iv: wrapIv },
    pwKey,
    dataKeyBytes
  );
  return {
    wrapped_key: bytesToBase64(new Uint8Array(wrapped)),
    wrap_iv: bytesToBase64(wrapIv),
  };
}

/**
 * Recover the dataKey from its password-wrapped blob (Layer-2 view flow).
 * Runs entirely in the browser: the password and dataKey never touch the server.
 * @returns {Promise<Uint8Array>} raw dataKey bytes.
 */
export async function unwrapDataKey(password, wrappedKeyB64, wrapIvB64, saltB64) {
  const saltBytes = base64ToBytes(saltB64);
  const pwKey = await derivePasswordKey(password, saltBytes);
  const dataKeyBuffer = await crypto.subtle.decrypt(
    { name: ALGO, iv: base64ToBytes(wrapIvB64) },
    pwKey,
    base64ToBytes(wrappedKeyB64)
  );
  return new Uint8Array(dataKeyBuffer);
}

/**
 * One-way gate verifier: proves knowledge of the password without revealing it.
 * Computed client-side as SHA-256(PBKDF2(password, salt)). The server stores this
 * and compares it constant-time on unlock. It is NOT the encryption key.
 * @param {string} password
 * @param {string} saltB64 base64 salt (the same salt used for the wrap).
 */
export async function deriveGateVerifier(password, saltB64) {
  const saltBytes = base64ToBytes(saltB64);
  const baseKey = await crypto.subtle.importKey(
    'raw',
    encoder.encode(password),
    { name: 'PBKDF2' },
    false,
    ['deriveBits']
  );
  // Derive the same 256-bit PBKDF2 secret as the wrapping key, but as raw bits
  // (no extractable AES key needed). SHA-256 of these bits equals
  // SHA-256(exportKey(raw, pwKey)) used previously — server comparison unchanged.
  const bits = await crypto.subtle.deriveBits(
    {
      name: 'PBKDF2',
      salt: saltBytes,
      iterations: PBKDF2_ITERATIONS,
      hash: 'SHA-256',
    },
    baseKey,
    AES_KEY_BITS
  );
  return bytesToBase64(new Uint8Array(await crypto.subtle.digest('SHA-256', bits)));
}

/**
 * Full two-layer encrypt: Layer-1 payload + Layer-2 password wrap.
 * Returns ONLY what the server should store. The dataKey itself is NOT returned
 * or transmitted — it stays in memory and is discarded by the caller.
 * @returns {Promise<{ ciphertext, iv, wrapped_key, wrap_iv, salt, password_hash }>}
 */
export async function encryptTextWithPassword(plaintext, password) {
  const keyBytes = generateDataKeyBytes();
  const iv = crypto.getRandomValues(new Uint8Array(IV_BYTES));
  const cryptoKey = await importDataKey(keyBytes);
  const cipherBuffer = await crypto.subtle.encrypt(
    { name: ALGO, iv },
    cryptoKey,
    encoder.encode(plaintext)
  );
  const saltBytes = generateSaltBytes();
  const { wrapped_key, wrap_iv } = await wrapDataKey(keyBytes, password, saltBytes);
  const password_hash = await deriveGateVerifier(password, bytesToBase64(saltBytes));
  return {
    ciphertext: bytesToBase64(new Uint8Array(cipherBuffer)),
    iv: bytesToBase64(iv),
    wrapped_key,
    wrap_iv,
    salt: bytesToBase64(saltBytes),
    password_hash,
  };
}

/** Decrypt using an already-recovered dataKey (Layer-1 primitive on raw bytes). */
export async function decryptTextFromKeyBytes(ciphertext, iv, dataKeyBytes) {
  const cryptoKey = await importDataKey(dataKeyBytes);
  const plainBuffer = await crypto.subtle.decrypt(
    { name: ALGO, iv: base64ToBytes(iv) },
    cryptoKey,
    base64ToBytes(ciphertext)
  );
  return decoder.decode(plainBuffer);
}

/**
 * Convenience: decrypt a password-protected payload client-side. Re-derives the
 * password key, unwraps the dataKey, then Layer-1 decrypts. The password and
 * dataKey never leave this function.
 * @returns {Promise<string>} plaintext.
 */
export async function decryptTextWithPassword(
  ciphertext, iv, password, wrappedKeyB64, wrapIvB64, saltB64
) {
  const dataKeyBytes = await unwrapDataKey(password, wrappedKeyB64, wrapIvB64, saltB64);
  return decryptTextFromKeyBytes(ciphertext, iv, dataKeyBytes);
}
