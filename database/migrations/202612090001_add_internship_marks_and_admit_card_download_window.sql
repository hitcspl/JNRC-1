ALTER TABLE `internal_marks_assessments`
  MODIFY `component` enum('theory','practical','internship') NOT NULL;

ALTER TABLE `subjects_details_tb`
  MODIFY `exam_date` date DEFAULT NULL,
  MODIFY `time` time DEFAULT NULL;

INSERT INTO `subjects_details_tb` (`course`, `year`, `subject_code`, `subject_name`, `exam_date`, `time`)
SELECT '3rd Year GNM', 3, 'INT-01', 'Nursing Education and Introduction to Research and Statistics', NULL, NULL
WHERE NOT EXISTS (
  SELECT 1 FROM `subjects_details_tb` WHERE `course` = '3rd Year GNM' AND `subject_code` = 'INT-01'
);

INSERT INTO `subjects_details_tb` (`course`, `year`, `subject_code`, `subject_name`, `exam_date`, `time`)
SELECT '3rd Year GNM', 3, 'INT-02', 'Professional Trends and Adjustment, Nursing Administration and Ward Management', NULL, NULL
WHERE NOT EXISTS (
  SELECT 1 FROM `subjects_details_tb` WHERE `course` = '3rd Year GNM' AND `subject_code` = 'INT-02'
);

ALTER TABLE `exam_form_tb`
  ADD COLUMN `sub_1_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_2_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_3_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_4_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_5_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_6_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_7_term_marks` decimal(7,2) DEFAULT NULL,
  ADD COLUMN `sub_8_term_marks` decimal(7,2) DEFAULT NULL;

CREATE TABLE `admit_card_download_window` (
  `id` tinyint(3) unsigned NOT NULL,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

INSERT INTO `admit_card_download_window` (`id`, `starts_at`, `ends_at`, `is_enabled`, `updated_by`, `updated_at`)
VALUES (1, NULL, NULL, 0, NULL, NOW());
