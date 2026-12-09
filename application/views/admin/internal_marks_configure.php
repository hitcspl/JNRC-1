<div class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo html_escape($message_type); ?>"><?php echo html_escape($message); ?></div>
                <?php endif; ?>
                <div class="card">
                    <div class="card-header card-header-primary">
                        <h4 class="card-title">Practical Marks Configuration</h4>
                        <p class="card-category">Set practical marks for regular subjects. Third Year GNM internship subjects have separate theory and term mark settings.</p>
                    </div>
                    <div class="card-body">
                        <?php if ($session === ''): ?>
                            <div class="alert alert-warning">No current exam session is configured. Set it in Manage Exam Form before configuring marks.</div>
                        <?php else: ?>
                            <p><strong>Current exam session:</strong> <?php echo html_escape($session); ?></p>
                        <?php endif; ?>
                        <h5>Configured assessments for this exam session</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr><th>Course / year</th><th>Enabled components</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                <?php if (empty($configured_contexts)): ?>
                                    <tr><td colspan="3">No assessments configured for the current exam session.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($configured_contexts as $configured_context): ?>
                                        <tr>
                                            <td><?php echo html_escape($configured_context['course']); ?></td>
                                            <td><?php echo (int) $configured_context['enabled_component_count']; ?></td>
                                            <td>
                                                <a class="btn btn-sm btn-primary" href="<?php echo base_url('admin/internal-marks/configure/edit?' . http_build_query(array('course' => $configured_context['course']))); ?>">
                                                    Edit
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <hr>
                        <h5>Create or open a configuration</h5>
                        <p class="text-muted">Choose the course and year for the current exam session. Third Year GNM includes two additional internship subjects with separate theory and term marks.</p>
                        <form method="get" action="<?php echo base_url('admin/internal-marks/configure/edit'); ?>">
                            <div class="row">
                                <div class="col-md-4">
                                    <label>Course / year</label>
                                    <select class="form-control" name="course" required>
                                        <option value="">Select</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo html_escape($course); ?>"><?php echo html_escape($course); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4"><button class="btn btn-primary" type="submit" <?php echo $session === '' ? 'disabled' : ''; ?>>Load Subjects</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
