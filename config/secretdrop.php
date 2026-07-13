<?php

/*
 * SecretDrop application config (Slice 3).
 *
 * Centralizes the file-upload + signed-download limits so they can be tuned
 * per environment without touching code. Local dev defaults are conservative;
 * production can override via env (e.g. SECRETDROP_FILE_DISK=s3).
 */

return [

    /*
     * Maximum size of a single uploaded file's ciphertext blob (IV + AES-GCM
     * ciphertext), in bytes. The client encrypts locally and uploads the blob;
     * the server never sees the plaintext, so this bounds stored ciphertext.
     */
    'file_max_size' => env('SECRETDROP_FILE_MAX_SIZE', 5 * 1024 * 1024),

    /*
     * Maximum number of files attached to a single secret.
     */
    'file_max_count' => 10,

    /*
     * Chunk size for resumable uploads, in bytes. The client splits each file's
     * ciphertext blob into chunks of this size and uploads them independently so
     * a failed chunk can be retried and an interrupted upload can resume.
     */
    'chunk_size' => 2 * 1024 * 1024, // 2 MB

    /*
     * Filesystem disk used for in-progress upload chunks (temp scratch space).
     * Local dev uses the default `local` disk; production can point elsewhere.
     */
    'upload_disk' => env('SECRETDROP_UPLOAD_DISK', 'local'),

    /*
     * Filesystem disk used for finalized encrypted file blobs. Swap to `s3` in
     * production (env-driven, no code change). For S3, the signed download route
     * should be replaced by Storage::temporaryUrl (documented in SETUP.md).
     */
    'file_disk' => env('SECRETDROP_FILE_DISK', 'local'),

    /*
     * Signed download URL time-to-live, in seconds. Short-lived so a leaked link
     * expires quickly. Invalid/expired signatures are rejected with 403.
     */
    'download_ttl' => 60,

    /*
     * Upload session time-to-live, in seconds. An authorized upload session
     * (opaque token) is valid for this long while chunks are streamed.
     */
    'upload_ttl' => 3600,

];
