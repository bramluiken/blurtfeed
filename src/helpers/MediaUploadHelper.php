<?php

namespace BlurtFeed\Helpers;

use BlurtFeed\Core\Response;
use BlurtFeed\Core\Security;

class MediaUploadHelper {
    /**
     * Handle media file uploads from $_FILES
     *
     * @param int $maxFiles Maximum number of files allowed
     * @return array Array of uploaded file URLs
     */
    public static function handleUpload(int $maxFiles = 4): array {
        if (empty($_FILES['media']['name'][0])) {
            return [];
        }

        $uploadedFiles = [];
        $files = $_FILES['media'];
        $fileCount = count($files['name']);

        if ($fileCount > $maxFiles) {
            Response::error('Maximum ' . $maxFiles . ' images allowed');
        }

        for ($i = 0; $i < $fileCount; $i++) {
            // Reconstruct single file array for Security helper
            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];

            // Use Security class for validation and AVIF conversion
            $result = Security::validateAndConvertUpload($file);

            if (!$result['valid']) {
                Response::error($result['error']);
            }

            $uploadedFiles[] = $result['url'];
        }

        return $uploadedFiles;
    }
}
