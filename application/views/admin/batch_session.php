<style>
.title-margin
{
	
    padding-bottom: 5px;
    border-bottom: 1px dashed  #c3c3c3;
    text-align: left;
	font-family: cursive;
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
						<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>  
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
			<div class="col-md-12">  
				<div class="card">
					<div class="card-header-primary">
						<span>Exam Session Management</span>
					</div>	
					<div class="card-body">	
						<p>Add, edit, or remove exam sessions here. Multiple sessions can be open at the same time; institutions select the session when submitting forms.</p>
						<p>Generate roll numbers and export forms from the actions for each session.</p>
					</div>
				</div>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12">  
				<div class="card">
					<div class="card-header-primary">
						<span>Add Exam Session</span>
					</div>	
					<div class="card-body">	
						<form method="post" action="<?php echo base_url('update_batch_session'); ?>">
							<input type="hidden" name="edit_id" value="0">
							<div class="row">
								<div class="col-md-4">
									<label>Session name</label>
									<input type="text" class="form-control" name="session" maxlength="100" required autocomplete="off">
								</div>
								<div class="col-md-2">
									<label>Opening date</label>
									<input type="text" name="open_date" class="form-control datepicker" required autocomplete="off">
								</div>
								<div class="col-md-2">
									<label>Opening time</label>
									<input type="time" name="open_time" class="form-control" step="1" value="00:00:00" required>
								</div>
								<div class="col-md-2">
									<label>Closing date</label>
									<input type="text" name="close_date" class="form-control datepicker" required autocomplete="off">
								</div>
								<div class="col-md-2">
									<label>Closing time</label>
									<input type="time" name="close_time" class="form-control" step="1" value="23:59:59" required>
								</div>
								<div class="col-md-3 mt-3">
									<label>Status</label>
									<select class="form-control" name="status" required>
										<option value="Active">Active</option>
										<option value="Expired">Expired</option>
									</select>
								</div>
								<div class="col-md-3 mt-3">
									<button type="submit" class="btn btn-success">Add Session</button>
								</div>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12">
				<div class="card">
					<div class="card-header-success">
						<span>Exam Sessions</span>
					</div>
					<div class="card-body">
						<p class="text-muted">More than one session can be active when their date and time windows overlap. Institutions choose which open session to use.</p>
						<div class="toolbar">							
							<!-- Add Aditional Section Contntent Here.... -->					
						</div>
						<div class="material-datatables">
							<table id="datatables" class="table table-striped table-bordered" style="width: 100%">
								<thead>
									<th>#</th>
									<th>Current Exam Batch Session </th>
									<th>Form Filling Opens At</th>
									<th>Form Filling Closes At</th>
									<th>Status</th>
									<th class="disabled-sorting">Action</th>
								</thead>
								<tbody>
									<?php 
									$i=1; 
									foreach ($row as $key) 
									{ 
										?>
										<tr>
											<td><?php echo $i;?></td>
											<td><?php echo html_escape($key['current_session']);?></td>
											<td><?php echo html_escape($key['form_open']); ?><br><small><?php echo html_escape(isset($key['form_open_time']) ? $key['form_open_time'] : '00:00:00'); ?></small></td>
											<td><?php echo html_escape($key['form_close']); ?><br><small><?php echo html_escape(isset($key['form_close_time']) ? $key['form_close_time'] : '23:59:59'); ?></small></td>
											<td><?php echo html_escape($key['status']);?></td>
											<td>
												<a class="btn btn-success btn-sm" title="Edit" data-toggle="modal" data-target="#EditmyModal<?php echo $key['id'];?>" href="javascript:void();"><i class="fa fa-pencil"></i></a> 
												<a class="btn btn-info btn-sm" title="Export this session" href="<?php echo base_url('export/createXLS/' . (int) $key['id']); ?>">Export</a>
												<form method="post" action="<?php echo base_url('generate_rollno_session'); ?>" style="display:inline;">
													<input type="hidden" name="session" value="<?php echo html_escape($key['current_session']); ?>">
													<button type="submit" class="btn btn-warning btn-sm">Generate Roll No</button>
												</form>
												<form method="post" action="<?php echo base_url('delete_batch_session'); ?>" style="display:inline;" onsubmit="return confirm('Delete this session? Sessions with exam forms or marks data cannot be deleted.');">
													<input type="hidden" name="session_id" value="<?php echo (int) $key['id']; ?>">
													<button type="submit" class="btn btn-danger btn-sm" title="Delete">Delete</button>
												</form>
											</td>
										</tr>
										
										
										<div class="modal" id="EditmyModal<?php echo $key['id'];?>">
											<div class="modal-dialog modal-md">
												<div class="modal-content">
													<!-- Modal Header -->
													<div class="modal-header">														
														<h4 class="modal-title">Edit Current Batch Session</h4>
														<button type="button" class="btn btn-danger btn-sm" data-dismiss="modal">X</button>																																	
													</div>
													<div class="modal-body">
														<form method="post" action="<?php echo base_url('update_batch_session');?>"  >
															<input type="hidden" name="edit_id" value="<?php echo $key['id'];?>">											
															<div class="row">
																<div class="col-sm-12">
																	<div class="form-group bmd-form-group">
																		<label class="bmd-label-floating">Current Batch Session </label>
																		<input type="text" class="form-control" value="<?php echo html_escape($key['current_session']);?>" name="session" maxlength="100" required autocomplete="off">
																	</div>
																</div>
																<div class="col-sm-6">
																	<div class="form-group bmd-form-group is-filled">
																		<label class="bmd-label-floating">Form Filling Open Date </label>
																		<input type="text" name="open_date" class="form-control datepicker" value="<?php echo html_escape($key['form_open']);?>" required autocomplete="off">
																	</div>
																</div>
																<div class="col-sm-6">
																	<div class="form-group bmd-form-group is-filled">
																		<label>Form Filling Open Time</label>
																		<input type="time" name="open_time" class="form-control" step="1" value="<?php echo html_escape(isset($key['form_open_time']) ? $key['form_open_time'] : '00:00:00'); ?>" required>
																	</div>
																</div>
																<div class="col-sm-6">
																	<div class="form-group bmd-form-group is-filled">
																		<label class="bmd-label-floating">Form Filling Close Date </label>
																		<input type="text" name="close_date" class="form-control datepicker" value="<?php echo html_escape($key['form_close']);?>" required autocomplete="off">
																	</div>																	
																</div>
																<div class="col-sm-6">
																	<div class="form-group bmd-form-group is-filled">
																		<label>Form Filling Closing Time</label>
																		<input type="time" name="close_time" class="form-control" step="1" value="<?php echo html_escape(isset($key['form_close_time']) ? $key['form_close_time'] : '23:59:59'); ?>" required>
																	</div>
																</div>
																<div class="col-sm-12">
																	<div class="form-group bmd-form-group is-filled">
																		<label class="bmd-label-floating">Choose Status </label>
																		<select class="form-control" name="status" required="">
																			<option value="Active" <?php echo $key['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
																			<option value="Expired" <?php echo $key['status'] === 'Expired' ? 'selected' : ''; ?>>Expired</option>
																		</select>								
																	</div>
																</div>
																<div class="col-sm-2">
																	<button type="submit" class="btn btn-success btn-block">Update</button>
																</div>								
															</div>
														</form>
													</div>													
												</div>
											</div>
										</div>
										<?php 
										$i++; 
									} 
									?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
		
	</div>
</div>

