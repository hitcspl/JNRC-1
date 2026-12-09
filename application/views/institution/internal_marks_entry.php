<div class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo html_escape($message_type); ?>"><?php echo html_escape($message); ?></div>
                <?php endif; ?>
                <div class="card">
                    <div class="card-header card-header-primary">
                        <h4 class="card-title"><?php echo $context['course'] === '3rd Year GNM' ? 'Enter Practical &amp; Internship Marks' : 'Enter Practical Marks'; ?></h4>
                        <p class="card-category"><?php echo html_escape($context['course'] . ' — ' . $context['session_label']); ?> · <?php echo html_escape($institution['school_name']); ?></p>
                    </div>
                    <div class="card-body">
                        <p><a class="btn btn-outline-primary" href="<?php echo base_url('institution/internal-marks'); ?>">Back to sessions</a></p>
                        <?php if ($submission && $submission['status'] === 'submitted'): ?>
                            <div class="alert alert-success">
                                Submitted and locked<?php echo $submission['submitted_at'] ? ' on ' . html_escape($submission['submitted_at']) : ''; ?>.
                                The entry window may remain open until <?php echo html_escape($context['ends_at']); ?>, but this submission cannot be edited unless JNRC Admin reopens it.
                            </div>
                        <?php elseif ($submission && $submission['status'] === 'reopened'): ?>
                            <div class="alert alert-warning">
                                JNRC Admin has allowed corrections<?php if (!empty($submission['reopen_reason'])): ?>: <?php echo nl2br(html_escape($submission['reopen_reason'])); ?><?php endif; ?>.
                                Your edits are being audited; resubmit to lock the corrected marks.
                            </div>
                        <?php elseif (!$window_open): ?>
                            <div class="alert alert-warning">The entry window is closed or has not started. You can view saved marks but cannot make changes.</div>
                        <?php endif; ?>
                        <?php if (!empty($assessments) && !empty($progress['student_total'])): ?>
                            <?php $completion_percent = (int) round($progress['students_complete'] * 100 / $progress['student_total']); ?>
                            <div class="alert alert-info">
                                <h5>Institution submission progress</h5>
                                <p class="mb-2"><strong><?php echo (int) $progress['students_complete']; ?> of <?php echo (int) $progress['student_total']; ?> students complete</strong>. A student is complete when every configured component has a saved Present or Absent entry.</p>
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" aria-label="Students with all configured components saved" aria-valuenow="<?php echo $completion_percent; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $completion_percent; ?>%"><?php echo $completion_percent; ?>%</div>
                                </div>
                                <small class="d-block mt-2">Progress reflects saved entries; unsaved changes for the selected student are not included yet.</small>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($progress['student_total'])): ?>
                            <div class="alert alert-warning">No eligible exam-form students with assigned roll numbers were found for this institution, session, and course.</div>
                        <?php endif; ?>
                        <?php if ($student_lookup_error !== ''): ?>
                            <div class="alert alert-warning"><?php echo html_escape($student_lookup_error); ?></div>
                        <?php endif; ?>
                        <?php if (!$student && !empty($progress['student_total'])): ?>
                            <form method="get" action="<?php echo base_url('institution/internal-marks/entry'); ?>" class="mb-4">
                                <input type="hidden" name="session" value="<?php echo html_escape($context['session_label']); ?>">
                                <input type="hidden" name="course" value="<?php echo html_escape($context['course']); ?>">
                                <div class="row align-items-end">
                                    <div class="col-md-8">
                                        <label for="student-identifier">Student roll number or exam reference number</label>
                                        <input id="student-identifier" class="form-control" type="text" name="student_identifier" value="<?php echo html_escape($student_identifier); ?>" autocomplete="off" required>
                                        <small class="form-text text-muted">Enter the exact number assigned on this institution’s exam form.</small>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-primary" type="submit">Find Student</button>
                                    </div>
                                </div>
                            </form>
                            <?php if ($student_identifier === '' && $student_lookup_error === ''): ?>
                                <div class="alert alert-secondary">Find a student by roll number or exam reference number to enter marks. Save each student’s draft before moving to the next.</div>
                            <?php endif; ?>
                        <?php elseif ($student): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Selected student</h5>
                                <a class="btn btn-outline-primary btn-sm" href="<?php echo base_url('institution/internal-marks/entry?' . http_build_query(array('session' => $context['session_label'], 'course' => $context['course']))); ?>">Find another student</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($student): ?>
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-sm">
                                    <tbody>
                                        <tr>
                                            <th>Student Name</th>
                                            <td><?php echo html_escape($student['name']); ?></td>
                                            <th>Roll No.</th>
                                            <td><?php echo html_escape($student['admit_card_roll_no']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Exam Reference</th>
                                            <td><?php echo html_escape($student['ref_no']); ?></td>
                                            <th>Father's Name</th>
                                            <td><?php echo html_escape($student['father_name']); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($assessments)): ?>
                            <div class="alert alert-warning">No assessment components are configured for this course and session. Contact JNRC.</div>
                        <?php elseif ($student): ?>
                            <h5>Configured subject components</h5>
                            <p class="text-muted">Only components enabled by JNRC for this session and course are listed.</p>
                            <?php
                            $available_components = array();
                            foreach ($assessments as $assessment) {
                                $available_components[$assessment['component']] = TRUE;
                            }
                            $mark_sections = array(
                                array(
                                    'title' => 'Practical Marks',
                                    'description' => '',
                                    'components' => array('practical')
                                ),
                                array(
                                    'title' => 'Internship Marks',
                                    'description' => 'Enter both theory and term marks for each configured internship subject.',
                                    'components' => array('theory', 'internship')
                                )
                            );
                            ?>
                            <?php echo form_open('institution/internal-marks/save'); ?>
                                <input type="hidden" name="session" value="<?php echo html_escape($context['session_label']); ?>">
                                <input type="hidden" name="course" value="<?php echo html_escape($context['course']); ?>">
                                <input type="hidden" name="student_id" value="<?php echo (int) $student['id']; ?>">
                                <input type="hidden" name="student_identifier" value="<?php echo html_escape($student_identifier); ?>">
                                <?php foreach ($mark_sections as $section): ?>
                                    <?php
                                    $section_components = array_values(array_filter($section['components'], function ($component) use ($available_components) {
                                        return isset($available_components[$component]);
                                    }));
                                    if (empty($section_components)) { continue; }
                                    ?>
                                    <section class="mb-4">
                                        <h4><?php echo html_escape($section['title']); ?></h4>
                                        <?php if ($section['description'] !== ''): ?>
                                            <p class="text-muted"><?php echo html_escape($section['description']); ?></p>
                                        <?php endif; ?>
                                        <?php foreach ($section_components as $component): ?>
                                            <?php if ($component === 'theory' || $component === 'internship'): ?>
                                                <h5><?php echo $component === 'theory' ? 'Theory Marks' : 'Term Marks'; ?></h5>
                                            <?php endif; ?>
                                            <div class="table-responsive mb-4">
                                                <table class="table table-bordered table-sm">
                                                    <thead>
                                                        <tr>
                                                            <th>Subject</th>
                                                            <th>Attendance</th>
                                                            <th>Maximum</th>
                                                            <th>Pass mark</th>
                                                            <th>Marks obtained</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    <?php foreach ($assessments as $assessment): ?>
                                                        <?php if ($assessment['component'] !== $component) { continue; } ?>
                                                        <?php
                                                        $assessment_id = (int) $assessment['id'];
                                                        $entry = isset($entries[$assessment_id]) ? $entries[$assessment_id] : NULL;
                                                        ?>
                                                        <tr>
                                                            <td><?php echo html_escape($assessment['subject_code'] . ' — ' . $assessment['subject_name_snapshot']); ?></td>
                                                            <td>
                                                                <select class="form-control" name="attendance_status[<?php echo $assessment_id; ?>]" <?php echo !$institution_edit_allowed ? 'disabled' : ''; ?>>
                                                                    <?php if (!$entry): ?>
                                                                        <option value="clear" selected>Not entered</option>
                                                                    <?php endif; ?>
                                                                    <option value="present" <?php echo $entry && $entry['attendance_status'] === 'present' ? 'selected' : ''; ?>>Present</option>
                                                                    <option value="absent" <?php echo $entry && $entry['attendance_status'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                                                </select>
                                                            </td>
                                                            <td><?php echo number_format((float) $assessment['max_marks'], 2); ?></td>
                                                            <td><?php echo number_format((float) $assessment['pass_marks'], 2); ?></td>
                                                            <td>
                                                                <input class="form-control" type="number" min="0" max="<?php echo html_escape($assessment['max_marks']); ?>" step="0.01" name="marks[<?php echo $assessment_id; ?>]" value="<?php echo $entry && $entry['marks_obtained'] !== NULL ? html_escape($entry['marks_obtained']) : ''; ?>" <?php echo !$institution_edit_allowed ? 'disabled' : ''; ?>>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endforeach; ?>
                                    </section>
                                <?php endforeach; ?>
                                <?php if ($institution_edit_allowed): ?>
                                    <button class="btn btn-secondary" type="submit" name="action" value="draft">Save This Student’s Draft</button>
                                    <button class="btn btn-success" type="submit" name="action" value="submit" onclick="return confirm('Save this student’s entries and submit all marks for the institution? Every eligible student must have every configured component marked Present or Absent. If anything is incomplete, the entries will remain editable as a draft.');">Save Student &amp; Submit All Marks</button>
                                    <p class="form-text text-muted">Save this student’s entries as a draft, then find the next student. Final submission covers every eligible student and locks the whole institution’s marks; if any component is missing, your saved entries remain a draft.</p>
                                <?php endif; ?>
                            <?php echo form_close(); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
