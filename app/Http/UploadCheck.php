<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Checks an uploaded file before it is saved: the extension must be one the
 * form expects, and an image must really be an image. The upload folders
 * are served by the web server, so a file kept under its own name or
 * extension could otherwise be a script that runs there.
 */
final class UploadCheck
{
    public const IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const DOCUMENTS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];

    /**
     * The file's lower-case extension when it is allowed, else null.
     *
     * @param array $file    one entry of $_FILES
     * @param string[] $allowed extensions without the dot
     */
    public static function extension(array $file, array $allowed): ?string
    {
        // (move_uploaded_file(), which saves it, refuses anything not uploaded)
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_file((string) ($file['tmp_name'] ?? ''))) {
            return null;
        }
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        // An image extension must hold an image
        if (in_array($ext, self::IMAGES, true) && @getimagesize((string) $file['tmp_name']) === false) {
            return null;
        }
        return $ext;
    }
}
