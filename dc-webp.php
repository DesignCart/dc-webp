<?php
/**
 * Plugin Name: DC Webp
 * Description: Automatic image conversion to WebP format on first display. If the image doesn’t exist in WebP version — it will be generated automatically.
 * Author: Design Cart
 * Version: 1.0.0
 * License: GPL2
 */

if (!defined('ABSPATH')) exit;

class DC_Webp {

	public function __construct() {
		add_filter('wp_get_attachment_image_src', [$this, 'maybe_convert_to_webp'], 10, 3);
	}

	public function maybe_convert_to_webp($image, $attachment_id, $size) {
		if (!is_array($image) || empty($image[0])) return $image;

		$url  = $image[0];
		$path = $this->url_to_path($url);
		if (!$path || !file_exists($path)) return $image;

		$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		if ($ext === 'webp') return $image;

		$webp_path = preg_replace('/\.[^.]+$/', '.webp', $path);
		$webp_url  = preg_replace('/\.[^.]+$/', '.webp', $url);

		if (file_exists($webp_path)) {
			$image[0] = $webp_url;
			return $image;
		}

		if ($this->convert_to_webp($path, $webp_path, $ext)) {
			$image[0] = $webp_url;
		}

		return $image;
	}

	private function convert_to_webp($src, $dest, $ext) {
		if (!file_exists($src)) return false;

		switch ($ext) {
			case 'jpeg':
			case 'jpg':
				$img = imagecreatefromjpeg($src);
				break;
			case 'png':
				$img = imagecreatefrompng($src);
				imagepalettetotruecolor($img);
				imagealphablending($img, true);
				imagesavealpha($img, true);
				break;
			default:
				return false;
		}

		if (!$img) return false;

		$result = imagewebp($img, $dest, 85);
		imagedestroy($img);
		return $result;
	}

	private function url_to_path($url) {
		$upload_dir = wp_get_upload_dir();
		if (strpos($url, $upload_dir['baseurl']) !== false) {
			return str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $url);
		}
		return false;
	}
}

new DC_Webp();
