	<footer class="footer">
		<div class="container-fluid">          
			<div class="copyright float-right">
				&copy; 2018 - <?php echo date('Y'); ?> made with <i class="material-icons">favorite</i> By
				<a href="https://www.hitcs.in/" target="_blank">Hitcs Pvt. Ltd.</a> For A Better Web Solution.
			</div>
		</div>
	</footer>
</div> 
</body>
<script src="<?php echo base_url('assets_admin/js/core/jquery.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/core/popper.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/core/bootstrap-material-design.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/plugins/perfect-scrollbar.jquery.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/plugins/jquery.validate.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/plugins/moment.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/plugins/jquery.dataTables.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/plugins/bootstrap-datetimepicker.min.js')?>"></script>
<script src="<?php echo base_url('assets_admin/js/material-dashboard.minf066.js?v=2.1.0')?>"></script>
<script>
$(document).ready(function() 
{
	// initialise Datetimepicker and Sliders
	md.initFormExtendedDatetimepickers();
	if ($('.slider').length != 0) 
	{
		md.initSliders();
	}
});
</script>
<script type="text/javascript">
window.setTimeout(function() 
{
	$(".alert").fadeTo(500, 0).slideUp(500, function()
	{
		$(this).remove(); 
	});
}, 5000);
</script>
<script>
$(document).ready(function() 
{
	$('#datatables').DataTable(
	{
		"pagingType": "full_numbers",
		"lengthMenu": [
		[15, 30, 50,100, -1],
		[15, 30, 50,100, "All"]
		],
		responsive: true,
		language: 
		{
			search: "_INPUT_",
			searchPlaceholder: "Search records",
		}
	});

	var table = $('#datatable').DataTable();

	//Like record
	table.on('click', '.like', function() 
	{
		alert('You clicked on Like button');
	});
});
</script>
<script type="text/javascript">	
	$('.sidebar .sidebar-wrapper, .main-panel').perfectScrollbar();	
	$('.main-panel').perfectScrollbar('destroy');	
	$('.main-panel').perfectScrollbar('update');
</script>
<?php if ($this->session->userdata('role') === 'institute' && (string) $this->session->userdata('loginstatus') === '1') { ?>
<script>
(function() {
	var refreshUrl = <?php echo json_encode(base_url('institution_session_heartbeat')); ?>;
	var loginUrl = <?php echo json_encode(base_url('institution_login')); ?>;
	var csrfName = <?php echo json_encode($this->security->get_csrf_token_name()); ?>;
	var csrfHash = <?php echo json_encode($this->security->get_csrf_hash()); ?>;
	var activeWindow = 5 * 60 * 1000;
	var lastActivity = Date.now();
	var requestInFlight = false;

	function recordActivity() {
		lastActivity = Date.now();
	}

	['click', 'keydown', 'mousemove', 'scroll', 'touchstart', 'input'].forEach(function(eventName) {
		document.addEventListener(eventName, recordActivity, {passive: true});
	});

	document.addEventListener('visibilitychange', function() {
		if (!document.hidden) {
			recordActivity();
		}
	});

	window.setInterval(function() {
		if (
			requestInFlight
			|| document.hidden
			|| Date.now() - lastActivity > activeWindow
		) {
			return;
		}

		requestInFlight = true;
		var body = new URLSearchParams();
		body.set(csrfName, csrfHash);

		fetch(refreshUrl, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				'X-Requested-With': 'XMLHttpRequest'
			},
			body: body.toString()
		}).then(function(response) {
			requestInFlight = false;
			if (response.status === 401) {
				window.location.assign(loginUrl);
				return null;
			}
			if (!response.ok) {
				console.error('Institution session refresh failed with status ' + response.status + '.');
				return null;
			}
			return response.json();
		}).then(function(result) {
			if (result && result.active !== true) {
				console.error('Institution session refresh returned an unexpected response.');
			}
		}).catch(function(error) {
			requestInFlight = false;
			console.error('Institution session refresh request failed.', error);
		});
	}, 4 * 60 * 1000);
})();
</script>
<?php } ?>
</body>
</html>