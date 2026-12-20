<?php
/* Secure attachment handling. Files live OUTSIDE public access in storage/uploads (deny-all) and are
 * only streamed through role-specific attachment.php scripts after an authorization check. */

const UPLOAD_TYPES = [
    'pdf'  => ['mimes' => ['application/pdf'], 'serve' => 'application/pdf'],
    'jpg'  => ['mimes' => ['image/jpeg'], 'serve' => 'image/jpeg'],
    'jpeg' => ['mimes' => ['image/jpeg'], 'serve' => 'image/jpeg'],
    'png'  => ['mimes' => ['image/png'], 'serve' => 'image/png'],
    'doc'  => ['mimes' => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/cdfv2', 'application/CDFV2', 'application/octet-stream'], 'serve' => 'application/msword'],
    'docx' => ['mimes' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed', 'application/octet-stream'], 'serve' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
];

function ini_to_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '') {
        return 0;
    }
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        // no break
        case 'm': $n *= 1024;
        // no break
        case 'k': $n *= 1024;
    }
    return $n;
}

function upload_limit_bytes(): int
{
    $cfg = max(1, min(10, (int)setting('max_upload_mb', '5'))) * 1048576;
    $ini = array_filter([ini_to_bytes((string)ini_get('upload_max_filesize')), ini_to_bytes((string)ini_get('post_max_size'))]);
    return $ini ? min($cfg, min($ini)) : $cfg;
}

function upload_limit_text(): string
{
    return rtrim(rtrim(number_format(upload_limit_bytes() / 1048576, 1), '0'), '.') . ' MB';
}

function clean_filename(string $name): string
{
    $name = str_replace(["\0", '\\'], '', $name);
    $name = basename(str_replace('/', '_', $name));
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
    $name = trim($name);
    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 150, 'UTF-8');
    } else {
        $name = substr($name, 0, 150);
    }
    return $name === '' ? 'attachment' : $name;
}

function upload_error_text(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'The attachment is too large. Maximum size is ' . upload_limit_text() . '.';
        case UPLOAD_ERR_PARTIAL:
            return 'The attachment was only partially uploaded. Please try again.';
        default:
            return 'The attachment could not be uploaded. Please try again.';
    }
}

/**
 * Validates and stores an optional upload. Returns metadata, or null when nothing was uploaded
 * or validation failed (in which case $errors receives a message).
 */
function process_upload(string $field, array &$errors): ?array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    $f = $_FILES[$field];
    if (is_array($f['error'])) {
        $errors[] = 'Invalid attachment upload.';
        return null;
    }
    if ($f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = upload_error_text((int)$f['error']);
        return null;
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        $errors[] = 'Invalid attachment upload.';
        return null;
    }
    $size = (int)$f['size'];
    if ($size <= 0) {
        $errors[] = 'The attachment is empty.';
        return null;
    }
    if ($size > upload_limit_bytes()) {
        $errors[] = 'The attachment is too large. Maximum size is ' . upload_limit_text() . '.';
        return null;
    }
    $original = clean_filename((string)$f['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!isset(UPLOAD_TYPES[$ext])) {
        $errors[] = 'Only PDF, DOC, DOCX, JPG, JPEG and PNG files are allowed.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, UPLOAD_TYPES[$ext]['mimes'], true)) {
        $errors[] = 'The file content does not match its extension (' . $ext . ').';
        return null;
    }
    if (!upload_structure_ok($ext, $f['tmp_name'])) {
        $errors[] = 'The attachment is not a valid ' . strtoupper($ext) . ' file.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0750, true) && !is_dir(UPLOAD_DIR)) {
        error_log('[ICAN] Cannot create upload directory');
        $errors[] = 'The server could not store the attachment.';
        return null;
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
        $errors[] = 'The server could not store the attachment.';
        return null;
    }
    @chmod(UPLOAD_DIR . '/' . $stored, 0640);
    return ['stored' => $stored, 'original' => $original, 'mime' => UPLOAD_TYPES[$ext]['serve'], 'size' => $size];
}

/** Second line of defence: check real file structure, not only the MIME guess. */
function upload_structure_ok(string $ext, string $path): bool
{
    $head = (string)file_get_contents($path, false, null, 0, 8);
    switch ($ext) {
        case 'pdf':
            return strncmp($head, '%PDF-', 5) === 0;
        case 'jpg':
        case 'jpeg':
        case 'png':
            return @getimagesize($path) !== false;
        case 'doc':
            return strncmp($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0;
        case 'docx':
            if (strncmp($head, "PK", 2) !== 0) {
                return false;
            }
            if (!class_exists('ZipArchive')) {
                return true;
            }
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) {
                return false;
            }
            $ok = $zip->locateName('word/document.xml') !== false;
            $zip->close();
            return $ok;
    }
    return false;
}

function delete_stored_file(?string $stored): void
{
    if ($stored && preg_match('/^[a-f0-9]{32}\.(pdf|jpe?g|png|docx?)$/', $stored)) {
        @unlink(UPLOAD_DIR . '/' . $stored);
    }
}

/** Streams a stored attachment. The caller MUST have authorized access to $g before calling. */
function send_attachment(array $g): void
{
    $stored = (string)($g['attachment_path'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpe?g|png|docx?)$/', $stored)) {
        abort(404, 'Attachment not found.');
    }
    $path = UPLOAD_DIR . '/' . $stored;
    if (!is_file($path)) {
        abort(404, 'Attachment not found.');
    }
    $ext  = strtolower(pathinfo($stored, PATHINFO_EXTENSION));
    $name = clean_filename((string)($g['attachment_original'] ?? $stored));
    $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    header('Content-Type: ' . UPLOAD_TYPES[$ext]['serve']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}
