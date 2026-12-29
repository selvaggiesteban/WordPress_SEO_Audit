<?php
/**
 * WebP Converter - Local conversion when GD library is available.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_WebP_Converter
{

    /**
     * Check if local conversion is possible
     */
    public function is_available()
    {
        return function_exists('imagecreatefromjpeg')
            && function_exists('imagewebp');
    }

    /**
     * Convert an image file to WebP
     * Returns WebP image data as string, or false on failure.
     */
    public function convert($file_path, $quality = 80, $max_width = 1200, $max_size_kb = 200)
    {
        if (!$this->is_available()) {
            return false;
        }

        if (!file_exists($file_path)) {
            return false;
        }

        // Detect image type
        $image_info = @getimagesize($file_path);
        if (!$image_info) {
            return false;
        }

        $mime = $image_info['mime'];
        $image = null;

        switch ($mime) {
            case 'image/jpeg':
                $image = @imagecreatefromjpeg($file_path);
                break;
            case 'image/png':
                $image = @imagecreatefrompng($file_path);
                break;
            case 'image/gif':
                $image = @imagecreatefromgif($file_path);
                break;
            case 'image/webp':
                // Already WebP — just optimize
                $image = @imagecreatefromwebp($file_path);
                break;
            case 'image/bmp':
                if (function_exists('imagecreatefrombmp')) {
                    $image = @imagecreatefrombmp($file_path);
                }
                break;
            default:
                return false;
        }

        if (!$image) {
            return false;
        }

        // Resize if too wide
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $max_width) {
            $ratio = $max_width / $width;
            $new_height = intval($height * $ratio);
            $resized = imagecreatetruecolor($max_width, $new_height);

            // Preserve transparency for PNG
            if ($mime === 'image/png') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }

            imagecopyresampled($resized, $image, 0, 0, 0, 0, $max_width, $new_height, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        // Convert to WebP
        ob_start();
        imagewebp($image, null, $quality);
        $webp_data = ob_get_clean();
        imagedestroy($image);

        // Check file size and reduce quality if needed
        $current_quality = $quality;
        while (strlen($webp_data) > $max_size_kb * 1024 && $current_quality > 30) {
            $current_quality -= 5;
            $image = @imagecreatefromstring($webp_data); // Re-create from current data
            if (!$image)
                break;
            ob_start();
            imagewebp($image, null, $current_quality);
            $webp_data = ob_get_clean();
            imagedestroy($image);
        }

        return $webp_data ?: false;
    }

    /**
     * Convert and save to a file
     */
    public function convert_file($input_path, $output_path = null, $quality = 80)
    {
        if (!$output_path) {
            $output_path = preg_replace('/\.[a-zA-Z]+$/', '.webp', $input_path);
        }

        $webp_data = $this->convert($input_path, $quality);
        if ($webp_data) {
            file_put_contents($output_path, $webp_data);
            return $output_path;
        }

        return false;
    }
}
