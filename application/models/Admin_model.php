<?php
class Admin_model extends CI_model
{

// 	public function Count_Institution_Data($table,$col_name='',$id='')
// 	{
// 		$this->db->select('*');
// 		$this->db->from($table);
// 		if($col_name != '')
// 		{
// 			$this->db->where($col_name,$id);
// 		}
// 		$query = $this->db->get();
// 		$row = $query->result_array();
// 		return $row;
// 	}

public function Count_Institution_Data($table, $col_name = '', $id = '', $date_filter = false)
{
    $this->db->select('*');
    $this->db->from($table);

    if ($col_name != '') {
        $this->db->where($col_name, $id);
    }

    // Date filter
    if ($date_filter == true && $table == 'exam_form_tb') {
        $this->db->where('date >', '2026-08-21');
    }

    $query = $this->db->get();
    $row = $query->result_array();

    return $row;
}

	public function Update_Status_Data($table,$data,$where,$condition)
	{
		$this->db->where($where,$condition);
		$this->db->update($table,$data);
		return true;
	}	
	public function insert_excel($data)
	{
		$this->db->insert_batch('testing', $data);
		return true;
	}
	public function get_total() 
    {
        return $this->db->count_all("college_list");
    }
	public function get_current_page_records($limit, $start) 
    {
        $this->db->limit($limit, $start);
        $query = $this->db->get("college_list");
 
        if ($query->num_rows() > 0) 
        {
            foreach ($query->result() as $row) 
            {
                $data[] = $row;
            }
             
            return $data;
        }
 
        return false;
    }
	
// 	public function Get_exam_data($table,$session,$course)
// 	{
// 		$this->db->select('*');
// 		$this->db->from($table);
// 		$this->db->where('batch_session',$session);
// 		$this->db->where('course',$course);
// 		//$this->db->order_by("id", "asc");
// 		$this->db->order_by("course", "asc");
// 		$this->db->order_by("issue_by", "asc");
// 		$query = $this->db->get();
// 		$row = $query->result_array();
// 		return $row;
// 	}

public function Get_exam_data($table, $session, $course)
{
    $this->db->select('*');
    $this->db->from($table);

    $this->db->where('batch_session', $session);
    $this->db->where('course', $course);

    // Only show records after 21/08/2026
    $this->db->where('date >', '2026-08-21');

    $this->db->order_by('course', 'asc');
    $this->db->order_by('issue_by', 'asc');

    $query = $this->db->get();

    $row = $query->result_array();

    return $row;
}
	
