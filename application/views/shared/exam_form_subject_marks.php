<?php
$subject_rows = array('practical' => array(), 'internship' => array());
$is_admin_mark_edit = !empty($admin_mark_edit);
$is_historical_mark_edit = !empty($is_historical_form);
// Institutes enter theory/term marks only for 3rd Year GNM. Admin editing is unchanged.
$practical_only = !$is_admin_mark_edit
    && (!isset($ed['course']) || trim($ed['course']) !== '3rd Year GNM');
$catalog = isset($configured_subjects) && is_array($configured_subjects)
    ? $configured_subjects
    : array();
$catalog_by_id = array();
$existing_rows = array();
$matched_existing_slots = array();
$reserved_slots = array();
$normalize_subject_name = function ($name) {
    $name = preg_replace('/\s*\([^)]*\)/', '', trim((string) $name));
    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9]+/', ' ', $name);
    return trim(preg_replace('/\s+/', ' ', $name));
};

foreach ($catalog as $subject) {
    $catalog_by_id[(int) $subject['id']] = $subject;
}

for ($slot = 1; $slot <= 8; $slot++) {
    $subject_field = 'sub_' . $slot;
    $subject_name = isset($ed[$subject_field]) ? trim((string) $ed[$subject_field]) : '';
    $stored_subject_id = isset($ed[$subject_field . '_subject_id'])
        ? (int) $ed[$subject_field . '_subject_id']
        : 0;
    $subject_id = isset($configured_subject_ids_by_slot[$slot])
        ? (int) $configured_subject_ids_by_slot[$slot]
        : $stored_subject_id;

    if ($subject_name !== '') {
        $name_matches = array();
        $normalized_name = $normalize_subject_name($subject_name);
        foreach ($catalog as $subject) {
            if (
                $normalized_name !== ''
                && $normalized_name === $normalize_subject_name($subject['subject_name'])
            ) {
                $name_matches[] = (int) $subject['id'];
            }
        }
        if (count($name_matches) === 1) {
            $subject_id = $name_matches[0];
        }
    } elseif (isset($catalog_by_id[$subject_id])) {
        $subject_name = $catalog_by_id[$subject_id]['subject_name'];
    }

    if ($subject_name === '') {
        continue;
    }

    $components = isset($catalog_by_id[$subject_id])
        ? $catalog_by_id[$subject_id]['components']
        : (isset($subject_assessments[$subject_id]) ? $subject_assessments[$subject_id] : array());
    $marks = array();
    foreach (array('practical_marks', 'theory_marks', 'term_marks') as $suffix) {
        $field = $subject_field . '_' . $suffix;
        $marks[$suffix] = isset($ed[$field]) ? $ed[$field] : '';
    }
    $has_saved_internship_marks = trim((string) $marks['theory_marks']) !== ''
        || trim((string) $marks['term_marks']) !== '';
    $is_internship_subject = isset($components['theory']) || isset($components['internship'])
        || $has_saved_internship_marks;

    $existing_rows[$slot] = array(
        'slot' => $slot,
        'field' => $subject_field,
        'name' => $subject_name,
        'id' => $subject_id,
        'components' => $components,
        'marks' => $marks,
        'selected' => TRUE,
        'is_internship_subject' => $is_internship_subject
    );
    $reserved_slots[$slot] = TRUE;
}

foreach ($catalog as $subject) {
    $subject_id = (int) $subject['id'];
    $matched_slot = NULL;

    foreach ($existing_rows as $slot => $existing_row) {
        if (
            !isset($matched_existing_slots[$slot])
            && $existing_row['id'] === $subject_id
        ) {
            $matched_slot = $slot;
            break;
        }
    }
    if ($matched_slot === NULL) {
        $normalized_name = $normalize_subject_name($subject['subject_name']);
        foreach ($existing_rows as $slot => $existing_row) {
            if (
                !isset($matched_existing_slots[$slot])
                && $normalized_name !== ''
                && $normalized_name === $normalize_subject_name($existing_row['name'])
            ) {
                $matched_slot = $slot;
                break;
            }
        }
    }

    if ($matched_slot !== NULL) {
        $row = $existing_rows[$matched_slot];
        $matched_existing_slots[$matched_slot] = TRUE;
        $row['name'] = $subject['subject_name'];
        $row['id'] = $subject_id;
        $row['components'] = $subject['components'];
        $row['is_internship_subject'] = isset($subject['components']['theory'])
            || isset($subject['components']['internship']);
    } else {
        $available_slot = 0;
        for ($slot = 1; $slot <= 8; $slot++) {
            if (!isset($reserved_slots[$slot])) {
                $available_slot = $slot;
                $reserved_slots[$slot] = TRUE;
                break;
            }
        }
        $row = array(
            'slot' => $available_slot,
            'field' => $available_slot > 0 ? 'sub_' . $available_slot : '',
            'name' => $subject['subject_name'],
            'id' => $subject_id,
            'components' => $subject['components'],
            'marks' => array(
                'practical_marks' => '',
                'theory_marks' => '',
                'term_marks' => ''
            ),
            'selected' => FALSE,
            'is_internship_subject' => isset($subject['components']['theory'])
                || isset($subject['components']['internship'])
        );
    }

    $has_enabled_component = FALSE;
    foreach ($row['components'] as $component) {
        if ((int) $component['is_enabled'] === 1) {
            $has_enabled_component = TRUE;
            break;
        }
    }
    $row['selectable'] = $row['slot'] > 0
        && ($row['selected'] || $is_admin_mark_edit || $is_historical_mark_edit || $has_enabled_component);
    $subject_rows[$row['is_internship_subject'] ? 'internship' : 'practical'][] = $row;
}

