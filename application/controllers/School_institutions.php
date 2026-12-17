<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class School_institutions extends CI_Controller 
{
	public function __construct()
	{
		parent::__construct();
		$this->load->helper(array('form','url','exam_form'));
		$this->load->library('form_validation');
		$this->load->model('Dashboard_model');
		$this->load->model('Affiliation_model');
		$this->load->model('Model_school_institutions');
		$this->load->model('Internal_marks_model');
	}
	
	
	public function index()
	{
		$this->load->view('institution/login');		
	}
	
	public function institution_verification()
	{
		$course=$this->input->post('course');
		$username=$this->input->post('username');
		$password=$this->input->post('password');

		$login_res=$this->Model_school_institutions->Login_verify($course,$username,$password);
		
				//   echo "<pre>";
    // print_r([
    //     'course'       => $course,
    //     'username'     => $username,
    //     'password'     => $password,
    // ]);
    // print_r($login_res);
    // exit;
    
		if($login_res==true)
		{
			$School_Data=$this->Model_school_institutions->Login_verify_Details($course,$username,$password);
			foreach($School_Data as $userdata)
			{
				$this->session->set_userdata(array(
					'school_course' 	=> 	$course,
					'school_id' 	=> 	$userdata['id'],
					'school_email'	=>	$userdata['email'],
					'school_name'	=>	$userdata['school_name'],
					'school_code'	=>	$userdata['school_code'],
					'loginstatus'	=> '1',
					'role'			=> 'institute',
					
				));	
			}
			redirect(base_url('institution_dashboard'));
		}
		else
		{
			$_SESSION['errmsg']="Login Failed ? Username and Password Wrong.... Please Try Again";
			redirect(base_url('institution_login'));
		}		
	}
	
	public function login_verification()
	{
		if($this->session->userdata('school_code')==null || $this->session->userdata('loginstatus')==null)
		{
			$_SESSION['errmsg']="Login Verification Detail Not Matched...? Please Try Again.";
			redirect(base_url('institution_login'));
		}
	}

	public function refresh_institution_session()
	{
		if (
			empty($this->session->userdata('school_code'))
			|| (string) $this->session->userdata('loginstatus') !== '1'
			|| $this->session->userdata('role') !== 'institute'
		) {
			$this->output
				->set_status_header(401)
				->set_content_type('application/json')
				->set_output(json_encode(array('active' => FALSE)));
			return;
		}

		$this->session->set_userdata('institution_session_heartbeat', time());
		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('active' => TRUE)));
	}

	public function logout_institution()
	{
		$this->session->unset_userdata('school_course');	
		$this->session->unset_userdata('school_id');	
		$this->session->unset_userdata('school_email');	
		$this->session->unset_userdata('school_name');	
		$this->session->unset_userdata('loginstatus');	
		$this->session->unset_userdata('role');	
		redirect(base_url(''));
	}
	
	/*
	-----------------------------------------------------------------------------------------------------
	-----------------------------------------------------------------------------------------------------
	---------------------------------------- Institutions After Login Section ===============================================
	=====================================================================================================
	=====================================================================================================
	*/
	
	public function institution_dashboard()
	{
		$this->login_verification();
		$this->load->view('institution/include/header');
		$this->load->view('institution/dashboard');
		$this->load->view('institution/include/footer');
	}
	
	
	
	public function institution_certification_details()
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$data['institution_details']=$this->Model_school_institutions->Get_institution_details('college_list','id',$school_id);
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/certification-details');
		$this->load->view('institution/include/footer');
	}
	
	public function fill_exam_form()
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$data['institution_details']=$this->Model_school_institutions->Get_institution_details('college_list','id',$school_id);
		$data['open_batch_sessions'] = array();
		$session_rows = $this->Model_school_institutions->Get_Affected_Details('batch_session_tb');
		foreach ($session_rows as $session_row) {
			if ($this->is_exam_form_window_open($session_row)) {
				$data['open_batch_sessions'][] = $session_row;
			}
		}
		$selected_session_id = $this->input->get('session_id');
		$current_session = NULL;
		if (
			$selected_session_id === NULL
			&& count($data['open_batch_sessions']) === 1
		) {
			$current_session = $data['open_batch_sessions'][0];
		} elseif (is_scalar($selected_session_id) && ctype_digit((string) $selected_session_id)) {
			foreach ($data['open_batch_sessions'] as $open_session) {
				if ((int) $open_session['id'] === (int) $selected_session_id) {
					$current_session = $open_session;
					break;
				}
			}
		}
		$data['selected_session_id'] = $current_session ? (int) $current_session['id'] : '';
		$data['batch_session'] = $current_session
			? array($current_session)
			: array(array('form_open' => '', 'form_close' => '', 'status' => 'Expired'));
		$data['form_window_open'] = $current_session !== NULL;
		
			 $data['subjects'] = $this->db->get('subjects_details_tb')->result_array();
			 
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/student_exam_form');
		$this->load->view('institution/include/footer');
	}
	
	public function get_subjects_by_course()
	{
		if (
			$this->session->userdata('school_code') === NULL
			|| (string) $this->session->userdata('loginstatus') !== '1'
			|| $this->session->userdata('role') !== 'institute'
		) {
			$this->login_verification();
			return;
		}
		$course = $this->input->post('course', TRUE);
		$institution_course = $this->session->userdata('school_course');
		if (
			!is_string($course)
			|| !is_string($institution_course)
			|| $institution_course === ''
			|| substr($course, -strlen($institution_course)) !== $institution_course
		) {
			show_error('Choose a course assigned to your institution.', 400);
			return;
		}

		$session_id = $this->input->post('session_id');
		$selected_session = is_scalar($session_id) && ctype_digit((string) $session_id)
			? $this->db->where('id', (int) $session_id)->get('batch_session_tb')->row_array()
			: NULL;
		if (!$this->is_exam_form_window_open($selected_session)) {
			show_error('Choose an exam session that is currently open.', 400);
			return;
		}
		$session_label = $selected_session['current_session'];
		$subjects = $this->Internal_marks_model->get_assessment_catalog($session_label, $course);
		$response = array();
		foreach ($subjects as $subject) {
			$components = array();
			foreach ($subject['components'] as $component => $configuration) {
				if ((int) $configuration['is_enabled'] === 1) {
					$components[$component] = array(
						'max_marks' => $configuration['max_marks'],
						'pass_marks' => $configuration['pass_marks']
					);
				}
			}
			$response[] = array(
				'id' => (int) $subject['id'],
				'subject_code' => $subject['subject_code'],
				'subject_name' => $subject['subject_name'],
				'is_internship_subject' => strpos(strtoupper(trim((string) $subject['subject_code'])), 'INT-') === 0,
				'components' => $components
			);
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}
	
	
	
	public function submit_exam_form()
	{
		$this->login_verification();
		$aadhar=$this->input->post('aadhar');
		$anm_new= $this->Model_school_institutions->count_aadhar($aadhar);
		$data_count=$this->db->affected_rows($anm_new);
// 		if($data_count == 1)
// 		{
// 			$_SESSION['msg']="warning";
// 			$_SESSION['errmsg']="Aadhar Card Number Already Exists.";
// 			redirect($_SERVER['HTTP_REFERER']);
// 		}
// 		else
// 		{
			date_default_timezone_set('Asia/Kolkata');
			$session_id = $this->input->post('session_id');
			$current_session = is_scalar($session_id) && ctype_digit((string) $session_id)
				? $this->db->where('id', (int) $session_id)->get('batch_session_tb')->row_array()
				: NULL;
			if (!$this->is_exam_form_window_open($current_session)) {
				$_SESSION['msg'] = 'warning';
				$_SESSION['errmsg'] = 'Examination form submission is outside the configured opening and closing times.';
				redirect(base_url('fill_exam_form'));
				return;
			}
			$batch_session = $current_session['current_session'];
			$course = $this->input->post('course', TRUE);
			$inline_marks = $this->validate_inline_exam_marks($course, $batch_session, TRUE);
			if (!$inline_marks['ok']) {
				$_SESSION['msg'] = 'warning';
				$_SESSION['errmsg'] = $inline_marks['error'];
				redirect(base_url('fill_exam_form?session_id=' . (int) $current_session['id']));
				return;
			}
			
			$empdata = $this->Model_school_institutions->Get_Affected_Details('exam_form_tb');
			$prev_emp_id=$this->db->affected_rows($empdata);		
			$inital = $prev_emp_id + 1;
			$profile_id_temp = str_pad($inital, 5, '0', STR_PAD_LEFT);
			$year=date('Y');
			$stucode = 'JNRC'.$year.'-'.$profile_id_temp;
			
			
			if(!is_dir('uploads/exam_form/'.$stucode)) 
			{
				mkdir('./uploads/exam_form/' .$stucode, 0777, TRUE);
			}
			
			$config['upload_path'] = 'uploads/exam_form/'.$stucode; 
			$config['allowed_types'] = 'jpg|png|jpeg';
			$config['max_size'] = '2048000';
			
			
			$this->load->library('upload',$config);		
			// Candidate Photo
			if($this->upload->do_upload('candidate')==true)
			{
				$data['uploaddata']=$this->upload->data();
				if (!exam_form_upload_is_jpeg_or_png($data['uploaddata']['full_path'])) {
					if (is_file($data['uploaddata']['full_path']) && !unlink($data['uploaddata']['full_path'])) {
						log_message('error', 'Could not remove rejected candidate photo upload.');
					}
					$_SESSION['msg']="warning";
					$_SESSION['errmsg']="Photo must be a valid .JPG, .JPEG, or .PNG image.";
					redirect($_SERVER['HTTP_REFERER']);
					return;
				}
				foreach($data as $d)
				{
					$candidate=$d['file_name'];
				}
			}
			else
			{
				$_SESSION['msg']="warning";
				$_SESSION['errmsg']="Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
				redirect($_SERVER['HTTP_REFERER']);
			}
			// Candidate Signature
			if($this->upload->do_upload('signature')==true)
			{
				$data['uploaddata']=$this->upload->data();
				if (!exam_form_upload_is_jpeg_or_png($data['uploaddata']['full_path'])) {
					if (is_file($data['uploaddata']['full_path']) && !unlink($data['uploaddata']['full_path'])) {
						log_message('error', 'Could not remove rejected candidate signature upload.');
					}
					$_SESSION['msg']="warning";
					$_SESSION['errmsg']="Signature must be a valid .JPG, .JPEG, or .PNG image.";
					redirect($_SERVER['HTTP_REFERER']);
					return;
				}
				foreach($data as $d)
				{
					$signature=$d['file_name'];
				}
			}
			else
			{
				$_SESSION['msg']="warning";
				$_SESSION['errmsg']="Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
				redirect($_SERVER['HTTP_REFERER']);
			}
			$config['allowed_types'] = 'jpg|png|jpeg|pdf';
			$this->upload->initialize($config);
			// Matric Verification Report
			if($this->upload->do_upload('matric')==true)
			{
				$data['uploaddata']=$this->upload->data();
				foreach($data as $d)
				{
					$matric=$d['file_name'];
				}
			}
			else
			{
				$_SESSION['msg']="warning";
				$_SESSION['errmsg']="Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
				redirect($_SERVER['HTTP_REFERER']);
			}
			// Inter Verification Report
			if($this->upload->do_upload('inter')==true)
			{
				$data['uploaddata']=$this->upload->data();
				foreach($data as $d)
				{
					$inter=$d['file_name'];
				}
			}
			else
			{
				$_SESSION['msg']="warning";
				$_SESSION['errmsg']="Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
				redirect($_SERVER['HTTP_REFERER']);
			}
			
			// Passing Marksheet
			if($this->upload->do_upload('passing_marksheet')==true)
			{
				$data['uploaddata']=$this->upload->data();
				foreach($data as $d)
				{
					$passing_marksheet=$d['file_name'];
				}
			}
			else
			{
				$_SESSION['msg']="warning";
				$_SESSION['errmsg']="Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
				redirect($_SERVER['HTTP_REFERER']);
			}
			
			 $selectedSubjects = $this->input->post('selected_subjects') ?? [];
			
			$input_data=array(
			'batch_session' 		=> $batch_session,
			'ref_no' 		=> $stucode,
			'issue_by' 		=> $_SESSION['school_code'],
			
			'course'		=> $course,
			'name'			=> $this->input->post('name'),
			'father_name'	=> $this->input->post('father_name'),
			'mother_name'	=> $this->input->post('mother_name'),
			'dob'			=> $this->input->post('dob'),
			'age'			=> $this->input->post('age'),
			'aadhar'		=> $this->input->post('aadhar'),
			'marital'		=> $this->input->post('marital'),
			'nationality'	=> $this->input->post('nationality'),
			'perm_address'	=> $this->input->post('perm_address'),
			 'phone_number' => $this->input->post('phone_number'),
			'train_school'	=> $this->input->post('train_school'), 
			'medium_exam'	=> $this->input->post('medium_exam'),
            'cmlrank'   	=> $this->input->post('cmlrank'),
            
			'board_1'		=> $this->input->post('board_1'),
			'year_1'		=> $this->input->post('year_1'),
			'roll_1'		=> $this->input->post('roll_1'),
			'marks_1'		=> $this->input->post('marks_1'),
			'school_1'		=> $this->input->post('school_1'),
			
			'board_2'		=> $this->input->post('board_2'),
			'year_2'		=> $this->input->post('year_2'),
			'roll_2'		=> $this->input->post('roll_2'),
			'marks_2'		=> $this->input->post('marks_2'),
			'school_2'		=> $this->input->post('school_2'),

			'board_3'		=> $this->input->post('board_3'),
			'year_3'		=> $this->input->post('year_3'),
			'roll_3'		=> $this->input->post('roll_3'),
			'marks_3'		=> $this->input->post('marks_3'),
			'school_3'		=> $this->input->post('school_3'),

			'board_4'		=> $this->input->post('board_4'),
			'year_4'		=> $this->input->post('year_4'),
			'roll_4'		=> $this->input->post('roll_4'),
			'marks_4'		=> $this->input->post('marks_4'),
			'school_4'		=> $this->input->post('school_4'),

    		  
            // Subjects - only store if checkbox was checked
            'sub_1' => in_array('1', $selectedSubjects) ? $this->input->post('sub_1') : '', 
            'sub_2' => in_array('2', $selectedSubjects) ? $this->input->post('sub_2') : '', 
            'sub_3' => in_array('3', $selectedSubjects) ? $this->input->post('sub_3') : '',
            'sub_4' => in_array('4', $selectedSubjects) ? $this->input->post('sub_4') : '',
            'sub_5' => in_array('5', $selectedSubjects) ? $this->input->post('sub_5') : '',
            'sub_6' => in_array('6', $selectedSubjects) ? $this->input->post('sub_6') : '',
            'sub_7' => in_array('7', $selectedSubjects) ? $this->input->post('sub_7') : '',
            'sub_8' => in_array('8', $selectedSubjects) ? $this->input->post('sub_8') : '',  
            
    		
			
			'resitter_status'	=> $this->input->post('resitter_status'),
			'no_times'			=> $this->input->post('no_times'),
			'rmonth1'			=> $this->input->post('rmonth1'),
			'ryear1'			=> $this->input->post('ryear1'),
			'rtrainschool'		=> $this->input->post('rtrainschool'),
			'rroll1'			=> $this->input->post('rroll1'),
			'rno1'				=> $this->input->post('rno1'),
			'ryear2'			=> $this->input->post('ryear2'),
			'rcourse'			=> $this->input->post('rcourse'),
			'rcouncil'			=> $this->input->post('rcouncil'),
			'rmonth2'			=> $this->input->post('rmonth2'),
			'rroll2'			=> $this->input->post('rroll2'),
			'rno2'				=> $this->input->post('rno2'),
			'rlang'				=> $this->input->post('rlang'),
			
			'ename'		=> $this->input->post('ename'),
			'emonth1'	=> $this->input->post('emonth1'),
			'eyear1'	=> $this->input->post('eyear1'),
			'econduct'	=> $this->input->post('econduct'),
			'edoj1'		=> $this->input->post('edoj1'),
			'edoj2'		=> $this->input->post('edoj2'),
			'edoj3'		=> $this->input->post('edoj3'),
			'eleave1'	=> $this->input->post('eleave1'),
			'eleave2'	=> $this->input->post('eleave2'),
			'eleave3'	=> $this->input->post('eleave3'),
			'eyear2'	=> $this->input->post('eyear2'),
			'emonth2'	=> $this->input->post('emonth2'),
			'eday'		=> $this->input->post('eday'),

			'lsub_1'	=> $this->input->post('lsub_1'),
			'ldel_1'	=> $this->input->post('ldel_1'),
			'latt_1'	=> $this->input->post('latt_1'),
			'lper_1'	=> $this->input->post('lper_1'),

			'lsub_2'	=> $this->input->post('lsub_2'),
			'ldel_2'	=> $this->input->post('ldel_2'),
			'latt_2'	=> $this->input->post('latt_2'),
			'lper_2'	=> $this->input->post('lper_2'),

			'lsub_3'	=> $this->input->post('lsub_3'),
			'ldel_3'	=> $this->input->post('ldel_3'),
			'latt_3'	=> $this->input->post('latt_3'),
			'lper_3'	=> $this->input->post('lper_3'),

			'lsub_4'	=> $this->input->post('lsub_4'),
			'ldel_4'	=> $this->input->post('ldel_4'),
			'latt_4'	=> $this->input->post('latt_4'),
			'lper_4'	=> $this->input->post('lper_4'),
			
			'lsub_5'	=> $this->input->post('lsub_5'),
			'ldel_5'	=> $this->input->post('ldel_5'),
			'latt_5'	=> $this->input->post('latt_5'),
			'lper_5'	=> $this->input->post('lper_5'),
			
			'lsub_6'	=> $this->input->post('lsub_6'),
			'ldel_6'	=> $this->input->post('ldel_6'),
			'latt_6'	=> $this->input->post('latt_6'),
			'lper_6'	=> $this->input->post('lper_6'),
			
			'lsub_7'	=> $this->input->post('lsub_7'),
			'ldel_7'	=> $this->input->post('ldel_7'),
			'latt_7'	=> $this->input->post('latt_7'),
			'lper_7'	=> $this->input->post('lper_7'),
			
			'date'  	=> date("Y-m-d"),
			'created'	=> date("Y-m-d  h:i:s A"),
			'ip' 		=> $_SERVER['REMOTE_ADDR']
			);
			$input_data = array_merge($input_data, $inline_marks['data']);
			
			
			if($data_count == 0){
    			if($input_data['age'] < 17){
    			    $_SESSION['msg']="warning";
    				$_SESSION['errmsg']="You are not able to fill form...... Your age must be between 17 to 100 ";
    				redirect($_SERVER['HTTP_REFERER']);
    			} else if($input_data['age'] > 100){
    			    $_SESSION['msg']="warning";
    				$_SESSION['errmsg']="You are not able to fill form...... Your age must be between 17 to 100 ";
    				redirect($_SERVER['HTTP_REFERER']);
    			}
    			else{
					$data1 = $this->normalize_exam_form_data($input_data);
					$data1 = array_merge($data1, $inline_marks['data']);
        			// file uploading here...
        			$data2=array(
        			'img1'		=> $candidate,
        			'img2'		=> $signature,
        			'file1'		=> $matric,
        			'file2'		=> $inter,
        			 'passing_marksheet'           => $passing_marksheet
        			);
        			$data=array_merge($data1,$data2);	
        // 			print_r($data);
        // 			die;
        			
        			$check_insert = $this->Model_school_institutions->Submit_Exam_Details('exam_form_tb',$data);
			    }
			}	
			else{
				$data1 = $this->normalize_exam_form_data($input_data);
				$data1 = array_merge($data1, $inline_marks['data']);
    			// file uploading here...
    			$data2=array(
    			'img1'		=> $candidate,
    			'img2'		=> $signature,
    			'file1'		=> $matric,
    			'file2'		=> $inter,
    			 'passing_marksheet'           => $passing_marksheet
    			);
    			$data=array_merge($data1,$data2);	
    // 			print_r($data);
    // 			die;
    			
    			$check_insert = $this->Model_school_institutions->Submit_Exam_Details('exam_form_tb',$data);
			}	
			if(!empty($check_insert))
			{
				$_SESSION['msg']="success";
				$_SESSION['errmsg']="Exam Form Submit Successfully";
				redirect(base_url('pre_view_exam_form/'.$check_insert.''));
			}
			else
			{
				$_SESSION['msg']="danger";
				$_SESSION['errmsg']="Exam Form Submit Failed. Due Internal Server Error...";
				redirect($_SERVER['HTTP_REFERER']);
			}
// 		}
	
	}
	
	public function view_exam_form($id='')
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$data['exam_form']=$this->Model_school_institutions->Get_institution_details('exam_form_tb','id',$id);
		if (
			empty($data['exam_form'])
			|| $data['exam_form'][0]['issue_by'] !== $this->session->userdata('school_code')
		) {
			show_404();
			return;
		}
		$record = $data['exam_form'][0];
		$current_session = $this->db->where('current_session', $record['batch_session'])
			->limit(1)->get('batch_session_tb')->row_array();
		$data['is_historical_form'] = empty($current_session);
		$assessment_session = $data['is_historical_form']
			? $this->Internal_marks_model->get_current_exam_session()
			: $record['batch_session'];
		$data['configured_subjects'] = $this->Internal_marks_model->get_assessment_catalog(
			$assessment_session,
			$record['course']
		);
		$configured_subjects_by_id = array();
		foreach ($data['configured_subjects'] as $configured_subject) {
			$configured_subjects_by_id[(int) $configured_subject['id']] = TRUE;
		}
		$data['configured_subject_ids_by_slot'] = array();
		for ($slot = 1; $slot <= 8; $slot++) {
			$subject_field = 'sub_' . $slot;
			$subject_id = isset($record[$subject_field . '_subject_id'])
				? (int) $record[$subject_field . '_subject_id']
				: 0;
			if (
				($subject_id > 0 && isset($configured_subjects_by_id[$subject_id]))
				|| empty($record[$subject_field])
			) {
				continue;
			}
			$legacy_name = $this->Internal_marks_model->normalize_exam_subject_name($record[$subject_field]);
			$matching_subject_ids = array();
			foreach ($data['configured_subjects'] as $configured_subject) {
				if (
					$legacy_name !== ''
					&& $legacy_name === $this->Internal_marks_model->normalize_exam_subject_name($configured_subject['subject_name'])
				) {
					$matching_subject_ids[] = (int) $configured_subject['id'];
				}
			}
			if (count($matching_subject_ids) === 1) {
				$data['configured_subject_ids_by_slot'][$slot] = $matching_subject_ids[0];
			}
		}
		$data['institution_details']=$this->Model_school_institutions->Get_institution_details('college_list','id',$school_id);
		$data['batch_session'] = $current_session
			? array($current_session)
			: array(array('form_open' => '', 'form_close' => '', 'status' => 'Expired'));
		$data['form_window_open'] = $this->is_exam_form_window_open($current_session);
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/view_student_exam_form');
		$this->load->view('institution/include/footer');
	}
	
	
	public function pre_view_exam_form($id='')
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$data['exam_form']=$this->Model_school_institutions->Get_institution_details('exam_form_tb','id',$id);
		$data['institution_details']=$this->Model_school_institutions->Get_institution_details('college_list','id',$school_id);
		if (!empty($data['exam_form'])) {
			$session = $this->db->where('current_session', $data['exam_form'][0]['batch_session'])
				->limit(1)->get('batch_session_tb')->row_array();
			$data['batch_session'] = $session
				? array($session)
				: array(array('form_open' => '', 'form_close' => '', 'status' => 'Expired'));
		} else {
			show_404();
			return;
		}
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/pre_view_student_exam_form');
		$this->load->view('institution/include/footer');
	}
	
	// public function final_update_exam_form()
	// {
	// 	$this->login_verification();
	// 	$aadhar = $this->input->post('aadhar');
	// 	$school_code = $this->session->userdata('school_code');
		
	// 	log_message('debug', 'final_update_exam_form called. aadhar: ' . $aadhar . ', school_code: ' . $school_code);

	// 	// Get all exam forms for this student (aadhar) across all sessions for this institution
	// 	$all_forms = $this->Model_school_institutions->get_exam_forms_by_aadhar_and_school($aadhar, $school_code);
		
	// 	log_message('debug', 'Found ' . count($all_forms) . ' forms for aadhar: ' . $aadhar);

	// 	if (empty($all_forms)) {
	// 		log_message('error', 'No forms found for aadhar: ' . $aadhar . ', school_code: ' . $school_code);
	// 		show_404();
	// 		return;
	// 	}

	// 	// Use the first form as reference for validation (the one being edited)
	// 	$primary_form = $all_forms[0];
	// 	$record_session = $primary_form['batch_session'];
	// 	$current_session = $this->db->where('current_session', $record_session)
	// 		->limit(1)->get('batch_session_tb')->row_array();
		
	// 	log_message('debug', 'Current session: ' . json_encode($current_session));

	// 	if (!$this->is_exam_form_window_open($current_session)) {
	// 		log_message('warning', 'Form window not open for session: ' . json_encode($current_session));
	// 		$_SESSION['msg'] = 'warning';
	// 		$_SESSION['errmsg'] = 'Examination form editing is only available while the form window for this session is open.';
	// 		redirect(base_url('pre_view_exam_form/' . (int) $primary_form['id']));
	// 		return;
	// 	}
		
	// 	log_message('debug', 'Form window is open, proceeding with validation');

	// 	$course = $this->input->post('course', TRUE);
	// 	$assessment_session = $record_session;
	// 	$inline_marks = $this->validate_inline_exam_marks(
	// 		$course,
	// 		$assessment_session,
	// 		FALSE,
	// 		$primary_form,
	// 		FALSE
	// 	);

	// 	if (!$inline_marks['ok']) {
	// 		$_SESSION['msg'] = 'warning';
	// 		$_SESSION['errmsg'] = $inline_marks['error'];
	// 		redirect($_SERVER['HTTP_REFERER']);
	// 		return;
	// 	}

	// 	// Handle file uploads (same as before)
	// 	$ref_no = $primary_form['ref_no'];
	// 	$config['upload_path'] = 'uploads/exam_form/' . $ref_no;
	// 	$config['allowed_types'] = 'jpg|png|jpeg';
	// 	$config['max_size'] = '10240000';
	// 	$this->load->library('upload', $config);

	// 	// Candidate Photo
	// 	if (!empty($_FILES['candidate']['name'])) {
	// 		if ($this->upload->do_upload('candidate') == true) {
	// 			$data['uploaddata'] = $this->upload->data();
	// 			if (!exam_form_upload_is_jpeg_or_png($data['uploaddata']['full_path'])) {
	// 				if (is_file($data['uploaddata']['full_path']) && !unlink($data['uploaddata']['full_path'])) {
	// 					log_message('error', 'Could not remove rejected candidate photo upload.');
	// 				}
	// 				$_SESSION['msg'] = "warning";
	// 				$_SESSION['errmsg'] = "Photo must be a valid .JPG, .JPEG, or .PNG image.";
	// 				redirect($_SERVER['HTTP_REFERER']);
	// 				return;
	// 			}
	// 			foreach ($data as $d) {
	// 				$candidate = $d['file_name'];
	// 			}
	// 		} else {
	// 			$_SESSION['msg'] = "warning";
	// 			$_SESSION['errmsg'] = "Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
	// 			redirect($_SERVER['HTTP_REFERER']);
	// 		}
	// 	} else {
	// 		$candidate = $this->input->post('old_candidate');
	// 	}

	// 	// Candidate Signature
	// 	if (!empty($_FILES['signature']['name'])) {
	// 		if ($this->upload->do_upload('signature') == true) {
	// 			$data['uploaddata'] = $this->upload->data();
	// 			if (!exam_form_upload_is_jpeg_or_png($data['uploaddata']['full_path'])) {
	// 				if (is_file($data['uploaddata']['full_path']) && !unlink($data['uploaddata']['full_path'])) {
	// 					log_message('error', 'Could not remove rejected candidate signature upload.');
	// 				}
	// 				$_SESSION['msg'] = "warning";
	// 				$_SESSION['errmsg'] = "Signature must be a valid .JPG, .JPEG, or .PNG image.";
	// 				redirect($_SERVER['HTTP_REFERER']);
	// 				return;
	// 			}
	// 			foreach ($data as $d) {
	// 				$signature = $d['file_name'];
	// 			}
	// 		} else {
	// 			$_SESSION['msg'] = "warning";
	// 			$_SESSION['errmsg'] = "Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
	// 			redirect($_SERVER['HTTP_REFERER']);
	// 		}
	// 	} else {
	// 		$signature = $this->input->post('old_signature');
	// 	}

	// 	$config['allowed_types'] = 'jpg|png|jpeg|pdf';
	// 	$this->upload->initialize($config);

	// 	// Matric Verification Report
	// 	if (!empty($_FILES['matric']['name'])) {
	// 		if ($this->upload->do_upload('matric') == true) {
	// 			$data['uploaddata'] = $this->upload->data();
	// 			foreach ($data as $d) {
	// 				$matric = $d['file_name'];
	// 			}
	// 		} else {
	// 			$_SESSION['msg'] = "warning";
	// 			$_SESSION['errmsg'] = "Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
	// 			redirect($_SERVER['HTTP_REFERER']);
	// 		}
	// 	} else {
	// 		$matric = $this->input->post('old_matric');
	// 	}

	// 	// Inter Verification Report
	// 	if (!empty($_FILES['inter']['name'])) {
	// 		if ($this->upload->do_upload('inter') == true) {
	// 			$data['uploaddata'] = $this->upload->data();
	// 			foreach ($data as $d) {
	// 				$inter = $d['file_name'];
	// 			}
	// 		} else {
	// 			$_SESSION['msg'] = "warning";
	// 			$_SESSION['errmsg'] = "Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
	// 			redirect($_SERVER['HTTP_REFERER']);
	// 		}
	// 	} else {
	// 		$inter = $this->input->post('old_inter');
	// 	}

	// 	// Passing Marksheet
	// 	if (!empty($_FILES['passing_marksheet']['name'])) {
	// 		if ($this->upload->do_upload('passing_marksheet') == true) {
	// 			$data['uploaddata'] = $this->upload->data();
	// 			foreach ($data as $d) {
	// 				$passing_marksheet = $d['file_name'];
	// 			}
	// 		} else {
	// 			$_SESSION['msg'] = "warning";
	// 			$_SESSION['errmsg'] = "Image Should Be .JPG , .PNG and .JPEG  Or Image Size 50kb And Passport Size. ";
	// 			redirect($_SERVER['HTTP_REFERER']);
	// 		}
	// 	} else {
	// 		$passing_marksheet = $this->input->post('old_passing_marksheet');
	// 	}

	// 	// Build input data (same for all sessions)
	// 	$input_data = array(
	// 		'batch_session' => $record_session, // Keep original session for each record
	// 		'issue_by' 		=> $school_code,
	// 		'course'		=> $course,
	// 		'name'			=> $this->input->post('name'),
	// 		'father_name'	=> $this->input->post('father_name'),
	// 		'mother_name'	=> $this->input->post('mother_name'),
	// 		'dob'			=> $this->input->post('dob'),
	// 		'age'			=> $this->input->post('age'),
	// 		'aadhar'		=> $this->input->post('aadhar'),
	// 		'marital'		=> $this->input->post('marital'),
	// 		'nationality'	=> $this->input->post('nationality'),
	// 		'perm_address'	=> $this->input->post('perm_address'),
	// 		'phone_number'  => $this->input->post('phone_number'),
	// 		'train_school'	=> $this->input->post('train_school'),
	// 		'medium_exam'	=> $this->input->post('medium_exam'),
	// 		'cmlrank'       => $this->input->post('cmlrank'),

	// 		'board_1'		=> $this->input->post('board_1'),
	// 		'year_1'		=> $this->input->post('year_1'),
	// 		'roll_1'		=> $this->input->post('roll_1'),
	// 		'marks_1'		=> $this->input->post('marks_1'),
	// 		'school_1'		=> $this->input->post('school_1'),

	// 		'board_2'		=> $this->input->post('board_2'),
	// 		'year_2'		=> $this->input->post('year_2'),
	// 		'roll_2'		=> $this->input->post('roll_2'),
	// 		'marks_2'		=> $this->input->post('marks_2'),
	// 		'school_2'		=> $this->input->post('school_2'),

	// 		'board_3'		=> $this->input->post('board_3'),
	// 		'year_3'		=> $this->input->post('year_3'),
	// 		'roll_3'		=> $this->input->post('roll_3'),
	// 		'marks_3'		=> $this->input->post('marks_3'),
	// 		'school_3'		=> $this->input->post('school_3'),

	// 		'board_4'		=> $this->input->post('board_4'),
	// 		'year_4'		=> $this->input->post('year_4'),
	// 		'roll_4'		=> $this->input->post('roll_4'),
	// 		'marks_4'		=> $this->input->post('marks_4'),
	// 		'school_4'		=> $this->input->post('school_4'),

	// 		'sub_1'		=> $this->input->post('sub_1'),
	// 		'sub_2'		=> $this->input->post('sub_2'),
	// 		'sub_3'		=> $this->input->post('sub_3'),
	// 		'sub_4'		=> $this->input->post('sub_4'),
	// 		'sub_5'		=> $this->input->post('sub_5'),
	// 		'sub_6'		=> $this->input->post('sub_6'),
	// 		'sub_7'		=> $this->input->post('sub_7'),
	// 		'sub_8'		=> $this->input->post('sub_8'),

	// 		'resitter_status'	=> $this->input->post('resitter_status'),
	// 		'no_times'			=> $this->input->post('no_times'),
	// 		'rmonth1'			=> $this->input->post('rmonth1'),
	// 		'ryear1'			=> $this->input->post('ryear1'),
	// 		'rtrainschool'		=> $this->input->post('rtrainschool'),
	// 		'rroll1'			=> $this->input->post('rroll1'),
	// 		'rno1'				=> $this->input->post('rno1'),
	// 		'ryear2'			=> $this->input->post('ryear2'),
	// 		'rcourse'			=> $this->input->post('rcourse'),
	// 		'rcouncil'			=> $this->input->post('rcouncil'),
	// 		'rmonth2'			=> $this->input->post('rmonth2'),
	// 		'rroll2'			=> $this->input->post('rroll2'),
	// 		'rno2'				=> $this->input->post('rno2'),
	// 		'rlang'				=> $this->input->post('rlang'),

	// 		'ename'		=> $this->input->post('ename'),
	// 		'emonth1'	=> $this->input->post('emonth1'),
	// 		'eyear1'	=> $this->input->post('eyear1'),
	// 		'econduct'	=> $this->input->post('econduct'),
	// 		'edoj1'		=> $this->input->post('edoj1'),
	// 		'edoj2'		=> $this->input->post('edoj2'),
	// 		'edoj3'		=> $this->input->post('edoj3'),
	// 		'eleave1'	=> $this->input->post('eleave1'),
	// 		'eleave2'	=> $this->input->post('eleave2'),
	// 		'eleave3'	=> $this->input->post('eleave3'),
	// 		'eyear2'	=> $this->input->post('eyear2'),
	// 		'emonth2'	=> $this->input->post('emonth2'),
	// 		'eday'		=> $this->input->post('eday'),

	// 		'lsub_1'	=> $this->input->post('lsub_1'),
	// 		'ldel_1'	=> $this->input->post('ldel_1'),
	// 		'latt_1'	=> $this->input->post('latt_1'),
	// 		'lper_1'	=> $this->input->post('lper_1'),

	// 		'lsub_2'	=> $this->input->post('lsub_2'),
	// 		'ldel_2'	=> $this->input->post('ldel_2'),
	// 		'latt_2'	=> $this->input->post('latt_2'),
	// 		'lper_2'	=> $this->input->post('lper_2'),

	// 		'lsub_3'	=> $this->input->post('lsub_3'),
	// 		'ldel_3'	=> $this->input->post('ldel_3'),
	// 		'latt_3'	=> $this->input->post('latt_3'),
	// 		'lper_3'	=> $this->input->post('lper_3'),

	// 		'lsub_4'	=> $this->input->post('lsub_4'),
	// 		'ldel_4'	=> $this->input->post('ldel_4'),
	// 		'latt_4'	=> $this->input->post('latt_4'),
	// 		'lper_4'	=> $this->input->post('lper_4'),

	// 		'lsub_5'	=> $this->input->post('lsub_5'),
	// 		'ldel_5'	=> $this->input->post('ldel_5'),
	// 		'latt_5'	=> $this->input->post('latt_5'),
	// 		'lper_5'	=> $this->input->post('lper_5'),

	// 		'lsub_6'	=> $this->input->post('lsub_6'),
	// 		'ldel_6'	=> $this->input->post('ldel_6'),
	// 		'latt_6'	=> $this->input->post('latt_6'),
	// 		'lper_6'	=> $this->input->post('lper_6'),

	// 		'lsub_7'	=> $this->input->post('lsub_7'),
	// 		'ldel_7'	=> $this->input->post('ldel_7'),
	// 		'latt_7'	=> $this->input->post('latt_7'),
	// 		'lper_7'	=> $this->input->post('lper_7'),

	// 		'date'  	=> date("Y-m-d"),
	// 		'created'	=> date("Y-m-d  h:i:s A"),
	// 		'ip' 		=> $_SERVER['REMOTE_ADDR']
	// 	);

	// 	$input_data = array_merge($input_data, $inline_marks['data']);

	// 	// Age validation
	// 	if ($input_data['age'] < 17 || $input_data['age'] > 100) {
	// 		$_SESSION['msg'] = "warning";
	// 		$_SESSION['errmsg'] = "You are not able to fill form...... Your age must be between 17 to 100 ";
	// 		redirect($_SERVER['HTTP_REFERER']);
	// 	}

	// 	$data1 = $this->normalize_exam_form_data($input_data);
	// 	$data1 = array_merge($data1, $inline_marks['data']);

	// 	// File data (same for all sessions)
	// 	$data2 = array(
	// 		'img1' => $candidate,
	// 		'img2' => $signature,
	// 		'file1' => $matric,
	// 		'file2' => $inter,
	// 		'passing_marksheet' => $passing_marksheet
	// 	);
	// 	$data = array_merge($data1, $data2);

	// 	// Update ALL exam forms for this student across all sessions
	// 	$updated_count = 0;
	// 	foreach ($all_forms as $form) {
	// 		// Preserve the original batch_session for each record
	// 		$data['batch_session'] = $form['batch_session'];
	// 		log_message('debug', 'Updating form ID: ' . $form['id'] . ', batch_session: ' . $form['batch_session']);
	// 		$check_update = $this->Model_school_institutions->Update_institution_details('exam_form_tb', $data, $form['id']);
	// 		if ($check_update) {
	// 			$updated_count++;
	// 			log_message('debug', 'Successfully updated form ID: ' . $form['id']);
	// 		} else {
	// 			log_message('error', 'Failed to update form ID: ' . $form['id'] . ', DB error: ' . $this->db->error());
	// 		}
	// 	}

	// 	if ($updated_count > 0) {
	// 		log_message('info', 'Successfully updated ' . $updated_count . ' forms for aadhar: ' . $aadhar);
	// 		$_SESSION['msg'] = "success";
	// 		$_SESSION['errmsg'] = "Exam Form Final Submit Successfully for {$updated_count} session(s)";
	// 		redirect(base_url('pre_view_exam_form/' . (int) $primary_form['id']));
	// 	} else {
	// 		log_message('error', 'No forms updated for aadhar: ' . $aadhar);
	// 		$_SESSION['msg'] = "danger";
	// 		$_SESSION['errmsg'] = "Exam Form Final Submit Failed. Due Internal Server Error...";
	// 		redirect($_SERVER['HTTP_REFERER']);
	// 	}
	// }
	
	
	public function final_update_exam_form()
{
    $this->login_verification();
    date_default_timezone_set('Asia/Kolkata');

    $school_code = $this->session->userdata('school_code');
    $id = (int) $this->input->post('update_id');

    // 1. Record being edited
    $rows = $this->Model_school_institutions->Get_Ref_Affected_Details('exam_form_tb', $id);
    if (empty($rows) || $rows[0]['issue_by'] !== $school_code) {
        show_404();
        return;
    }
    $primary_form = $rows[0];
    $record_session = $primary_form['batch_session'];
    $back_url = base_url('view_exam_form/' . $id);

    $fail = function ($message) use ($back_url) {
        $_SESSION['msg'] = 'warning';
        $_SESSION['errmsg'] = $message;
        redirect($back_url);
    };

    // 2. Window check
    $current_session = $this->db->where('current_session', $record_session)
        ->limit(1)->get('batch_session_tb')->row_array();
    if (!$this->is_exam_form_window_open($current_session)) {
        $fail('Editing is only available while the form window for this session is open.');
    }

    // 3. Validate marks and age
    $course = $this->input->post('course', TRUE);
    $inline_marks = $this->validate_inline_exam_marks($course, $record_session, FALSE, $primary_form, TRUE);
    if (!$inline_marks['ok']) {
        $fail($inline_marks['error']);
    }
    $age = (int) $this->input->post('age');
    if ($age < 17 || $age > 100) {
        $fail('Your age must be between 17 and 100.');
    }

    // 4. Collect form fields
    $fields = array(
        'name', 'father_name', 'mother_name', 'dob', 'age', 'aadhar', 'marital',
        'nationality', 'perm_address', 'phone_number', 'train_school', 'medium_exam', 'cmlrank',
        'resitter_status', 'no_times', 'rmonth1', 'ryear1', 'rtrainschool', 'rroll1', 'rno1',
        'ryear2', 'rcourse', 'rcouncil', 'rmonth2', 'rroll2', 'rno2', 'rlang',
        'ename', 'emonth1', 'eyear1', 'econduct', 'edoj1', 'edoj2', 'edoj3',
        'eleave1', 'eleave2', 'eleave3', 'eyear2', 'emonth2', 'eday'
    );
    for ($i = 1; $i <= 4; $i++) {
        array_push($fields, "board_$i", "year_$i", "roll_$i", "marks_$i", "school_$i");
    }
    for ($i = 1; $i <= 7; $i++) {
        array_push($fields, "lsub_$i", "ldel_$i", "latt_$i", "lper_$i");
    }

    $data = array('course' => $course);
    foreach ($fields as $field) {
        $data[$field] = $this->input->post($field);
    }
    $data = $this->normalize_exam_form_data($data);
    $data = array_merge($data, $inline_marks['data'], array(
        'date'    => date('Y-m-d'),
        'created' => date('Y-m-d h:i:s A'),
        'ip'      => $this->input->ip_address()
    ));

    // 5. Uploads
    $upload_dir = 'uploads/exam_form/' . $primary_form['ref_no'];
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, TRUE);
    }
    $config = array(
        'upload_path'  => $upload_dir,
        'max_size'     => 10240, // KB = 10 MB
        'encrypt_name' => TRUE   // unique names, safe to copy between folders
    );
    $this->load->library('upload');

    $files = array(
        'candidate' => 'img1', 'signature' => 'img2',
        'matric' => 'file1', 'inter' => 'file2',
        'passing_marksheet' => 'passing_marksheet'
    );
    $uploaded = array();

    foreach ($files as $input => $column) {
        if (empty($_FILES[$input]['name'])) {
            $data[$column] = $primary_form[$column]; // keep the saved file
            continue;
        }
        $is_image = ($input === 'candidate' || $input === 'signature');
        $config['allowed_types'] = $is_image ? 'jpg|png|jpeg' : 'jpg|png|jpeg|pdf';
        $this->upload->initialize($config);

        if (!$this->upload->do_upload($input)) {
            $fail($this->upload->display_errors('', ''));
        }
        $file = $this->upload->data();
        if ($is_image && !exam_form_upload_is_jpeg_or_png($file['full_path'])) {
            unlink($file['full_path']);
            $fail('Photo and signature must be valid JPG or PNG images.');
        }
        $data[$column] = $file['file_name'];
        $uploaded[$input] = $column;
    }

    // 6. Find the student's other records (by the SAVED Aadhaar)
    $all_forms = !empty($primary_form['aadhar'])
        ? $this->Model_school_institutions->get_exam_forms_by_aadhar_and_school($primary_form['aadhar'], $school_code)
        : $rows;

    $shared = array_intersect_key($data, array_flip(array(
        'name', 'father_name', 'mother_name', 'dob', 'age', 'aadhar',
        'marital', 'nationality', 'perm_address', 'phone_number'
    )));

    // 7. Update
    $updated_count = 0;
    foreach ($all_forms as $form) {
        if ((int) $form['id'] === $id) {
            $row = $data; // full update
        } else {
            $session = $this->db->where('current_session', $form['batch_session'])
                ->limit(1)->get('batch_session_tb')->row_array();
            if (!$this->is_exam_form_window_open($session)) {
                continue;
            }
            $row = $shared; // personal details only

            // passing marksheet differs by year, so it is not copied
            foreach ($uploaded as $input => $column) {
                if ($input === 'passing_marksheet') {
                    continue;
                }
                $dir = 'uploads/exam_form/' . $form['ref_no'];
                if ((is_dir($dir) || mkdir($dir, 0777, TRUE))
                    && copy($upload_dir . '/' . $data[$column], $dir . '/' . $data[$column])) {
                    $row[$column] = $data[$column];
                }
            }
        }

        if ($this->Model_school_institutions->Update_institution_details('exam_form_tb', $row, $form['id'])) {
            $updated_count++;
        } else {
            log_message('error', 'Exam form update failed for ID ' . $form['id']);
        }
    }

    $_SESSION['msg'] = $updated_count > 0 ? 'success' : 'danger';
    $_SESSION['errmsg'] = $updated_count > 0
        ? "Exam form updated for {$updated_count} session(s)."
        : 'Exam form update failed.';
    redirect(base_url('pre_view_exam_form/' . $id));
}

	
	public function all_exam_form_details()
	{		
		$this->login_verification();
		$data['batch_sessions'] = $this->Model_school_institutions->Get_Affected_Details('batch_session_tb');
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/all-exam-form');
		$this->load->view('institution/include/footer');
	}
	
	public function search_exam_form_details()
	{		
		$this->login_verification();
		$id=$this->session->userdata('school_code');
		
		if(!empty($this->input->post('search')) || !empty($this->input->post('course')))
		{
			$session=$this->input->post('session');
			$course=$this->input->post('course');
			$exam_form_details=$this->Model_school_institutions->Get_exam_form_details('exam_form_tb',$id,$session,$course);
			$count=$this->db->affected_rows($exam_form_details);
			?>
			<div class="card">
				<div class="card-header-success">
					<span><?php echo $course; ?> Submitted Exam Form List Details</span>		
				</div>	
				<div class="card-body">						
					<div class="material-datatables table-responsive">
						<?php 
						if($count==0)
						{
							echo '<h3 class="text-danger text-center"> <b>No Record Found </b></h3>';
						}
						else
						{
							?>
							<table class="table table-bordered">
								<thead>
									<th>S.No</th>
									<th>Course</th>
									<th>Issue By</th>
									<th>Ref No.</th>
									<th>Name</th>
									<th>Father's Name</th>
									<th>Aadhar</th>
									<th>DOB</th>
									<th>Practical Marks</th>
									<th>Remarks</th>
									<th>Image</th>
									<th>Action</th>
								</thead>
								<tbody>
									<?php			
									$i=1; 
									foreach ($exam_form_details as $key )
									{
										?>
										<tr>
											<td><?php echo $i;?></td>
											<td><?php echo $key['course'];?></td>
											<td><?php echo $key['issue_by'];?></td>
											<td><?php echo $key['ref_no'];?></td>
											<td><?php echo $key['name'];?></td>
											<td><?php echo $key['father_name'];?></td>
											<td><?php echo $key['aadhar'];?></td>
											<td><?php echo $key['dob'];?></td>
											<td>
												<?php
												$practical_mark_entries = array();
												for ($slot = 1; $slot <= 8; $slot++) {
													$subject_field = 'sub_' . $slot;
													$mark_field = $subject_field . '_practical_marks';
													$mark = isset($key[$mark_field]) ? trim((string) $key[$mark_field]) : '';
													if ($mark !== '') {
														$subject = isset($key[$subject_field]) ? trim((string) $key[$subject_field]) : '';
														$label = $subject !== '' ? $subject : 'Subject ' . $slot;
														$practical_mark_entries[] = html_escape($label . ': ' . $mark);
													}
												}
												echo !empty($practical_mark_entries) ? implode('<br>', $practical_mark_entries) : '-';
												?>
											</td>
											<td class="text-danger"><?php echo $key['remarks'];?></td>											
											<td><img class="img-responsive img-thumbnail" src="<?php echo base_url('uploads/exam_form/'.$key['ref_no'].'/'.$key['img1'].''); ?>" style="height:50px;"></td>
											<td> 
												<a title="View Detail" href="<?php echo base_url('pre_view_exam_form/').$key['id'];?>" target="_blank" class="btn btn-sm btn-info"><i class="fa fa-eye"></i> </a>
												<a title="edit Detail" href="<?php echo base_url('view_exam_form/').$key['id'];?>" target="_blank" class="btn btn-sm btn-success"><i class="fa fa-edit"></i> </a>
											</td>
										</tr>									
										<?php
										$i++; 									
									}
									?>
								</tbody>
							</table>
							<?php
						}
						?>
					</div>			
				</div>
			</div>
			<?php			
		}
		
		
	}
	
	
	
	public function how_to_fill_exam_form_details()
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$this->load->view('institution/include/header');
		$this->load->view('institution/how-to-fill');
		$this->load->view('institution/include/footer');
	}
	
	
	
	
	
	public function edit_institution_details()
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$data['institution_details']=$this->Model_school_institutions->Get_institution_details('college_list','id',$school_id);
		$this->load->view('institution/include/header',$data);
		$this->load->view('institution/edit-details');
		$this->load->view('institution/include/footer');
	}
	
	
	
	public function update_institution_details()
	{		
		$this->login_verification();
		$id=$this->session->userdata('school_id');
		$data=array(
			'email' => $this->input->post('email'),
			'phone' => $this->input->post('phone')
		);
		$update_result=$this->Model_school_institutions->Update_institution_details('college_list',$data,$id);
		if($update_result==true)
		{
			$_SESSION['msg']="success";
			$_SESSION['errmsg']="Email-id And Mobile Number Update Successfully.";
			redirect($_SERVER['HTTP_REFERER']);
		}
		else
		{
			$_SESSION['msg']="success";
			$_SESSION['errmsg']="Email-id And Mobile Number Update Failed..? Due To Internal Server Error...";
			redirect($_SERVER['HTTP_REFERER']);
		}
	}
	
	
	
	
	public function change_password_institution_details()
	{		
		$this->login_verification();
		$school_id=$this->session->userdata('school_id');
		$this->load->view('institution/include/header');
		$this->load->view('institution/change-password');
		$this->load->view('institution/include/footer');
	}
	
	
	public function update_password_institution_details()
	{		
		$this->login_verification();
		$old=md5($this->input->post('old'));
		$new=$this->input->post('new');
		$con=$this->input->post('con');
		
		if($new==$con)
		{
			$id=$this->session->userdata('school_id');
			$login_res=$this->Model_school_institutions->password_matched($id,$old);
			if($login_res==true)
			{
				
				$data=array(
					'password' => md5($new),
					'show_pass' => $new,
				);
				$update_result=$this->Model_school_institutions->Update_institution_details('college_list',$data,$id);
				if($update_result==true)
				{
					$_SESSION['msg']="success";
					$_SESSION['errmsg']="Password Update Successfully.";
					redirect($_SERVER['HTTP_REFERER']);
				}
				else
				{
					$_SESSION['msg']="success";
					$_SESSION['errmsg']="Password Update Failed..? Due To Internal Server Error...";
					redirect($_SERVER['HTTP_REFERER']);
				}
			}
			else
			{
				$_SESSION['msg']="danger";
				$_SESSION['errmsg']="Old Password Does Not Matched To Entered Old Password";
				redirect($_SERVER['HTTP_REFERER']);
			}
		}
		else
		{
			$_SESSION['msg']="warning";
			$_SESSION['errmsg']="New Password And Confirm Password  Does Not Matched...? Please Try Again....";
			redirect($_SERVER['HTTP_REFERER']);
		}
	}

	private function validate_inline_exam_marks(
		$course,
		$session_label,
		$is_new_form,
		$existing_record = NULL,
		$allow_unconfigured_existing = FALSE
	)
	{
		$course = is_string($course) ? trim($course) : '';
		$session_label = is_string($session_label) ? trim($session_label) : '';
		if ($course === '' || $session_label === '') {
			return array('ok' => FALSE, 'error' => 'Choose a valid course and examination session.');
		}
		$institution_course = $this->session->userdata('school_course');
		if (
			!is_string($institution_course)
			|| $institution_course === ''
			|| substr($course, -strlen($institution_course)) !== $institution_course
		) {
			return array('ok' => FALSE, 'error' => 'Choose a course assigned to your institution.');
		}
		$is_final_year = ($course === '3rd Year GNM');

		$effective_assessments = array();
		if ($is_new_form) {
			foreach ($this->Internal_marks_model->get_assessment_catalog($session_label, $course) as $configured_subject) {
				$effective_assessments[(int) $configured_subject['id']] = $configured_subject['components'];
			}
		}

		$selected_slots = array();
		$posted_slots = $this->input->post('selected_subjects');
		$has_explicit_selection = $is_new_form
			|| $this->input->post('subject_selection_present', TRUE) === '1';
		if ($has_explicit_selection) {
			if (!is_array($posted_slots)) {
				$posted_slots = array();
			}
			foreach ($posted_slots as $posted_slot) {
				if (
					!is_scalar($posted_slot)
					|| !ctype_digit((string) $posted_slot)
					|| (int) $posted_slot < 1
					|| (int) $posted_slot > 8
				) {
					return array('ok' => FALSE, 'error' => 'The selected subject list is invalid. Reload the form and try again.');
				}
				$selected_slots[(int) $posted_slot] = TRUE;
			}
			if (empty($selected_slots)) {
				return array('ok' => FALSE, 'error' => 'Select at least one subject for this examination form.');
			}
		}

		$data = array();
		$seen_subjects = array();
		for ($slot = 1; $slot <= 8; $slot++) {
			$subject_field = 'sub_' . $slot;
			$id_field = $subject_field . '_subject_id';
			$subject_name = $this->input->post($subject_field, TRUE);
			$subject_name = is_scalar($subject_name) ? trim((string) $subject_name) : '';
			$posted_id = $this->input->post($id_field, TRUE);
			$posted_id = is_scalar($posted_id) ? trim((string) $posted_id) : '';
			$data[$subject_field] = NULL;
			$data[$id_field] = NULL;
			$mark_fields = array(
				'practical'  => $subject_field . '_practical_marks',
				'theory'     => $subject_field . '_theory_marks',
				'internship' => $subject_field . '_term_marks'
			);
			foreach ($mark_fields as $mark_field) {
				$data[$mark_field] = NULL;
			}

			$is_selected = $has_explicit_selection
				? isset($selected_slots[$slot])
				: $subject_name !== '';
			if (!$is_selected) {
				continue;
			}

			if ($posted_id !== '' && (!ctype_digit($posted_id) || (int) $posted_id < 1)) {
				return array('ok' => FALSE, 'error' => 'A selected subject is invalid. Reload the form and try again.');
			}
			$this->db->from('subjects_details_tb')->where('course', $course);
			if ($posted_id !== '') {
				$subject = $this->db->where('id', (int) $posted_id)->limit(1)->get()->row_array();
			} else {
				$matches = $this->db->where('subject_name', $subject_name)->get()->result_array();
				$subject = count($matches) === 1 ? $matches[0] : NULL;
			}

			$existing_subject_name = $allow_unconfigured_existing
				&& is_array($existing_record)
				&& isset($existing_record[$subject_field])
				? $existing_record[$subject_field]
				: '';

			$historical_subject_alias = FALSE;
			$same_as_saved = FALSE;
			if ($subject) {
				$canonical = $this->Internal_marks_model->normalize_exam_subject_name($subject['subject_name']);
				$same_as_saved = $existing_subject_name !== ''
					&& $canonical === $this->Internal_marks_model->normalize_exam_subject_name($existing_subject_name);
				$historical_subject_alias = $same_as_saved
					&& $canonical !== ''
					&& $canonical === $this->Internal_marks_model->normalize_exam_subject_name($subject_name);
			}
			if (
				!$subject
				|| $subject_name === ''
				|| (strcasecmp(trim($subject['subject_name']), $subject_name) !== 0 && !$historical_subject_alias)
			) {
				return array('ok' => FALSE, 'error' => 'A selected subject does not belong to ' . $course . '.');
			}

			$subject_id = (int) $subject['id'];
			if (isset($seen_subjects[$subject_id])) {
				return array('ok' => FALSE, 'error' => 'Select each subject only once.');
			}
			$seen_subjects[$subject_id] = TRUE;
			$data[$id_field] = $subject_id;
			$data[$subject_field] = $same_as_saved ? $existing_subject_name : $subject['subject_name'];

			// Other years: keep any saved theory/term marks untouched
			if (!$is_final_year && $same_as_saved) {
				foreach (array('theory', 'internship') as $key) {
					$field = $mark_fields[$key];
					$data[$field] = isset($existing_record[$field]) ? $existing_record[$field] : NULL;
				}
			}

			if ($is_new_form) {
				$components = isset($effective_assessments[$subject_id])
					? $effective_assessments[$subject_id]
					: array();
				foreach ($components as $component => $assessment) {
					if ((int) $assessment['is_enabled'] !== 1) {
						unset($components[$component]);
					}
				}
			} else {
				$configured = $this->db
					->where('session_label', $session_label)
					->where('course', $course)
					->where('subject_id', $subject_id)
					->where_in('component', array('practical', 'theory', 'internship'))
					->where('is_enabled', 1)
					->get('internal_marks_assessments')
					->result_array();
				$components = array();
				foreach ($configured as $assessment) {
					$components[$assessment['component']] = $assessment;
				}
			}

			if (empty($components) && !($allow_unconfigured_existing && is_array($existing_record))) {
				return array(
					'ok' => FALSE,
					'error' => 'Marks are not configured for ' . $subject['subject_name'] . '. Contact the board administrator.'
				);
			}
			$unconfigured = empty($components);

			foreach ($mark_fields as $component => $mark_field) {
				if (!$is_final_year && $component !== 'practical') {
					continue;
				}
				$raw_mark = $this->input->post($mark_field, TRUE);
				$raw_mark = is_scalar($raw_mark) ? trim((string) $raw_mark) : '';

				if (!$unconfigured && !isset($components[$component])) {
					if ($raw_mark !== '') {
						return array('ok' => FALSE, 'error' => 'Marks were entered for a component that is not enabled.');
					}
					continue;
				}
				if ($unconfigured && $raw_mark === '') {
					continue;
				}

				$max = $unconfigured ? 99999.99 : $components[$component]['max_marks'];
				if (
					!preg_match('/\A(?:[0-9]+(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z/', $raw_mark)
					|| (float) $raw_mark > (float) $max
				) {
					$label = $component === 'internship' ? 'Internship term' : ucfirst($component);
					return array(
						'ok' => FALSE,
						'error' => $label . ' marks for ' . $subject['subject_name']
							. ' (' . $course . ') must be between 0 and ' . $max . '.'
					);
				}
				$data[$mark_field] = number_format((float) $raw_mark, 2, '.', '');
			}
		}

		return array('ok' => TRUE, 'data' => $data, 'error' => '');
	}

	private function normalize_exam_form_data($data)
	{
		foreach ($data as $field => $value) {
			if (is_string($value)) {
				$data[$field] = ucwords($value);
			}
		}
		return $data;
	}

	private function is_exam_form_window_open($session)
	{
		if (empty($session) || $session['status'] !== 'Active') {
			return FALSE;
		}
		$open_time = isset($session['form_open_time']) ? $session['form_open_time'] : '00:00:00';
		$close_time = isset($session['form_close_time']) ? $session['form_close_time'] : '23:59:59';
		$open = $this->parse_exam_session_boundary($session['form_open'], $open_time);
		$close = $this->parse_exam_session_boundary($session['form_close'], $close_time);
		if (!$open || !$close || $close <= $open) {
			return FALSE;
		}
		$now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
		return $now >= $open && $now < $close;
	}

	private function parse_exam_session_boundary($date, $time)
	{
		if (!is_string($date) || !is_string($time)) {
			return NULL;
		}
		if (preg_match('/\A\d{2}:\d{2}\z/', $time)) {
			$time .= ':00';
		}
		if (
			!preg_match('/\A\d{2}\/\d{2}\/\d{4}\z/', $date)
			|| !preg_match('/\A\d{2}:\d{2}:\d{2}\z/', $time)
		) {
			return NULL;
		}
		$boundary = DateTime::createFromFormat(
			'!d/m/Y H:i:s',
			$date . ' ' . $time,
			new DateTimeZone('Asia/Kolkata')
		);
		$errors = DateTime::getLastErrors();
		if (
			$boundary === FALSE
			|| ($errors !== FALSE && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
			|| $boundary->format('d/m/Y H:i:s') !== $date . ' ' . $time
		) {
			return NULL;
		}
		return $boundary;
	}
	
	
	
}