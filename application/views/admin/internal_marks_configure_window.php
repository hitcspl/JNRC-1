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
                        <p class="card-category"><?php echo html_escape($course . ' — ' . $session); ?></p>
                    </div>
                    <div class="card-body">
                        <p>
                            <a class="btn btn-outline-primary" href="<?php echo base_url('admin/internal-marks/configure'); ?>">Back to configurations</a>
                        </p>

                        <h5>Set subject practical and internship marks</h5>
                        <?php echo form_open('admin/internal-marks/configure/save'); ?>
                            <input type="hidden" name="course" value="<?php echo html_escape($course); ?>">
                                <p class="text-muted mt-2">Assessment definitions are locked after marks have been entered for this exam session and course.</p>
                                <h5>Institution entry window</h5>
                                <div class="row">
                                    <div class="col-md-4">
                                        <label for="internal-marks-start">Opens</label>
                                        <input class="form-control" id="internal-marks-start" type="datetime-local" name="starts_at" value="<?php echo !empty($window['starts_at']) ? html_escape(date('Y-m-d\TH:i', strtotime($window['starts_at']))) : ''; ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="internal-marks-end">Closes</label>
                                        <input class="form-control" id="internal-marks-end" type="datetime-local" name="ends_at" value="<?php echo !empty($window['ends_at']) ? html_escape(date('Y-m-d\TH:i', strtotime($window['ends_at']))) : ''; ?>" required>
                                    </div>
                                    <div class="col-md-4 align-self-end">
                                        <div class="form-check">
                                            <label class="form-check-label">
                                                <input class="form-check-input" type="checkbox" name="is_open" value="1" <?php echo $window && (int) $window['is_open'] === 1 ? 'checked' : ''; ?>>
                                                Allow institution mark entry during this window
                                                <span class="form-check-sign"><span class="check"></span></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted">The entry window applies to institution draft and final submissions. Admins can still edit submitted marks from the submission review page.</p>
                                <?php if (empty($subjects)): ?>
                                    <div class="alert alert-warning">No subjects are configured for this course/year.</div>
                                <?php endif; ?>
                            <?php
                            $available_components = array();
                            $component_labels = array(
                                'practical' => 'Practical',
                                'theory' => 'Internship — Theory',
                                'internship' => 'Internship — Term'
                            );
                            foreach ($subjects as $subject) {
                                foreach ($subject['components'] as $component => $config) {
                                    $available_components[$component] = TRUE;
                                }
                            }
                            foreach (array('practical', 'theory', 'internship') as $component):
                                if (!isset($available_components[$component])) {
                                    continue;
                                }
                            ?>
                                <h5><?php echo html_escape($component_labels[$component]); ?> marks</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm">
                                        <thead>
                                            <tr><th>Subject</th><th>Enabled</th><th>Maximum</th><th>Pass mark</th></tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($subjects as $subject): ?>
                                            <?php if (!isset($subject['components'][$component])) { continue; } ?>
                                            <?php $config = $subject['components'][$component]; ?>
                                            <tr>
                                                <td><?php echo html_escape($subject['subject_code'] . ' — ' . $subject['subject_name']); ?></td>
                                                <td>
                                                    <input class="assessment-enabled" type="checkbox" aria-label="Enable <?php echo html_escape($component_labels[$component]); ?> marks for <?php echo html_escape($subject['subject_code']); ?>" name="assessments[<?php echo (int) $subject['id']; ?>][<?php echo html_escape($component); ?>][enabled]" value="1" <?php echo !empty($config['is_enabled']) ? 'checked' : ''; ?>>
                                                </td>
                                                <td><input class="form-control assessment-marks" type="number" min="0.01" step="0.01" aria-label="<?php echo html_escape($component_labels[$component]); ?> maximum marks for <?php echo html_escape($subject['subject_code']); ?>" name="assessments[<?php echo (int) $subject['id']; ?>][<?php echo html_escape($component); ?>][max_marks]" value="<?php echo html_escape($config['max_marks']); ?>"></td>
                                                <td><input class="form-control assessment-marks" type="number" min="0" step="0.01" aria-label="<?php echo html_escape($component_labels[$component]); ?> pass mark for <?php echo html_escape($subject['subject_code']); ?>" name="assessments[<?php echo (int) $subject['id']; ?>][<?php echo html_escape($component); ?>][pass_marks]" value="<?php echo html_escape($config['pass_marks']); ?>"></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endforeach; ?>
                            <p class="form-text text-muted">Enable a component for each subject to make its maximum and pass-mark fields editable.</p>
                            <button class="btn btn-success" type="submit">Save marks configuration</button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.assessment-enabled').forEach(function (checkbox) {
    var row = checkbox.closest('tr');
    var marksInputs = row.querySelectorAll('.assessment-marks');
    var updateFields = function () {
        marksInputs.forEach(function (input) {
            input.disabled = !checkbox.checked;
            input.required = checkbox.checked;
        });
    };
    checkbox.addEventListener('change', updateFields);
    updateFields();
});
</script>
