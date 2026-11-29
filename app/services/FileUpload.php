<?php
/**
 * File Upload Service
 * Handles secure file uploads with validation, type checking, and storage
 */
class FileUpload
{
    private array $errors   = [];
    private array $allowed  = [];
    private int   $maxSize  = 5242880; // 5 MB
    private string $uploadDir = '';

    public function __construct(array $allowedTypes = [], int $maxSize = 0)
    {
        $this->allowed   = $allowedTypes ?: ALLOWED_IMAGES;
        $this->maxSize   = $maxSize ?: MAX_UPLOAD_SIZE;
        $this->uploadDir = UPLOAD_PATH;
    }

    /**
     * Upload a single file
     *
     * @param array  $file      $_FILES['field']
     * @param string $subDir    Subdirectory within uploads/ (e.g. 'patients')
     * @param string $prefix    Optional filename prefix
     * @return string|null      Relative path on success, null on failure
     */
    public function upload(array $file, string $subDir = '', string $prefix = ''): ?string
    {
        $this->errors = [];

        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->uploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE);
            return null;
        }

        // Validate size
        if ($file['size'] > $this->maxSize) {
            $mb = round($this->maxSize / 1048576, 1);
            $this->errors[] = "File size exceeds the maximum allowed size of {$mb} MB.";
            return null;
        }

        // Validate extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowed)) {
            $this->errors[] = "File type '.{$ext}' is not allowed. Allowed: " . implode(', ', $this->allowed);
            return null;
        }

        // Validate MIME type (secondary check)
        $mime = mime_content_type($file['tmp_name']);
        if (!$this->isAllowedMime($mime, $ext)) {
            $this->errors[] = "File MIME type '{$mime}' is not allowed.";
            return null;
        }

        // Build destination
        $dir = $this->uploadDir . ($subDir ? '/' . trim($subDir, '/') : '');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = ($prefix ? $prefix . '_' : '') . uniqid() . '_' . time() . '.' . $ext;
        $dest     = $dir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $this->errors[] = 'Failed to move uploaded file.';
            return null;
        }

        // Return relative URL path
        return ($subDir ? $subDir . '/' : '') . $filename;
    }

    /**
     * Delete a previously uploaded file
     */
    public function delete(string $relativePath): bool
    {
        if (empty($relativePath)) {
            return false;
        }

        $full = $this->uploadDir . '/' . ltrim($relativePath, '/');
        if (file_exists($full)) {
            return unlink($full);
        }

        return false;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    private function isAllowedMime(string $mime, string $ext): bool
    {
        $map = [
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'gif'  => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf'  => ['application/pdf'],
            'doc'  => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        ];

        $allowed = $map[$ext] ?? [];
        return empty($allowed) || in_array($mime, $allowed);
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE   => 'File exceeds the upload_max_filesize directive.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds the MAX_FILE_SIZE directive in the form.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the upload.',
            default               => 'Unknown upload error.',
        };
    }
}
