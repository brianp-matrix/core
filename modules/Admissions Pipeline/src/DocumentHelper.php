<?php
namespace Gibbon\Module\AdmissionsPipeline;

/**
 * Shared helpers for document upload validation and path resolution.
 */
class DocumentHelper
{
    /**
     * Validates an uploaded file against a template's rules.
     * Returns null on success, or an error string on failure.
     */
    public static function validateUpload(array $file, array $template): ?string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE   => 'The file exceeds the server upload limit.',
                UPLOAD_ERR_FORM_SIZE  => 'The file exceeds the form upload limit.',
                UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder on server.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION  => 'File upload stopped by server extension.',
            ];
            return $errors[$file['error']] ?? 'Upload error code ' . $file['error'];
        }

        // Extension check
        $originalName = $file['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $accepted = array_map('trim', explode(',', strtolower($template['acceptedFileTypes'] ?? 'pdf,jpg,jpeg,png,doc,docx')));
        if (!in_array($ext, $accepted, true)) {
            return 'File type .' . $ext . ' is not accepted. Allowed types: ' . implode(', ', $accepted) . '.';
        }

        // Size check
        $maxBytes = ($template['maxFileSizeMB'] ?? 5) * 1024 * 1024;
        if ($file['size'] > $maxBytes) {
            return 'File size (' . round($file['size'] / 1048576, 1) . ' MB) exceeds the limit of ' . $template['maxFileSizeMB'] . ' MB.';
        }

        return null;
    }

    /**
     * Generates a safe stored filename: {leadID}_{templateID}_{random}.{ext}
     */
    public static function generateFilename(int $leadID, int $templateID, string $originalName): string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        return $leadID . '_' . $templateID . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    }

    /**
     * Resolves the absolute upload directory from Gibbon settings.
     * Creates it if it does not exist.
     */
    public static function resolveUploadDir(string $gibbonRoot, string $uploadPath): string
    {
        // Normalise: strip leading slash, ensure trailing slash
        $rel  = trim($uploadPath, '/');
        $dir  = rtrim($gibbonRoot, '/') . '/' . $rel . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
            // Drop an index.php to prevent directory listing
            file_put_contents($dir . 'index.php', '<?php // silence');
        }
        return $dir;
    }

    /**
     * Status badge HTML — consistent colours across staff and applicant views.
     */
    public static function statusBadge(string $status): string
    {
        $colours = [
            'Not Submitted' => ['bg' => '#FEF3C7', 'fg' => '#92400E', 'border' => '#FCD34D'],
            'Uploaded'      => ['bg' => '#DBEAFE', 'fg' => '#1E40AF', 'border' => '#93C5FD'],
            'Received'      => ['bg' => '#EDE9FE', 'fg' => '#5B21B6', 'border' => '#C4B5FD'],
            'Verified'      => ['bg' => '#D1FAE5', 'fg' => '#065F46', 'border' => '#6EE7B7'],
            'Rejected'      => ['bg' => '#FEE2E2', 'fg' => '#991B1B', 'border' => '#FCA5A5'],
        ];
        $c = $colours[$status] ?? ['bg' => '#F3F4F6', 'fg' => '#374151', 'border' => '#D1D5DB'];
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;'
             . 'background:' . $c['bg'] . ';color:' . $c['fg'] . ';border:1px solid ' . $c['border'] . '">'
             . htmlspecialchars($status) . '</span>';
    }

    /**
     * Returns the MIME type hint string for the <input accept> attribute.
     */
    public static function acceptAttribute(string $acceptedFileTypes): string
    {
        $mimeMap = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $exts   = array_map('trim', explode(',', strtolower($acceptedFileTypes)));
        $accept = [];
        foreach ($exts as $ext) {
            $accept[] = '.' . $ext;
            if (isset($mimeMap[$ext])) {
                $accept[] = $mimeMap[$ext];
            }
        }
        return implode(',', array_unique($accept));
    }
}