foreach ($existing_rows as $slot => $row) {
    if (isset($matched_existing_slots[$slot])) {
        continue;
    }
    $has_enabled_component = FALSE;
    foreach ($row['components'] as $component) {
        if ((int) $component['is_enabled'] === 1) {
            $has_enabled_component = TRUE;
            break;
        }
    }
    $row['selectable'] = $row['selected']
        || $is_admin_mark_edit
        || $is_historical_mark_edit
        || $has_enabled_component;
    $subject_rows[$row['is_internship_subject'] ? 'internship' : 'practical'][] = $row;
}

// Other years: one practical table, no theory/term boxes
if ($practical_only) {
    $subject_rows = array(
        'practical' => array_merge($subject_rows['practical'], $subject_rows['internship']),
        'internship' => array()
    );
}

foreach ($subject_rows as &$rows) {
    usort($rows, function ($left, $right) {
        if ($left['slot'] === 0) {
            return 1;
        }
        if ($right['slot'] === 0) {
            return -1;
        }
        return $left['slot'] - $right['slot'];
    });
}
unset($rows);

$mark_columns = array(
    'practical' => array('field_suffix' => 'practical_marks'),
    'theory' => array('field_suffix' => 'theory_marks'),
    'internship' => array('field_suffix' => 'term_marks')
);
$has_unassigned_subjects = FALSE;
foreach ($subject_rows as $rows) {
    foreach ($rows as $subject_row) {
        if ($subject_row['slot'] === 0) {
            $has_unassigned_subjects = TRUE;
        }
    }
}
?>
<input type="hidden" name="subject_selection_present" value="1">
<div class="material-datatables table-responsive">
    <p class="text-muted">All subjects for this course are listed. Existing selections are checked; select additional subjects to include them.</p>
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
                    $mark_field = $subject_row['field'] !== ''
                        ? $subject_row['field'] . '_' . $mark_columns[$component]['field_suffix']
                        : '';
                    $mark_editable = $is_admin_mark_edit || $config || $is_historical_mark_edit;
                    ?>
                    <tr class="<?php echo $subject_row['selected'] ? 'table-primary' : ''; ?>">
                        <td><?php echo $subject_row['slot'] > 0 ? chr(64 + $subject_row['slot']) . '.' : '-'; ?></td>
                        <td>
                            <div title="<?php echo html_escape($subject_row['name']); ?>" style="white-space:normal;word-break:break-word;line-height:1.35;padding:6px 0;"><?php echo html_escape($subject_row['name']); ?></div>
                            <?php if ($subject_row['slot'] > 0): ?>
                                <input type="hidden" name="<?php echo $subject_row['field']; ?>" value="<?php echo html_escape($subject_row['name']); ?>">
                                <input type="hidden" name="<?php echo $subject_row['field']; ?>_subject_id" value="<?php echo $subject_row['id'] > 0 ? $subject_row['id'] : ''; ?>">
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($subject_row['slot'] > 0): ?>
                                <input type="checkbox" name="selected_subjects[]" value="<?php echo $subject_row['slot']; ?>" class="exam-subject-select" <?php echo $subject_row['selected'] ? 'checked' : ''; ?> <?php echo !$subject_row['selectable'] ? 'disabled' : ''; ?> aria-label="Select <?php echo html_escape($subject_row['name']); ?>">
                            <?php else: ?>
                                <span class="text-muted">No free slot</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($mark_editable && $mark_field !== ''): ?>
                                <input type="number" min="0" step="0.01" name="<?php echo $mark_field; ?>" value="<?php echo html_escape($subject_row['marks']['practical_marks']); ?>" class="form-control exam-subject-mark-field" data-required="<?php echo $config && !$is_admin_mark_edit ? '1' : '0'; ?>" <?php echo $config ? 'max="' . html_escape($config['max_marks']) . '"' : ''; ?> <?php echo $config && !$is_admin_mark_edit && $subject_row['selected'] ? 'required' : ''; ?> <?php echo !$subject_row['selected'] ? 'disabled' : ''; ?>>
                                <?php if ($config): ?>
                                    <small class="text-muted">Practical maximum: <?php echo html_escape($config['max_marks']); ?> · Pass: <?php echo html_escape($config['pass_marks']); ?></small>
                                <?php elseif ($is_admin_mark_edit): ?>
                                    <small class="text-muted">No configured maximum; admin entry limit: 99999.99.</small>
                                <?php else: ?>
                                    <small class="text-muted">Marks are not configured for this subject.</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted"><?php echo $practical_only ? 'No practical marks for this subject.' : 'Marks are not configured for this subject.'; ?></span>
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
                    <tr class="<?php echo $subject_row['selected'] ? 'table-primary' : ''; ?>">
                        <td><?php echo $subject_row['slot'] > 0 ? chr(64 + $subject_row['slot']) . '.' : '-'; ?></td>
                        <td>
                            <div title="<?php echo html_escape($subject_row['name']); ?>" style="white-space:normal;word-break:break-word;line-height:1.35;padding:6px 0;"><?php echo html_escape($subject_row['name']); ?></div>
                            <?php if ($subject_row['slot'] > 0): ?>
                                <input type="hidden" name="<?php echo $subject_row['field']; ?>" value="<?php echo html_escape($subject_row['name']); ?>">
                                <input type="hidden" name="<?php echo $subject_row['field']; ?>_subject_id" value="<?php echo $subject_row['id'] > 0 ? $subject_row['id'] : ''; ?>">
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($subject_row['slot'] > 0): ?>
                                <input type="checkbox" name="selected_subjects[]" value="<?php echo $subject_row['slot']; ?>" class="exam-subject-select" <?php echo $subject_row['selected'] ? 'checked' : ''; ?> <?php echo !$subject_row['selectable'] ? 'disabled' : ''; ?> aria-label="Select <?php echo html_escape($subject_row['name']); ?>">
                            <?php else: ?>
                                <span class="text-muted">No free slot</span>
                            <?php endif; ?>
                        </td>
                        <?php foreach (array('theory', 'internship') as $component): ?>
                            <?php
                            $config = isset($subject_row['components'][$component])
                                && (int) $subject_row['components'][$component]['is_enabled'] === 1
                                ? $subject_row['components'][$component]
                                : NULL;
                            $suffix = $mark_columns[$component]['field_suffix'];
                            $mark_field = $subject_row['field'] !== ''
                                ? $subject_row['field'] . '_' . $suffix
                                : '';
                            $mark_editable = $is_admin_mark_edit || $config || $is_historical_mark_edit;
                            ?>
                            <td>
                                <?php if ($mark_editable && $mark_field !== ''): ?>
                                    <input type="number" min="0" step="0.01" name="<?php echo $mark_field; ?>" value="<?php echo html_escape($subject_row['marks'][$suffix]); ?>" class="form-control exam-subject-mark-field" data-required="<?php echo $config && !$is_admin_mark_edit ? '1' : '0'; ?>" <?php echo $config ? 'max="' . html_escape($config['max_marks']) . '"' : ''; ?> <?php echo $config && !$is_admin_mark_edit && $subject_row['selected'] ? 'required' : ''; ?> <?php echo !$subject_row['selected'] ? 'disabled' : ''; ?>>
                                    <?php if ($config): ?>
                                        <small class="text-muted"><?php echo $component === 'theory' ? 'Internship theory' : 'Internship term'; ?> maximum: <?php echo html_escape($config['max_marks']); ?> · Pass: <?php echo html_escape($config['pass_marks']); ?></small>
                                    <?php elseif ($is_admin_mark_edit): ?>
                                        <small class="text-muted">No configured maximum; admin entry limit: 99999.99.</small>
                                    <?php else: ?>
                                        <small class="text-muted">Marks are not configured for this subject.</small>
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

    <?php if (empty($subject_rows['practical']) && empty($subject_rows['internship'])): ?>
        <p class="text-warning">No subjects are available for this course. Contact the administrator to verify the course subject catalog.</p>
    <?php endif; ?>
    <?php if ($has_unassigned_subjects): ?>
        <p class="text-warning">Some catalog subjects cannot be selected because this form supports a maximum of eight subjects.</p>
    <?php endif; ?>
</div>
<script>
(function() {
    document.addEventListener('change', function(event) {
        var checkbox = event.target;
        if (!checkbox.classList || !checkbox.classList.contains('exam-subject-select')) {
            return;
        }
        var row = checkbox.closest('tr');
        if (!row) {
            return;
        }
        row.classList.toggle('table-primary', checkbox.checked);
        var markFields = row.querySelectorAll('.exam-subject-mark-field');
        for (var index = 0; index < markFields.length; index++) {
            markFields[index].disabled = !checkbox.checked;
            markFields[index].required = checkbox.checked && markFields[index].getAttribute('data-required') === '1';
        }
    });
})();
</script>