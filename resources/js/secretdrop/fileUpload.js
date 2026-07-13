// resources/js/secretdrop/fileUpload.js
//
// Resumable chunked upload orchestration for SecretDrop (spec: secret-storage
// / Slice 3). Wires the client crypto (fileCrypto.js) to the server upload
// protocol (FileUploadController):
//   1. createSession  -> { id, token }
//   2. PUT chunks/{index} for each encrypted chunk (resumable: skip uploaded)
//   3. finalize        -> links secret_files rows
// Then builds the share URL with the Layer-1 dataKey in the #fragment.
//
// The server ONLY ever receives ciphertext; the dataKey stays client-side.

import { generateDataKeyBytes, bytesToBase64Url, buildShareUrl } from './crypto.js';
import {
  encryptFileWithKey,
  encryptTextWithKey,
  buildFileBlob,
  chunkBlob,
  sha256Hex,
} from './fileCrypto.js';

// Must match config('secretdrop.chunk_size').
const CHUNK_SIZE = 2 * 1024 * 1024;

function csrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.content : '';
}

/**
 * PUT one raw chunk with upload progress (XHR exposes progress; fetch does not).
 * @param {string} url
 * @param {Uint8Array} bytes
 * @param {(p: number) => void} onProgress 0..1
 */
function putChunk(url, bytes, onProgress) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('PUT', url);
    xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken());
    xhr.setRequestHeader('Content-Type', 'application/octet-stream');

    if (onProgress) {
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable) onProgress(e.loaded / e.total);
      };
    }

    xhr.onload = () => {
      if (xhr.status >= 200 && xhr.status < 300) {
        resolve(xhr.responseText);
      } else {
        reject(new Error(`Chunk upload failed: HTTP ${xhr.status}`));
      }
    };
    xhr.onerror = () => reject(new Error('Chunk upload network error'));

    xhr.send(bytes);
  });
}

async function postJson(url, body) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
    body: JSON.stringify(body),
  });
  if (!res.ok) throw new Error(`Request failed: HTTP ${res.status}`);
  return res.json();
}

async function getJson(url) {
  const res = await fetch(url, { headers: { 'X-CSRF-TOKEN': csrfToken() } });
  if (!res.ok) throw new Error(`Request failed: HTTP ${res.status}`);
  return res.json();
}

/**
 * Upload a set of files (each encrypted with the SAME Layer-1 key) and an
 * optional text payload under one secret.
 *
 * @param {Object} opts
 * @param {File[]} opts.files
 * @param {string} [opts.text]
 * @param {Object} opts.params create params (title, expiration, maxViews,
 *                 burnAfterRead, burnAfterDownload, password)
 * @param {(fileIndex: number, progress: number) => void} [opts.onFileProgress]
 * @param {(message: string) => void} [opts.onStatus]
 * @returns {Promise<{ id: string, dataKey: string, shareUrl: string }>}
 */
export async function uploadSecret({ files, text, params, onFileProgress, onStatus, maxFileBytes }) {
  if (!files || files.length === 0) {
    throw new Error('At least one file is required for an upload session.');
  }

  // Client-side size gate before spending any upload effort.
  // The encrypted blob includes IV(12) + GCM tag(~16) overhead, so the original
  // file must be smaller than the server's max blob size.
  const safeMax = (maxFileBytes || 5 * 1024 * 1024) - 64;
  for (const file of files) {
    if (file.size > safeMax) {
      throw new Error(`"${file.name}" exceeds the ${Math.round(safeMax / (1024 * 1024) * 10) / 10} MB file size limit.`);
    }
  }

  // One Layer-1 dataKey for ALL files (and optional text). Never sent to server.
  const keyBytes = generateDataKeyBytes();
  const dataKey = bytesToBase64Url(keyBytes);

  // Optional text uses the same key; include its ciphertext in session create.
  let textCipher = null;
  let textIv = null;
  if (text) {
    const enc = await encryptTextWithKey(text, keyBytes);
    textCipher = enc.ciphertext;
    textIv = enc.iv;
  }

  if (onStatus) onStatus('Creating upload session…');
  const session = await postJson('/secrets/uploads/sessions', {
    ...params,
    ciphertext: textCipher,
    iv: textIv,
    fileCount: files.length,
  });
  const { id, token } = session;

  // Resume: ask the server which chunk indices already landed.
  const uploadedSoFar = new Set();
  if (onStatus) onStatus('Checking resume state…');
  try {
    const st = await getJson(`/secrets/uploads/sessions/${token}/status`);
    (st.uploaded || []).forEach((i) => uploadedSoFar.add(i));
  } catch {
    // Treat status failure as "nothing uploaded" and re-upload everything.
  }

  const fileMeta = [];
  let globalIndex = 0;

  for (let f = 0; f < files.length; f++) {
    const file = files[f];
    const { iv, ciphertext } = await encryptFileWithKey(file, keyBytes);
    const blob = buildFileBlob(iv, ciphertext);
    const checksum = await sha256Hex(blob);
    const chunks = chunkBlob(blob, CHUNK_SIZE);
    const fileChunks = chunks.length;

    if (onStatus) onStatus(`Encrypting & uploading "${file.name}"…`);

    for (let c = 0; c < chunks.length; c++, globalIndex++) {
      if (uploadedSoFar.has(globalIndex)) {
        if (onFileProgress) onFileProgress(f, 1);
        continue;
      }
      const url = `/secrets/uploads/sessions/${token}/chunks/${globalIndex}`;
      // eslint-disable-next-line no-await-in-loop
      await putChunk(url, chunks[c], (p) => {
        if (onFileProgress) onFileProgress(f, (c + p) / fileChunks);
      });
    }

    fileMeta.push({
      mime: file.type || 'application/octet-stream',
      size: blob.length, // IV(12) + ciphertext
      chunks: fileChunks,
      checksum,
    });
  }

  if (onStatus) onStatus('Finalizing…');
  await postJson(`/secrets/uploads/sessions/${token}/finalize`, { files: fileMeta });

  const shareUrl = buildShareUrl(id, dataKey);

  return { id, dataKey, shareUrl };
}
