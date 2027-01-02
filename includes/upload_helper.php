<?php
// Validate and store a user's uploaded profile avatar image
function uploadUserAvatar(array $file, int $userId, ?string $oldPath = null): array {
    // Reject uploads that failed during PHP transfer
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal memuat naik fail gambar.'];
    }

    // Enforce a 2MB maximum file size limit
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Saiz gambar maksimum ialah 2MB.'];
    }

    // Detect real MIME type from file contents rather than trusting extension
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format dibenarkan: JPG, PNG, atau WEBP sahaja.'];
    }

    // Ensure the avatar destination folder exists
    $uploadDir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'error' => 'Folder muat naik tidak dapat dicipta.'];
    }

    // Generate a unique filename and move the uploaded file into place
    $filename = 'user_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destAbs = $uploadDir . '/' . $filename;
    $destRel = 'uploads/avatars/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
        return ['ok' => false, 'error' => 'Tidak dapat menyimpan fail ke pelayan.'];
    }

    // Clean up the previous avatar file if it lived in uploads/avatars/
    if ($oldPath && strpos($oldPath, 'uploads/avatars/') === 0) {
        $oldAbs = __DIR__ . '/../' . $oldPath;
        if (is_file($oldAbs)) {
            @unlink($oldAbs);
        }
    }

    return ['ok' => true, 'path' => $destRel];
}