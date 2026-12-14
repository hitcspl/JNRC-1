<style>
.exam-form-table .marks-export-only {
	display: none !important;
}
</style>
<div class="content">
	<div class="container-fluid">
		<div class="row">
			<div class="col-lg-12">
				<?php
				if (isset($_SESSION['errmsg']))
				{
					?>
					<div class="alert alert-<?php echo $_SESSION['msg']; ?> alert-dismissible">
						<strong><?php echo $_SESSION['errmsg']; ?></strong>
					</div>
					<?php
					unset($_SESSION['msg']);
					unset($_SESSION['errmsg']);
				}
				?>
			</div>
		</div>
		<div class="row">
			<div class="col-lg-12">
				<div class="card">
					<div class="card-header-warning">
						<span><?php echo $title; ?> <small class="badge badge-success">( <?php echo html_escape($card_title); ?> )</small></span>
					</div>
					<div class="card-body">
						<div class="toolbar mt-2">
							<form action="<?php echo base_url('admin_view_exam_form');?>" method="get">
								<div class="row">
									<div class="col-sm-2">
										<div class="form-group bmd-form-group">
											<select class="form-control session" onchange="get_school_session()" name="session" required>
												<option value="">Choose Exam Session</option>
												<?php
												foreach ($batch_session_year as $bsy)
												{
													?>
													<option value="<?php echo html_escape($bsy['current_session']); ?>" <?php echo $selected_session === $bsy['current_session'] ? 'selected' : ''; ?>><?php echo html_escape($bsy['current_session']); ?></option>
													<?php
												}
												?>
											</select>
										</div>
									</div>
									<div class="col-sm-2">
										<div class="form-group bmd-form-group">
											<select class="form-control school_code" id="session_type" name="school_code" onchange="get_school_course()">
												<option value="">All Schools</option>
												<?php foreach ($school_options as $school): ?>
													<option value="<?php echo html_escape($school['issue_by']); ?>" <?php echo $selected_school_code === $school['issue_by'] ? 'selected' : ''; ?>><?php echo html_escape($school['issue_by']); ?></option>
												<?php endforeach; ?>
											</select>
										</div>
									</div>
									<div class="col-sm-2">
										<div class="form-group bmd-form-group">
											<select name="course_type" id="course_type" class="form-control">
												<option value="">All Courses</option>
												<?php foreach ($course_options as $course): ?>
													<option value="<?php echo html_escape($course['course']); ?>" <?php echo $selected_course_type === $course['course'] ? 'selected' : ''; ?>><?php echo html_escape($course['course']); ?></option>
												<?php endforeach; ?>
											</select>
										</div>
									</div>
									<div class="col-sm-2">
										<div class="form-group bmd-form-group">
											<input type="text" name="search" class="form-control" value="<?php echo html_escape($search); ?>" placeholder="Search students">
										</div>
									</div>
									<div class="col-sm-2">
										<input type="submit" name="submit" value="Search" formnovalidate class="btn btn-info btn-block">
									</div>

								</div>
							</form>
						</div>
						<hr>
						<?php if ($selected_session !== ''): ?>
							<?php
								$export_query = array(
									'session' => $selected_session,
									'school_code' => $selected_school_code,
									'course_type' => $selected_course_type,
									'search' => $search
								);
							?>
							<div class="mb-2">
								<a class="btn btn-sm btn-info" href="<?php echo base_url('export/admin-exam-forms/csv?' . http_build_query($export_query)); ?>">Export all matching CSV</a>
								<a class="btn btn-sm btn-success" href="<?php echo base_url('export/admin-exam-forms/excel?' . http_build_query($export_query)); ?>">Export all matching Excel</a>
							</div>
						<?php endif; ?>
						<div class="material-datatables table-responsive">
							<table id="datatables" class="table table-bordered exam-form-table" style="width:100%">
								<thead>
									<tr>
										<th>#</th>
										<th>Course</th>
										<th>Issue By</th>
										<th>Ref No.</th>
										<th>Name</th>
										<th>Father's Name</th>
										<th>Mother's Name</th>
										<th>Aadhar</th>
										<th>DOB</th>
										<th>Training School</th>
										<th>Medium</th>
										<th>Image</th>
										<th>MarkSheet</th>
										<th>Report</th>
										<th>Action</th>
									</tr>
								</thead>
								<tbody>
									<?php
									$i = (($page - 1) * $per_page) + 1;
									foreach ($row as $key)
									{
										$folder = 'uploads/exam_form/'.$key['ref_no'].'/';
										$candidate_photo = exam_form_upload_url($key['ref_no'], isset($key['img1']) ? $key['img1'] : '');
										?>
										<tr>
											<td><?php echo $i; ?></td>
											<td><?php echo html_escape($key['course']); ?></td>
											<td><?php echo html_escape($key['issue_by']); ?></td>
											<td><?php echo html_escape($key['ref_no']); ?></td>
											<td><?php echo html_escape($key['name']); ?></td>
											<td><?php echo html_escape($key['father_name']); ?></td>
											<td><?php echo html_escape($key['mother_name']); ?></td>
											<td><?php echo html_escape($key['aadhar']); ?></td>
											<td><?php echo html_escape($key['dob']); ?></td>
											<td><?php echo html_escape($key['train_school']); ?></td>
											<td><?php echo html_escape($key['medium_exam']); ?></td>
											<td>
												<?php if ($candidate_photo !== ''): ?>
													<?php if (exam_form_upload_is_pdf(isset($key['img1']) ? $key['img1'] : '')): ?>
														<a href="<?php echo html_escape($candidate_photo); ?>" class="btn btn-sm btn-info" target="_blank" rel="noopener">View photo PDF</a>
													<?php else: ?>
														<a href="<?php echo html_escape($candidate_photo); ?>" target="_blank" rel="noopener">
															<img class="img-responsive img-thumbnail" loading="lazy" src="<?php echo html_escape($candidate_photo); ?>" alt="Candidate photo" style="height:70px;" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
															<span class="text-muted" hidden>Image unavailable</span>
														</a>
													<?php endif; ?>
												<?php else: ?>
													<span class="text-muted">No image available</span>
												<?php endif; ?>
											</td>
											<td><a href="<?php echo base_url($folder.$key['passing_marksheet']); ?>" class="btn btn-sm btn-info btn-block" target="_blank">Marksheet</a></td>
											<td>
												<a href="<?php echo base_url($folder.$key['file1']); ?>" class="btn btn-sm btn-info btn-block" target="_blank">Matric</a>
												<a href="<?php echo base_url($folder.$key['file2']); ?>" class="btn btn-sm btn-info btn-block" target="_blank">Inter</a>
											</td>
											<td>
												<a title="View Detail" href="<?php echo base_url('admin_view_exam_detail/').$key['id']; ?>" class="btn btn-sm btn-info" target="_blank"><i class="fa fa-eye"></i></a>
												<a title="Edit Detail" href="<?php echo base_url('admin_edit_exam_detail/').$key['id']; ?>" class="btn btn-sm btn-warning" target="_blank"><i class="fa fa-edit"></i></a>
												<a title="Update Remarks" href="javascript:void(0);" data-toggle="modal" data-target="#ViewmyModal<?php echo $key['id']; ?>" class="btn btn-sm btn-success"><i class="fa fa-pencil"></i></a>
												<a title="Get Admit Card" href="<?php echo base_url('get_admit/').$key['id']; ?>" class="btn btn-sm btn-primary" target="_blank"><i class="fa fa-print"></i></a>
											</td>
										</tr>
										<?php
										$i++;
									}
									if (empty($row)):
										?>
										<tr><td colspan="15">No exam forms match these filters.</td></tr>
										<?php
									endif;
									?>
								</tbody>
							</table>
						</div>
						<p class="text-muted">
							<?php if ($total_rows > 0): ?>
								Showing <?php echo (($page - 1) * $per_page) + 1; ?> to <?php echo min($page * $per_page, $total_rows); ?> of <?php echo (int) $total_rows; ?> records
							<?php else: ?>
								<?php echo (int) $total_rows; ?> records
							<?php endif; ?>
						</p>
						<?php if ($total_pages > 1): ?>
							<?php
								$start_page = max(1, min($page - 2, $total_pages - 4));
								$end_page = min($total_pages, $start_page + 4);
								$page_query = array(
									'session' => $selected_session,
									'school_code' => $selected_school_code,
									'course_type' => $selected_course_type,
									'search' => $search,
									'submit' => 'Search'
								);
							?>
							<nav aria-label="Exam form pages" class="d-flex flex-wrap align-items-center">
								<?php if ($page > 1): ?>
									<?php $page_query['page'] = $page - 1; ?>
									<a class="btn btn-sm btn-outline-primary mr-1 mb-1" href="<?php echo base_url('admin_view_exam_form?' . http_build_query($page_query)); ?>">Previous</a>
								<?php endif; ?>
								<?php if ($start_page > 1): ?>
									<?php $page_query['page'] = 1; ?>
									<a class="btn btn-sm btn-outline-primary mr-1 mb-1" href="<?php echo base_url('admin_view_exam_form?' . http_build_query($page_query)); ?>">1</a>
									<?php if ($start_page > 2): ?><span class="mr-1 mb-1" aria-hidden="true">&hellip;</span><?php endif; ?>
								<?php endif; ?>
								<?php for ($page_number = $start_page; $page_number <= $end_page; $page_number++): ?>
									<?php $page_query['page'] = $page_number; ?>
									<a class="btn btn-sm mb-1 mr-1 <?php echo $page_number === $page ? 'btn-primary' : 'btn-outline-primary'; ?>"
										<?php echo $page_number === $page ? 'aria-current="page"' : ''; ?>
										href="<?php echo base_url('admin_view_exam_form?' . http_build_query($page_query)); ?>">
										<?php echo $page_number; ?>
									</a>
								<?php endfor; ?>
								<?php if ($end_page < $total_pages): ?>
									<?php if ($end_page < $total_pages - 1): ?><span class="mr-1 mb-1" aria-hidden="true">&hellip;</span><?php endif; ?>
									<?php $page_query['page'] = $total_pages; ?>
									<a class="btn btn-sm btn-outline-primary mr-1 mb-1" href="<?php echo base_url('admin_view_exam_form?' . http_build_query($page_query)); ?>"><?php echo $total_pages; ?></a>
								<?php endif; ?>
								<?php if ($page < $total_pages): ?>
									<?php $page_query['page'] = $page + 1; ?>
									<a class="btn btn-sm btn-outline-primary mb-1" href="<?php echo base_url('admin_view_exam_form?' . http_build_query($page_query)); ?>">Next</a>
								<?php endif; ?>
							</nav>
						<?php endif; ?>

						<?php // Modals are kept outside the table so the table HTML stays valid ?>
						<?php foreach ($row as $key): ?>
							<div class="modal fade" id="ViewmyModal<?php echo $key['id']; ?>" tabindex="-1" role="dialog">
								<div class="modal-dialog" role="document">
									<div class="modal-content">
										<div class="modal-header">
											<h5 class="modal-title">Edit Detail</h5>
											<button type="button" class="btn btn-danger btn-sm" data-dismiss="modal">X</button>
										</div>
										<div class="modal-body">
											<form action="<?php echo base_url('edit_admin_exam_form'); ?>" method="post">
												<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
												<input type="hidden" name="edit_ref_id" value="<?php echo $key['id']; ?>">
												<div class="row">
													<div class="col-sm-12">
														<div class="form-group bmd-form-group">
															<label class="bmd-label-floating">Name:</label>
															<input type="text" name="edit_student_name" value="<?php echo html_escape($key['name']); ?>" class="form-control" required autocomplete="off">
														</div>
													</div>
													<div class="col-sm-12">
														<div class="form-group bmd-form-group">
															<label class="bmd-label-floating">Remarks:</label>
															<input type="text" name="edit_remarks" value="<?php echo html_escape($key['remarks']); ?>" class="form-control" autocomplete="off">
														</div>
													</div>
												</div>
												<button type="submit" class="btn btn-success">Update changes</button>
											</form>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<script type="text/javascript">
function get_school_session()
{
	var session = $('.session').val();
	$('#session_type').html('<option value="">Loading schools...</option>');
	$('#course_type').html('<option value="">All Courses</option>');
	if (!session) {
		$('#session_type').html('<option value="">All Schools</option>');
		return;
	}

	$.ajax({
		url: "<?php echo base_url('fetch_session'); ?>",
		type: "POST",
		data: {
			session: session,
			'<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>'
		},
		success: function(data)
		{
			$('#session_type').html(data);
		},
		error: function()
		{
			$('#session_type').html('<option value="">Unable to load schools</option>');
		}
	});
}

function get_school_course()
{
	var session = $('.session').val();
	var school_code = $('.school_code').val();
	if (!session || !school_code) {
		$('#course_type').html('<option value="">All Courses</option>');
		return;
	}

	$('#course_type').html('<option value="">Loading courses...</option>');
	$.ajax({
		url: "<?php echo base_url('fetch_course'); ?>",
		type: "POST",
		data: {
			session: session,
			school_code: school_code,
			'<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>'
		},
		success: function(data)
		{
			$('#course_type').html(data);
		},
		error: function()
		{
			$('#course_type').html('<option value="">Unable to load courses</option>');
		}
	});
}
</script>
