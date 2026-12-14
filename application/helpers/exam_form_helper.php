<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('exam_form_upload_url')) {
	function exam_form_upload_url($ref_no, $filename)
	{
		$ref_no = basename(str_replace('\\', '/', trim((string) $ref_no)));
		$filename = trim(str_replace('\\', '/', (string) $filename));

		if ($ref_no === '' || $filename === '') {
			return '';
		}

		$filename = preg_replace('#^(?:\./)?uploads/exam_form/#i', '', ltrim($filename, '/'));
		if ($filename === '') {
			return '';
		}

		$segments = explode('/', $filename);
		foreach ($segments as $segment) {
			if ($segment === '' || $segment === '.' || $segment === '..') {
				return '';
			}
		}

		if (count($segments) === 1) {
			array_unshift($segments, $ref_no);
		} elseif ($segments[0] !== $ref_no) {
			return '';
		}

		$encoded_segments = array_map('rawurlencode', $segments);
		return base_url('uploads/exam_form/' . implode('/', $encoded_segments));
	}
}

if (!function_exists('exam_form_upload_is_pdf')) {
	function exam_form_upload_is_pdf($filename)
	{
		$filename = str_replace('\\', '/', trim((string) $filename));
		return strtolower(pathinfo(parse_url($filename, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'pdf';
	}
}