	public function Update_Roll_Number_Data($table,$data,$id,$session)
	{
		$this->db->where('id',$id);
		$this->db->where('batch_session',$session);
		$this->db->update($table,$data);
		return true;
	}
	public function insert_notification_data($table, $data)
	{
		$this->db->insert($table,$data);
		return true;
	}	
	public function Get_Gallery_Data()
	{
		$this->db->select('*');
		$this->db->from('gallery');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function Get_notification_data($table,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from($table);
		$this->db->where($col_name,$id);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function insert_data($table, $data)
	{
		$this->db->insert($table,$data);
		$insert_id = $this->db->insert_id();
		return $insert_id;
	}
	var $DBNAME = '';
	public function insert_multiple_table($table, $data, $table2, $data2)
	{
		$this->db->insert($table,$data);
		$id = $this->db->insert_id();
		$this->DBNAME=$id;
		//inserting in 2nd table
		$data2['ref_id'] = $id;
		$this->db->insert($table2,$data2);
		$insert_id = $this->db->insert_id();		
		return $id;	
	}
	public function UpdatePassword($table,$data,$empcode)
	{
		$this->db->where('school_code', $empcode);
		$this->db->update($table, $data);
		$insert_id = $this->db->affected_rows();		
		return $insert_id;
	}
	public function GetData($table,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		//$this->db->order_by("school_code", "asc");
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataAND($table,$col_name='',$id='',$col_name2='',$id2='')
	{
		$this->db->select('*');
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		if($col_name2 != '')
		{
			$this->db->where($col_name2,$id2);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataDesc($table,$col_name='',$id='')
	{
		/*if($id!='')
		$query = $this->db->query("select * from $table where $col_name='$id' or $col_name='$id2'");
		else*/
		$query = $this->db->query("select t1.*,t2.* from exam_form t1 inner join exam_form_back t2 on t1.id=t2.ref_id order by t1.id desc");	
		$row = $query->result_array();
		return $row;
	}
	public function Get_distinct_code_details($table,$distinct,$where,$condition)
	{
		$this->db->distinct();
		$this->db->select($distinct);
		$this->db->order_by('issue_by','ASC');
		$this->db->where($where,$condition);
		$query = $this->db->get($table);
		$row = $query->result_array();		
		return $row;
	}
	
	public function GetDataDesc2($table,$col_name='',$id='',$limit='')
	{
		$this->db->select('*');
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		$this->db->order_by('id','desc');
		if($limit != '')
		{
			$this->db->limit($limit);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataLast50($table,$col_name='',$id='')
	{
	  
		$query = $this->db->query("select * from `exam_form_tb` order by id desc limit 100 ");	
		$row = $query->result_array();
		return $row;
	}
	public function Get_Resitter_Data($table)
	{
		$query = $this->db->query("select * from `exam_form_tb` where `resitter_status` is not null order by course ASC ");	
		$row = $query->result_array();
		return $row;
	}
	public function Get_distinct_institution_details($table,$distinct)
	{
		$this->db->distinct();
		$this->db->select($distinct);
		$query = $this->db->get($table);
		$row = $query->result_array();		
		return $row;
	}
	public function Get_Affected_Details($table)
	{
		$this->db->select('*');
		$this->db->from($table);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}

	public function get_batch_sessions()
	{
		return $this->db->order_by('id', 'DESC')
			->get('batch_session_tb')
			->result_array();
	}

	public function get_exam_session_options()
	{
		$sessions = $this->get_batch_sessions();
		$labels = array();
		foreach ($sessions as $session) {
			$labels[$session['current_session']] = TRUE;
		}

		$form_sessions = $this->db->distinct()
			->select('batch_session')
			->where('batch_session !=', '')
			->order_by('batch_session', 'DESC')
			->get('exam_form_tb')
			->result_array();
		foreach ($form_sessions as $form_session) {
			$label = trim($form_session['batch_session']);
			if ($label !== '' && !isset($labels[$label])) {
				$sessions[] = array('current_session' => $label);
				$labels[$label] = TRUE;
			}
		}
		return $sessions;
	}

	public function get_exam_school_options($session)
	{
		return $this->db->distinct()
			->select('issue_by')
			->where('batch_session', $session)
			->where('issue_by !=', '')
			->order_by('issue_by', 'ASC')
			->get('exam_form_tb')
			->result_array();
	}

	public function get_exam_course_options($session, $school_code)
	{
		return $this->db->distinct()
			->select('course')
			->where('batch_session', $session)
			->where('issue_by', $school_code)
			->where('course !=', '')
			->order_by('course', 'ASC')
			->get('exam_form_tb')
			->result_array();
	}

	public function save_batch_session($id, $data)
	{
		$this->db->where('current_session', $data['current_session']);
		if ($id > 0) {
			$this->db->where('id !=', $id);
		}
		if ($this->db->count_all_results('batch_session_tb') > 0) {
			return 'duplicate';
		}

		$existing = $id > 0
			? $this->db->where('id', $id)->get('batch_session_tb')->row_array()
			: NULL;
		if ($id > 0 && empty($existing)) {
			return 'missing';
		}

		$this->db->trans_begin();
		if ($id > 0) {
			$this->db->where('id', $id)->update('batch_session_tb', $data);
			$old_label = $existing['current_session'];
			if ($old_label !== $data['current_session']) {
				$session_tables = array(
					'exam_form_tb' => 'batch_session',
					'internal_marks_windows' => 'session_label',
					'internal_marks_assessments' => 'session_label',
					'internal_marks_submissions' => 'session_label'
				);
				foreach ($session_tables as $table => $column) {
					if ($this->db->table_exists($table)) {
						$this->db->where($column, $old_label)
							->update($table, array($column => $data['current_session']));
					}
				}
			}
		} else {
			$this->db->insert('batch_session_tb', $data);
		}

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return 'failed';
		}
		$this->db->trans_commit();
		return 'success';
	}

	public function delete_batch_session($id)
	{
		$session = $this->db->where('id', $id)->get('batch_session_tb')->row_array();
		if (empty($session)) {
			return 'missing';
		}

		$session_tables = array(
			'exam_form_tb' => 'batch_session',
			'internal_marks_windows' => 'session_label',
			'internal_marks_assessments' => 'session_label',
			'internal_marks_submissions' => 'session_label'
		);
		foreach ($session_tables as $table => $column) {
			if (
				$this->db->table_exists($table)
				&& $this->db->where($column, $session['current_session'])->count_all_results($table) > 0
			) {
				return 'in_use';
			}
		}

		$this->db->where('id', $id)->delete('batch_session_tb');
		return $this->db->affected_rows() > 0 ? 'success' : 'failed';
	}
	
		
	public function GetDistinct($table,$column,$batch_session)
	{
		$query = $this->db->query("select distinct($column) from $table where batch_session='$batch_session' order by issue_by asc");	
		$row = $query->result_array();
		return $row;
	}
	private function apply_exam_form_list_filters($session, $course, $school_code, $search)
	{
		$this->db->where('batch_session', $session);
		if (is_string($course) && trim($course) !== '') {
			$this->db->where('course', trim($course));
		}
		if (is_string($school_code) && trim($school_code) !== '') {
			$this->db->where('issue_by', trim($school_code));
		}
		if (is_string($search) && trim($search) !== '') {
			$search = trim($search);
			$this->db->group_start()
				->like('course', $search)
				->or_like('issue_by', $search)
				->or_like('ref_no', $search)
				->or_like('name', $search)
				->or_like('father_name', $search)
				->or_like('mother_name', $search)
				->or_like('aadhar', $search)
				->group_end();
		}
	}

	public function count_exam_forms($session, $course = '', $school_code = '', $search = '')
	{
		$this->apply_exam_form_list_filters($session, $course, $school_code, $search);
		return (int) $this->db->count_all_results('exam_form_tb');
	}

	public function GetData3($session = '', $course = '', $school_code = '', $limit = NULL, $offset = 0, $search = '')
	{
		$this->apply_exam_form_list_filters($session, $course, $school_code, $search);
		$query = $this->db->order_by('id', 'DESC');
		if ($limit !== NULL) {
			$query->limit((int) $limit, max(0, (int) $offset));
		}
		return $query->get('exam_form_tb')->result_array();
	}
	public function GetData4($table,$table2='',$col_name='',$id='',$id2='')
	{
		if($id!='')
		$query = $this->db->query("select * from $table where $col_name='$id' or $col_name='$id2'");
		else
		$query = $this->db->query("select * from $table");	
		$row = $query->result_array();
		return $row;
	}
	public function GetDataSelected($select,$table,$col_name='',$id='')
	{
		$this->db->select($select);
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataOrder($table,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		$this->db->order_by('position');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataCount($table)
	{
		$query = $this->db->query("SELECT count(*) as count FROM $table");
		$row = $query->result_array();
		return $row;
	}
	public function GetData2($table,$col_name='',$id='',$col_name1='',$id1='',$col_name2='',$id2='',$col_name3='',$id3='')
	{
		$this->db->select('*');
		$this->db->from($table);
		$this->db->where($col_name,$id);
		$this->db->where($col_name1,$id1);
		if($id2 != '')
		{
			$this->db->where($col_name2,$id2);
		}
		if($id3 != '')
		{
			$this->db->where($col_name3,$id3);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		//print_r($row);
		//die;
		return $row;
	}
	public function GetEmail()
	{
		$query = $this->db->query("SELECT email FROM `college_list` where email is not null");
		$row = $query->result_array();
		return $row;
	}
	public function Get_data_exam($id='')
	{
		if($id!='')
		$query = $this->db->query("select * from exam_form_tb where id=$id");
		else
		{
			if($_SESSION['role']=='institute')
			{
				$school_code = $_SESSION['school_code'];
				$query = $this->db->query("select t1.*,t2.* from exam_form t1 inner join exam_form_back t2 on t1.id=t2.ref_id where t1.issue_by='$school_code'");
			}	
			else
				$query = $this->db->query("select t1.*,t2.* from exam_form t1 inner join exam_form_back t2 on t1.id=t2.ref_id ");
		}
		$row = $query->result_array();
		return $row;
	}
	public function Get_data_admit($id='')
	{
		$query = $this->db->query("select * from  exam_form_tb  where id='$id'");
		$row = $query->result_array();
		return $row;
	}
	public function Get_admit_sub()
	{
		$query = $this->db->query("select * from  subjects ");
		$row = $query->result_array();
		return $row;
	}
	
	public function Create_Batch_Session_Table()
	{
		date_default_timezone_set('Asia/Kolkata');
		$date = date('d_m_Y_h_i_s');		
		$backup_old_table='exam_form_'.$date.'_tb';		
		$this->db->query("CREATE TABLE $backup_old_table LIKE `exam_form_tb`");
		$this->db->query("INSERT INTO $backup_old_table SELECT * FROM `exam_form_tb`");
		$this->db->query("TRUNCATE TABLE `exam_form_tb`");		
		return true;
	}
	
// 	public function Get_data_admit_course($session='',$course='',$issue_by='',$limit='')
// 	{
// 		$query = $this->db->query("select * from `exam_form_tb` where batch_session='$session' and course='$course' and issue_by='$issue_by'  ORDER by roll_id ASC $limit ");
		
		
// 		print_r($this->db->last_query()); 
//         die;
        
        
// 		$row = $query->result_array();
// 		return $row;
// 	}
	
public function Get_data_admit_course($session='', $course='', $issue_by='', $limit='')
{
    $ranges = array(
        'limit 30' => array(0, 30),
        'limit 30,60' => array(30, 30),
        'limit 60,90' => array(60, 30),
        'limit 90,120' => array(90, 30),
        'limit 120,150' => array(120, 30),
        'limit 150,180' => array(150, 30),
        'limit 180,210' => array(180, 30),
        'limit 210,240' => array(210, 30)
    );
    if (!isset($ranges[$limit])) {
        return array();
    }

    $this->db->select('*');
    $this->db->from('exam_form_tb');
    $this->db->where('batch_session', $session);
    $this->db->where('course', $course);
    $this->db->where('issue_by', $issue_by);
    $this->db->order_by('roll_id', 'ASC');
    $this->db->limit($ranges[$limit][1], $ranges[$limit][0]);
    return $this->db->get()->result_array();
}
	public function GetDataJ($select,$table1,$table2,$q1)
	{
		$this->db->select($select);
		$this->db->from($table1);
		$this->db->join($table2, $q1);
		//$this->db->order_by("school_code", "asc");
		$this->db->limit(20);  
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	
	public function GetDataJ2($select,$table1,$table2,$q1,$col_name='',$id='',$col_name2='',$id2='',$col_name3='',$id3='',$col_name4='',$id4='')
	{
		$this->db->select($select);
		$this->db->from($table1);
		$this->db->join($table2, $q1);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		if($col_name2 != '')
		{
			$this->db->where($col_name2,$id2);
		}
		if($col_name3 != '')
		{
			$this->db->where($col_name3,$id3);
			$this->db->or_where($col_name4,$id4);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataBoth($table,$col_name='',$id='',$id2='')
	{
		$this->db->select('*');
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
			$this->db->or_where($col_name,$id2);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataBlock($select,$table,$col_name='',$id='')
	{
		$this->db->select($select);
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where($col_name,$id);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		//print_r($row);
		return $row;
	}
	public function GetDataAppr($select,$table,$col_name='',$id='')
	{
		$this->db->select($select);
		$this->db->from($table);
		if($col_name != '')
		{
			$this->db->where_in($col_name,$id);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		print_r($row);
		return $row;
	}
	public function GetDataAppr2($select,$table,$col_name='',$id='')
	{
		$this->db->select($select);
		$this->db->from('tbl_notification');
		$this->db->join('common_table', 'tbl_notification.com_tbl_id=common_table.id');
		$this->db->join('table_name', 'common_table.tbl_name_id=table_name.id');
		if($col_name != '')
		{
			$this->db->where_in($col_name,$id);
		}
		$query = $this->db->get();
		$row = $query->result_array();
		//print_r($row[0]['ref_name']);--working
		//echo $row[0]['ref_name'];--working
		return $row;
	}
	public function GetDataJoin($table2,$q2,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from('common_table');
		$this->db->join($table2, 'common_table.id='.$q2);
		if($col_name != '')
		{
			$this->db->where_in($col_name, $id);
		}
		$this->db->where('common_table.status', 1);
		//$this->db->order_by('common_table.id', 'DESC');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataJoinSearch($table2,$q2,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from('common_table');
		$this->db->join($table2, 'common_table.id='.$q2);
		if($col_name != '')
		{
			$this->db->where_in($col_name, $id);
		}
		//$this->db->where('common_table.status', 1);
		$this->db->order_by('common_table.id', 'DESC');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataJoinView($table2,$q2,$col_name='',$id='')
	{
		$this->db->select('*');
		$this->db->from('common_table');
		$this->db->join($table2, 'common_table.id='.$q2);
		if($col_name != '')
		{
			$this->db->where_in($col_name, $id);
		}
		//$this->db->where('common_table.status', 1);
		//$this->db->order_by('common_table.id', 'DESC');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function MatchData($table,$col_name='',$com_tbl_id='')
	{
		$this->db->select('*');
		$this->db->from($table);
		$this->db->where($col_name,$com_tbl_id);
		$query = $this->db->get();
		$row =  $query->result_array();
		return $row;	
	}
	public function GetDataJoin3($select,$table1,$table2,$q1,$q2,$table3='',$q3='',$q4='')
	{
		$this->db->select($select);
		$this->db->from($table1);
		$this->db->join($table2, $q1.$q2);
		if($table3 != '')
		{
			$this->db->join($table3, $q3.$q4);
		}
		//if($_SESSION['role']=='district'){
			$where_column = 't1.status';
			$this->db->where($where_column, 1);
		//}
		$query = $this->db->get();
		$row = $query->result_array();
		//print_r($row);
		return $row;
	}
	public function GetCoordinates($id='')
	{
		$this->db->select('tbl_coordinates.*');
		$this->db->from('common_table');
		$this->db->join('tbl_coordinates', 'common_table.id=tbl_coordinates.com_tbl_id');
		$this->db->where('common_table.id',$id);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDataLimit($table)
	{
		$this->db->select('*');
		$this->db->from($table);
		$this->db->order_by('id','desc');
		$this->db->limit('1');
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function Update($table,$data,$id,$where_col)
	{
		$this->db->where($where_col, $id);
		$this->db->update($table, $data);
		$insert_id = $this->db->affected_rows();		
		return $insert_id;
	}
	public function UpdateExamForm($id,$table,$data,$table2,$data2)
	{
		$this->db->where('id', $id);
		$this->db->update($table, $data);
		$this->db->where('ref_id', $id);
		$this->db->update($table2, $data2);
		$insert_id = $this->db->affected_rows();		
		return $insert_id;
	}
	public function Update_Notification_Data($table,$data,$id)
	{
		$this->db->where('id',$id);
		$this->db->update($table,$data);
		return true;
	}
	public function UpdateNotif($table,$data,$id)
	{
		$this->db->where('id', $id);
		$this->db->update($table, $data);
		$insert_id = $this->db->affected_rows();
		return $insert_id;
	}
	public function delete_row($table,$col_name,$id)
	{
		$this->db->where($col_name, $id);
		$this->db->delete($table);
		return true;
	}
	public function DeletePic($table,$col_name='',$id='')
	{
		$this->load->helper("file");
		$this->db->select('*');
		$this->db->from($table);
		$this->db->where($col_name,$id);
		$query = $this->db->get();
		foreach ($query->result() as $row)
		{
        	echo $path =  base_url(); echo $row->img1;
		}
		if(delete_files($path)) 
		{
		     echo 'deleted successfully';
		}
		else 
		{
		     echo 'errors occured';
		}
	}
	public function GetNames($table1,$table2,$q1,$q2,$table3='',$q3='',$q4='',$district_id='',$block_id='',$panchayat_id=''){
		$this->db->select('*');
		$this->db->from($table1);
		$this->db->join($table2, $q1.$q2);
		if($table3 != '')
		{
			$this->db->join($table3, $q3.$q4);
		}
		if($district_id!=''){
			//$where = '(t1.district_id=$district_id)';
       		$this->db->where('t1.district_id',$district_id);
		}
		if($block_id!=''){
			//$where = '(t1.district_id=$district_id)';
       		$this->db->where('t1.block_id',$block_id);
       		$this->db->where('t1.district_id',$district_id);	
		}
		if($panchayat_id!=''){
			//$where = '(t1.district_id=$district_id)';
       		$this->db->where('t1.id',$panchayat_id);
       		$this->db->where('t1.district_id',$district_id);
       		$this->db->where('t1.block_id',$block_id);
		}
		$this->db->order_by('t1.id','desc');
		$this->db->limit('1');
		$query = $this->db->get();
		$row = $query->result_array();
		//print_r($row);
		//die;
		return $row;
	}
	public function GetNamesForView($com_tbl_id){
		$this->db->select('tpl.*,td.district,tb.block,tp.panchayat');
		$this->db->from('tbl_panchayat_level tpl');
		$this->db->join('tbl_district td', 'tpl.district_id=td.id');
		$this->db->join('tbl_block tb', 'tpl.block_id=tb.id');
		$this->db->join('tbl_panchayat tp', 'tpl.panchayat_id=tp.id');
		$this->db->where('tpl.com_tbl_id',$com_tbl_id);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetDistrictId($dist_name){
		$this->db->select('tpl.*,td.district');
		$this->db->from('tbl_panchayat_level tpl');
		$this->db->join('tbl_district td', 'tpl.district_id=td.id');
		$this->db->where('td.district',$dist_name);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	public function GetRow($keyword,$col_name='',$table='') {        
        //$this->db->order_by('id', 'DESC');
        $this->db->select($col_name);
        $this->db->distinct();
        $this->db->like($col_name, $keyword);
        return $this->db->get($table)->result_array();
    }
	public function GetRowSecond($keyword,$col_name='',$table='',$main_crop='') {        
        $this->db->select($col_name);
        $this->db->distinct();
        $this->db->like($col_name, $keyword);
        $this->db->where('scn_name', $main_crop);
        $this->db->order_by('id', 'DESC');
        return $this->db->get($table)->result_array();
    }
	
	
	
	
	public function count_aadhar($value)
	{
		$this->db->select('*');
		$this->db->from('exam_form_tb');
		$this->db->where('aadhar',$value);		
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	
	// public function Get_Affected_Details($table)
	// {
		// $this->db->select('*');
		// $this->db->from($table);
		// $query = $this->db->get();
		// $row = $query->result_array();
		// return $row;
	// }
	
	public function Get_Ref_Affected_Details($table,$id)
	{
		$this->db->select('*');
		$this->db->from($table);
		$this->db->where('id',$id);
		$query = $this->db->get();
		$row = $query->result_array();
		return $row;
	}
	
	public function Update_institution_details($table,$data,$id)
	{
		$this->db->where('id', $id);
		$this->db->update($table, $data);
		return true;
	}
	
	//center
	public function insert_center($data) {
    return $this->db->insert('center_db', $data); // replace 'centers' with your actual table name
}

}
?>