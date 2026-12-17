<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Exam_form_photo_migration extends CI_Controller
{
	private $target_sessions = array('April 2026', 'October 2026');

	public function __construct()
	{
		parent::__construct();
		if (!$this->input->is_cli_request()) {
			show_404();
			return;
		}
		$this->load->database();
	}

	public function run($mode = 'dry-run', $confirmation = '')
	{
		if (!$this->input->is_cli_request()) {
			show_404();
			return;
		}
		if (!in_array($mode, array('dry-run', 'apply'), TRUE)) {
			$this->write_error('Mode must be dry-run or apply.');
			exit(2);
		}
		if ($mode === 'apply' && $confirmation !== 'APPLY-APR-OCT-2026') {
			$this->write_error('Apply mode requires the confirmation token APPLY-APR-OCT-2026.');
			exit(2);
		}
		if ($mode === 'apply' && !extension_loaded('imagick')) {
			$this->write_error('Apply mode requires the PHP Imagick extension and a working Ghostscript PDF delegate.');
			exit(2);
		}

		$records = $this->db
			->select('id, batch_session, ref_no, img1, img2')
			->from('exam_form_tb')
			->where_in('batch_session', $this->target_sessions)
			->order_by('id', 'ASC')
			->get()
			->result_array();

		$pdf_record_count = 0;
		$pdf_file_count = 0;
		$converted_count = 0;
		$failed_count = 0;

		foreach ($records as $record) {
			$fields = array();
			foreach (array('img1', 'img2') as $field) {
				$filename = isset($record[$field]) ? trim((string) $record[$field]) : '';
				if (strtolower(pathinfo(str_replace('\\', '/', $filename), PATHINFO_EXTENSION)) === 'pdf') {
					$fields[$field] = $filename;
				}
			}
			if (empty($fields)) {
				continue;
			}

			$pdf_record_count++;
			$pdf_file_count += count($fields);
			$replacements = array();
			$created_files = array();
			try {
				foreach ($fields as $field => $filename) {
					$source = $this->resolve_pdf_path($record['ref_no'], $filename);
					if (!$source['ok']) {
						throw new RuntimeException($source['error']);
					}
					if (!$this->has_pdf_signature($source['path'])) {
						throw new RuntimeException('The stored file is not a readable PDF.');
					}

					$hash = hash_file('sha256', $source['path']);
					if ($hash === FALSE) {
						throw new RuntimeException('Could not calculate the source file checksum.');
					}
					$role = $field === 'img1' ? 'candidate-photo' : 'candidate-signature';
					$target_name = $role . '-pdf-' . substr($hash, 0, 16) . '.jpg';
					$target_path = dirname($source['path']) . DIRECTORY_SEPARATOR . $target_name;

					if (is_file($target_path)) {
						if (!$this->is_valid_jpeg($target_path)) {
							throw new RuntimeException('A conversion target already exists but is not a valid JPEG.');
						}
					} else {
						if ($mode === 'apply') {
							$this->convert_first_pdf_page($source['path'], $target_path);
							$created_files[] = $target_path;
						}
					}
					$replacements[$field] = $target_name;
					$this->write_line(
						($mode === 'apply' ? 'Converted' : 'Would convert')
						. ' record ' . (int) $record['id']
						. ' ' . $field
						. ' for ' . $record['batch_session']
					);
				}

				if ($mode === 'apply') {
					if (!$this->db->trans_begin()) {
						throw new RuntimeException('Could not start a database transaction.');
					}
					$this->db
						->where('id', (int) $record['id'])
						->where('batch_session', $record['batch_session']);
					foreach ($fields as $field => $old_filename) {
						$this->db->where($field, $old_filename);
					}
					$this->db->update('exam_form_tb', $replacements);
					if ($this->db->trans_status() === FALSE || $this->db->affected_rows() !== 1) {
						$this->db->trans_rollback();
						throw new RuntimeException('The database row changed or failed to update; no filenames were saved.');
					}
					if (!$this->db->trans_commit()) {
						$this->db->trans_rollback();
						throw new RuntimeException('The database transaction could not be committed.');
					}
					$converted_count += count($replacements);
				}
			} catch (ImagickException $error) {
				$failed_count++;
				$this->remove_created_files($created_files);
				$this->write_error('Record ' . (int) $record['id'] . ': PDF conversion failed: ' . $error->getMessage());
			} catch (RuntimeException $error) {
				$failed_count++;
				$this->remove_created_files($created_files);
				$this->write_error('Record ' . (int) $record['id'] . ': ' . $error->getMessage());
			}
		}

		$this->write_line(
			'Finished ' . $mode . ': ' . $pdf_record_count . ' records, '
			. $pdf_file_count . ' PDF fields, ' . $converted_count
			. ' database fields updated, ' . $failed_count . ' records failed.'
		);
		if ($mode === 'dry-run') {
			$this->write_line('Original PDFs are retained. Run with apply and the confirmation token to make changes.');
			$this->write_line('Apply command: php index.php exam_form_photo_migration run apply APPLY-APR-OCT-2026');
		}
	}

	private function resolve_pdf_path($ref_no, $filename)
	{
		$ref_no = trim(str_replace('\\', '/', (string) $ref_no));
		$filename = ltrim(trim(str_replace('\\', '/', (string) $filename)), '/');
		if (
			$ref_no === ''
			|| strpos($ref_no, '/') !== FALSE
			|| $ref_no === '.'
			|| $ref_no === '..'
			|| $filename === ''
		) {
			return array('ok' => FALSE, 'error' => 'The stored reference or filename is invalid.');
		}

		if (preg_match('#^uploads/exam_form/([^/]+)/(.+)$#i', $filename, $matches)) {
			if ($matches[1] !== $ref_no) {
				return array('ok' => FALSE, 'error' => 'The stored file path does not match the candidate reference.');
			}
			$relative_path = $matches[1] . '/' . $matches[2];
		} elseif (strpos($filename, '/') !== FALSE) {
			if (strpos($filename, $ref_no . '/') !== 0) {
				return array('ok' => FALSE, 'error' => 'The stored file path is outside the candidate upload folder.');
			}
			$relative_path = $filename;
		} else {
			$relative_path = $ref_no . '/' . $filename;
		}

		foreach (explode('/', $relative_path) as $segment) {
			if ($segment === '' || $segment === '.' || $segment === '..') {
				return array('ok' => FALSE, 'error' => 'The stored file path contains an invalid path segment.');
			}
		}

		$upload_root = realpath(FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'exam_form');
		if ($upload_root === FALSE) {
			return array('ok' => FALSE, 'error' => 'The exam-form upload folder does not exist.');
		}
		$path = $upload_root . DIRECTORY_SEPARATOR
			. str_replace('/', DIRECTORY_SEPARATOR, $relative_path);
		$real_path = realpath($path);
		$root_prefix = rtrim($upload_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
		if (
			$real_path === FALSE
			|| !is_file($real_path)
			|| strncasecmp($real_path, $root_prefix, strlen($root_prefix)) !== 0
		) {
			return array('ok' => FALSE, 'error' => 'The source PDF was not found inside the exam-form upload folder.');
		}

		return array('ok' => TRUE, 'path' => $real_path);
	}

	private function has_pdf_signature($path)
	{
		$handle = fopen($path, 'rb');
		if ($handle === FALSE) {
			return FALSE;
		}
		$header = fread($handle, 1024);
		fclose($handle);
		return is_string($header) && strpos($header, '%PDF-') !== FALSE;
	}

	private function convert_first_pdf_page($source_path, $target_path)
	{
		$temp_path = tempnam(dirname($target_path), 'photo-convert-');
		if ($temp_path === FALSE) {
			throw new RuntimeException('Could not create a temporary image file.');
		}

		$pdf = NULL;
		$page = NULL;
		$flattened = NULL;
		$conversion_complete = FALSE;
		try {
			$pdf = new Imagick();
			$pdf->setResolution(150, 150);
			$pdf->readImage($source_path . '[0]');
			$page = $pdf->getImage();
			$page->setImageBackgroundColor(new ImagickPixel('white'));
			$flattened = $page->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
			$page->clear();

			if ($flattened->getImageWidth() > 6000 || $flattened->getImageHeight() > 6000) {
				throw new RuntimeException('The first PDF page is too large to convert safely.');
			}
			$flattened->setImageFormat('jpeg');
			$flattened->setImageCompression(Imagick::COMPRESSION_JPEG);
			$flattened->setImageCompressionQuality(88);
			$flattened->stripImage();
			if (!$flattened->writeImage($temp_path) || !$this->is_valid_jpeg($temp_path)) {
				throw new RuntimeException('The converted output is not a valid JPEG.');
			}
			$conversion_complete = TRUE;
		} finally {
			if ($flattened instanceof Imagick) {
				$flattened->clear();
			}
			if ($page instanceof Imagick) {
				$page->clear();
			}
			if ($pdf instanceof Imagick) {
				$pdf->clear();
			}
			if (!$conversion_complete && is_file($temp_path)) {
				unlink($temp_path);
			}
		}

		if (is_file($target_path)) {
			unlink($temp_path);
			if (!$this->is_valid_jpeg($target_path)) {
				throw new RuntimeException('A conversion target already exists but is not a valid JPEG.');
			}
			return;
		}
		if (!rename($temp_path, $target_path)) {
			unlink($temp_path);
			throw new RuntimeException('Could not move the converted JPEG into the candidate upload folder.');
		}
	}

	private function is_valid_jpeg($path)
	{
		$image = is_file($path) ? @getimagesize($path) : FALSE;
		return is_array($image) && isset($image[2]) && $image[2] === IMAGETYPE_JPEG;
	}

	private function remove_created_files($paths)
	{
		foreach ($paths as $path) {
			if (is_file($path) && !unlink($path)) {
				$this->write_error('Could not remove unreferenced converted file: ' . basename($path));
			}
		}
	}

	private function write_line($message)
	{
		fwrite(STDOUT, $message . PHP_EOL);
	}

	private function write_error($message)
	{
		fwrite(STDERR, $message . PHP_EOL);
	}
}
