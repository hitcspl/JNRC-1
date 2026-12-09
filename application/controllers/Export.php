<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Export extends CI_Controller {
	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->load->library('session');
		$this->load->model('Export_model','export');
	}
	public function index()
	{
		$data['exam_form_list'] = $this->export->examList();
		$this->load->view('admin/exam_form_list',$data);
	}
    public function createXLS($session_id = NULL)
    {
		if ($this->session->userdata('role_admin') !== 'admin') {
			redirect('adminjnrc', 'refresh');
			return;
		}
		if ($session_id === NULL) {
			$session = $this->db->order_by('id', 'ASC')->limit(1)->get('batch_session_tb')->row_array();
		} elseif (ctype_digit((string) $session_id)) {
			$session = $this->db->where('id', (int) $session_id)->get('batch_session_tb')->row_array();
		} else {
			show_404();
			return;
		}
		if (empty($session)) {
			show_404();
			return;
		}
		$batch_session = $session['current_session'];
		$this->load->model('Internal_marks_model');
		$course_names = array(
			'1st Year ANM',
			'2nd Year ANM',
			'1st Year GNM',
			'2nd Year GNM',
			'3rd Year GNM'
		);
		$course_groups = array();
		$practical_subject_columns = array();
		$component_fields = array(
			'practical' => array('suffix' => 'practical_marks', 'label' => 'Practical Marks'),
			'theory' => array('suffix' => 'theory_marks', 'label' => 'Internship Theory Marks'),
			'internship' => array('suffix' => 'term_marks', 'label' => 'Internship Term Marks')
		);
		foreach ($course_names as $course) {
			$course_groups[$course] = $this->export->Get_exam_data('exam_form_tb', $batch_session, $course);
			$subjects = $this->Internal_marks_model->get_enabled_exam_subjects($batch_session, $course);
			foreach ($subjects as $subject) {
				$subject_key = $this->Internal_marks_model->normalize_exam_subject_name($subject['subject_name']);
				if ($subject_key !== '') {
					foreach ($subject['components'] as $component => $assessment) {
						if (!isset($component_fields[$component])) {
							continue;
						}
						$column_key = strtolower(trim($course)) . '|' . $subject_key . '|' . $component;
						$practical_subject_columns[$column_key] = array(
							'course' => $course,
							'subject_name' => $subject['subject_name'],
							'component_label' => $component_fields[$component]['label'],
							'component' => $component
						);
					}
				}
			}
		}
		foreach ($practical_subject_columns as $column_key => $column) {
			$practical_subject_columns[$column_key]['header'] = $column['course'] . ' - ' . $column['subject_name'];
		}
		$jnrc_url = 'https://jnrcranchi.com/uploads/exam_form/';
		$headers = array(
			'#',
			'School Code',
			'Course',
			'Name',
			'Reference No.',
			'Date of Birth',
			"Father's Name",
			"Mother's Name",
			'Aadhar',
			'Training School',
			'Medium Exam',
			'Image',
			'CML Rank'
		);
		foreach ($practical_subject_columns as $column) {
			$headers[] = $column['component_label'] . ' - ' . $column['header'];
		}

		$output = "<table class='table' border='1'><thead><tr>";
		foreach ($headers as $header) {
			$output .= "<th style='background-color:#c7c7c7;'>" . html_escape($header) . "</th>";
		}
		$output .= "</tr></thead><tbody>";

		foreach ($course_groups as $course => $group) {
			$i = 1;
			foreach ($group as $item) {
				$image_url = $jnrc_url . $item->ref_no . '/' . $item->img1;
				$values = array(
					$i,
					$item->issue_by,
					$item->course,
					$item->name,
					$item->ref_no,
					$item->dob,
					$item->father_name,
					$item->mother_name,
					$item->aadhar,
					$item->train_school,
					$item->medium_exam,
					$image_url,
					$item->cmlrank
				);
				$output .= "<tr>";
				foreach ($values as $value) {
					$output .= "<td style='text-align:center;'>" . html_escape($value) . "</td>";
				}
				$marks_by_subject = array();
				for ($slot = 1; $slot <= 8; $slot++) {
					$subject_field = 'sub_' . $slot;
					$subject = isset($item->$subject_field) ? trim((string) $item->$subject_field) : '';
					if ($subject !== '') {
						$subject_key = $this->Internal_marks_model->normalize_exam_subject_name($subject);
						foreach ($component_fields as $component => $field_config) {
							$mark_field = $subject_field . '_' . $field_config['suffix'];
							$marks_by_subject[strtolower(trim($course)) . '|' . $subject_key . '|' . $component] = isset($item->$mark_field)
								? $item->$mark_field
								: '';
						}
					}
				}
				foreach ($practical_subject_columns as $subject_key => $column) {
					$marks = isset($marks_by_subject[$subject_key]) ? $marks_by_subject[$subject_key] : '';
					$output .= "<td style='text-align:center;'>" . html_escape($marks) . "</td>";
				}
				$output .= "</tr>";
				$i++;
			}
		}
		$output .= "</tbody></table>";
		//print_r($output);
		$session_file_name = preg_replace('/[^A-Za-z0-9_-]+/', '_', $batch_session);
		$fileName = "exam_forms_" . $session_file_name . "_" . time() . ".xls";
		header('Content-Type: application/vnd.ms-excel');  
		header('Content-Disposition: attachment;filename="'.$fileName.'"');  
		header('Cache-Control: max-age=0'); 
		//$objWriter->save('php://output'); 
		echo $output;
    }
	
	
	
	
	
	
	
	public function createRenewalXLS()
	{
		$this->load->library("excel");
		$object = new PHPExcel();  
	   
	    $object->setActiveSheetIndex(0);  
	
	    $feedbackInfo = $this->export->renewalList();
	    $output = '';
        $output .= "<table class='table' border='1'>
                <thead>
                        <th style='background-color:#c7c7c7;'>Reg No.</th>  
                        <th style='background-color:#c7c7c7;'>Ref No.</th>      
                        <th style='background-color:#c7c7c7;'>Name</th>  
                        <th style='background-color:#c7c7c7;'>Father's Name</th>
                        <th style='background-color:#c7c7c7;'>Date of Birth</th>
                        <th style='background-color:#c7c7c7;'>Category</th>
                        <th style='background-color:#c7c7c7;'>Aadhar</th>
                        <th style='background-color:#c7c7c7;'>Mobile No.</th>
                        <th style='background-color:#c7c7c7;'>Training School</th>
                        <th style='background-color:#c7c7c7;'>Address</th>
                        <th style='background-color:#c7c7c7;'>Current Post</th>
                        <th style='background-color:#c7c7c7;'>Date Time</th>

                    </thead>
                    <tbody>
                ";

    foreach($feedbackInfo as $item){ 
    	
    $output .= "
            <tr>
                <td style='text-align:center;'>".$item->reg_no."</td>
                <td style='text-align:center;'>".$item->ref_no."</td>
                <td style='text-align:center;'>".$item->name."</td>
                <td style='text-align:center;'>".$item->father_name."</td>
                <td style='text-align:center;'>".$item->dob."</td>
                <td style='text-align:center;'>".$item->category."</td>
                <td style='text-align:center;'>".$item->aadhar_no."</td>
                <td style='text-align:center;'>".$item->mobile_no."</td>
                <td style='text-align:center;'>".$item->school_train."</td>
                <td style='text-align:center;'>".$item->perm_address."</td>
                <td style='text-align:center;'>".$item->place_post."</td>
                <td style='text-align:center;'>".$item->created."</td>

            </tr>";
    }
    $output .= "</tbody>
            </table>
        ";
	    
	
	       $rand = rand(1234, 9898);  
  
	    $fileName = "" . $rand . "_" .time() . ".xls";  
	
	    header('Content-Type: application/vnd.ms-excel');  
	    header('Content-Disposition: attachment;filename="'.$fileName.'"');  
	    header('Cache-Control: max-age=0'); 
	    //$objWriter->save('php://output'); 
	    echo $output;
	}

}