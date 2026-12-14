<?php
$subject_rows = array('practical' => array(), 'internship' => array());
$is_admin_mark_edit = !empty($admin_mark_edit);
$is_historical_mark_edit = !empty($is_historical_form);

for ($slot = 1; $slot <= 8; $slot++) {
    $subject_field = 'sub_' . $slot;
    $subject_name = isset($ed[$subject_field]) ? trim((string) $ed[$subject_field]) : '';
    if ($subject_name === '') {
        continue;
    }

    $subject_id = isset($ed[$subject_field . '_subject_id'])
        ? (int) $ed[$subject_field . '_subject_id']
        : 0;
    if (
        (!isset($subject_assessments[$subject_id]) || $subject_id < 1)
        && isset($configured_subject_ids_by_slot[$slot])
    ) {
        $subject_id = (int) $configured_subject_ids_by_slot[$slot];
    }

    $components = isset($subject_assessments[$subject_id])
        ? $subject_assessments[$subject_id]
        : array();
    $is_internship_subject = isset($components['theory']) || isset($components['internship']);
    $subject_rows[$is_internship_subject ? 'internship' : 'practical'][] = array(
        'slot' => $slot,
        'field' => $subject_field,
        'name' => $subject_name,
        'id' => $subject_id,
        'components' => $components
    );
}

$mark_columns = array(
    'practical' => array('field_suffix' => 'practical_marks'),
    'theory' => array('field_suffix' => 'theory_marks'),
    'internship' => array('field_suffix' => 'term_marks')
);
?>
<div class="material-datatables table-responsive">
    <?php if (!empty($subject_rows['practical'])): ?>
        <h4>Practical Marks</h4>
        <table class="table table-striped table-bordered" style="width: 100%">
            <thead>
                <tr><th>No.</th><th>Subject</th><th>Select</th><th>Practical marks</th></tr>
            </thead>
            <tbody>
                <?php foreach ($subject_rows['practical'] as $subject_row): ?>
                    <?php
                    $component = 'practical';
                    $config = isset($subject_row['components'][$component])
                        && (int) $subject_row['components'][$component]['is_enabled'] === 1
                        ? $subject_row['components'][$component]
                        : NULL;
                    $mark_field = $subject_row['field'] . '_' . $mark_columns[$component]['field_suffix'];
                    $mark_editable = $is_admin_mark_edit || $config || $is_historical_mark_edit;
                    ?>
                    <tr>
                        <td><?php echo chr(64 + $subject_row['slot']); ?>.</td>
                        <td>
                            <input type="text" value="<?php echo html_escape($subject_row['name']); ?>" class="form-control" readonly>
                            <input type="hidden" name="<?php echo $subject_row['field']; ?>" value="<?php echo html_escape($subject_row['name']); ?>">
                            <input type="hidden" name="<?php echo $subject_row['field']; ?>_subject_id" value="<?php echo $subject_row['id'] > 0 ? $subject_row['id'] : ''; ?>">
                        </td>
                        <td class="text-center"><input type="checkbox" checked disabled aria-label="Subject already selected"></td>
                        <td>
                            <?php if ($mark_editable): ?>
                                <input type="number" min="0" step="0.01" name="<?php echo $mark_field; ?>" value="<?php echo isset($ed[$mark_field]) ? html_escape($ed[$mark_field]) : ''; ?>" class="form-control" <?php echo $config ? 'max="' . html_escape($config['max_marks']) . '"' : ''; ?> <?php echo $config && !$is_admin_mark_edit ? 'required' : ''; ?>>
                                <?php if ($config): ?>
                                    <small class="text-muted">Practical maximum: <?php echo html_escape($config['max_marks']); ?> · Pass: <?php echo html_escape($config['pass_marks']); ?></small>
                                <?php elseif ($is_admin_mark_edit): ?>
                                    <small class="text-muted">No configured maximum; admin entry limit: 99999.99.</small>
                                <?php else: ?>
                                    <small class="text-muted">No practical-marks maximum is configured for this previous session.</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Marks are not configured for this subject.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if (!empty($subject_rows['internship'])): ?>
        <h4>Internship Marks</h4>
        <p class="text-muted">Enter the internship theory and term marks for each selected subject.</p>
        <table class="table table-striped table-bordered" style="width: 100%">
            <thead>
                <tr><th>No.</th><th>Subject</th><th>Select</th><th>Theory marks</th><th>Term marks</th></tr>
            </thead>
            <tbody>
                <?php foreach ($subject_rows['internship'] as $subject_row): ?>
                    <tr>
                        <td><?php echo chr(64 + $subject_row['slot']); ?>.</td>
                        <td>
                            <input type="text" value="<?php echo html_escape($subject_row['name']); ?>" class="form-control" readonly>
                            <input type="hidden" name="<?php echo $subject_row['field']; ?>" value="<?php echo html_escape($subject_row['name']); ?>">
                            <input type="hidden" name="<?php echo $subject_row['field']; ?>_subject_id" value="<?php echo $subject_row['id'] > 0 ? $subject_row['id'] : ''; ?>">
                        </td>
                        <td class="text-center"><input type="checkbox" checked disabled aria-label="Subject already selected"></td>
                        <?php foreach (array('theory', 'internship') as $component): ?>
                            <?php
                            $config = isset($subject_row['components'][$component])
                                && (int) $subject_row['components'][$component]['is_enabled'] === 1
                                ? $subject_row['components'][$component]
                                : NULL;
                            $mark_field = $subject_row['field'] . '_' . $mark_columns[$component]['field_suffix'];
                            $mark_editable = $is_admin_mark_edit || $config || $is_historical_mark_edit;
                            ?>
                            <td>
                                <?php if ($mark_editable): ?>
                                    <input type="number" min="0" step="0.01" name="<?php echo $mark_field; ?>" value="<?php echo isset($ed[$mark_field]) ? html_escape($ed[$mark_field]) : ''; ?>" class="form-control" <?php echo $config ? 'max="' . html_escape($config['max_marks']) . '"' : ''; ?> <?php echo $config && !$is_admin_mark_edit ? 'required' : ''; ?>>
                                    <?php if ($config): ?>
                                        <small class="text-muted"><?php echo $component === 'theory' ? 'Internship theory' : 'Internship term'; ?> maximum: <?php echo html_escape($config['max_marks']); ?> · Pass: <?php echo html_escape($config['pass_marks']); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">No configured maximum; admin entry limit: 99999.99.</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Marks are not configured for this subject.</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
