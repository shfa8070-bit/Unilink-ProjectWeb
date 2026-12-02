CREATE DATABASE IF NOT EXISTS `unilink_db`
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `unilink_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `announcement_email_logs`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `community_messages`;
DROP TABLE IF EXISTS `university_verifications`;
DROP TABLE IF EXISTS `shares_table`;
DROP TABLE IF EXISTS `groups_table`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_name` varchar(150) NOT NULL,
  `university` varchar(150) NOT NULL DEFAULT '',
  `major` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `otp_code` varchar(10) DEFAULT NULL,
  `role` varchar(30) DEFAULT 'student',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `student_name`, `university`, `major`, `email`, `password_hash`, `verified`, `otp_code`, `role`, `created_at`) VALUES
(1, 'فاطمة محمد', 'جامعة الأمير سطام بن عبدالعزيز', 'هندسة برمجيات', 'fatimah.m@psau.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'student', '2026-12-01 09:00:00'),
(2, 'جنان', '', 'مشرف', 'leader@unilink.edu', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'leader', '2026-12-01 09:05:00'),
(5, 'نورة محمد', 'جامعة الأميرة نورة بنت عبدالرحمن', 'محاسبة', 'noura.m@pnu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'student', '2026-12-01 09:10:00'),
(7, 'حنين سعد', 'جامعة الملك سعود', 'طب وجراحة', 'haneen.s@ksu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'student', '2026-12-01 09:15:00'),
(10, 'د. خالد المنصور', 'جامعة الأمير سطام بن عبدالعزيز', 'هندسة الحاسب والبرمجيات', 'khaled.almansour@psau.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'doctor', '2026-12-01 09:20:00'),
(11, 'د. سارة العتيبي', 'جامعة الملك سعود', 'العلوم الطبية والحيوية', 'sarah.alotaibi@ksu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'doctor', '2026-12-01 09:25:00'),
(12, 'د. فهد الدوسري', 'جامعة الأميرة نورة بنت عبدالرحمن', 'المحاسبة والعلوم المالية', 'fahad.aldosari@pnu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'doctor', '2026-12-01 09:30:00');

CREATE TABLE `groups_table` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `university` varchar(150) NOT NULL,
  `college` varchar(150) DEFAULT '',
  `level` varchar(50) DEFAULT '',
  `group_name` varchar(150) NOT NULL,
  `course_code` varchar(80) NOT NULL,
  `section_number` varchar(50) NOT NULL DEFAULT '1',
  `leader_name` varchar(150) NOT NULL,
  `meeting_time` varchar(150) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `invite_link` varchar(500) NOT NULL DEFAULT '',
  `owner_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_uni_course_section` (`university`, `course_code`, `section_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `groups_table` (`id`, `university`, `college`, `level`, `group_name`, `course_code`, `section_number`, `leader_name`, `meeting_time`, `created_at`, `invite_link`, `owner_id`) VALUES
(1, 'جامعة الأمير سطام بن عبدالعزيز', 'كلية الهندسة وعلوم الحاسب', '5', 'هندسة برمجيات', '201', '101', 'د. خالد المنصور', 'الاثنين 8:00 مساءً', '2026-12-01 10:00:00', 'https://chat.whatsapp.com/UniLinkPSAU1', 10),
(4, 'جامعة الملك سعود', 'كلية الطب', '4', 'تشريح الإنسان', '202', '201', 'د. سارة العتيبي', 'الأحد 6:00 مساءً', '2026-12-01 10:15:00', 'https://chat.whatsapp.com/UniLinkKSU1', 11),
(7, 'جامعة الأميرة نورة بنت عبدالرحمن', 'كلية الإدارة والأعمال', '4', 'المحاسبة المالية', '203', '301', 'د. فهد الدوسري', 'الأحد 8:00 مساءً', '2026-12-01 10:30:00', 'https://chat.whatsapp.com/UniLinkPNU1', 12);

CREATE TABLE `shares_table` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `university` varchar(150) NOT NULL,
  `course_code` varchar(80) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(80) DEFAULT 'ملخص',
  `content_type` varchar(80) DEFAULT 'ملخص',
  `text_body` longtext DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT '',
  `file_path` varchar(255) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `shares_table` (`id`, `university`, `course_code`, `title`, `category`, `content_type`, `text_body`, `summary`, `file_name`, `file_path`, `created_at`) VALUES
(1, 'جامعة الأمير سطام بن عبدالعزيز', '201', 'ملخص نماذج هندسة البرمجيات', 'ملخصات', 'ملخص', 'مراجعة شاملة لنماذج تطوير البرمجيات والمتطلبات.', 'مراجعة نماذج هندسة البرمجيات', 'psau-se-1.pdf', 'resources/psau-se-1.pdf', '2026-12-01 11:00:00'),
(2, 'جامعة الأمير سطام بن عبدالعزيز', '201', 'نموذج اختبار هندسة البرمجيات', 'نماذج اختبارات', 'ملخص', 'أسئلة تدريبية متنوعة لاختبار هندسة البرمجيات.', 'نموذج اختبار لهندسة البرمجيات', 'psau-se-2.pdf', 'resources/psau-se-2.pdf', '2026-12-01 11:05:00'),
(3, 'جامعة الملك سعود', '202', 'ملخص تشريح الإنسان', 'ملخصات', 'ملخص', 'ملخص مراجعة لمقرر تشريح الإنسان.', 'ملخص مراجعة لمقرر تشريح الإنسان', 'ksu-med-1.pdf', 'resources/ksu-med-1.pdf', '2026-12-01 11:10:00'),
(4, 'جامعة الملك سعود', '202', 'نموذج اختبار تشريح الإنسان', 'نماذج اختبارات', 'ملخص', 'أسئلة تدريبية لمقرر تشريح الإنسان.', 'نموذج اختبار لتشريح الإنسان', 'ksu-med-2.pdf', 'resources/ksu-med-2.pdf', '2026-12-01 11:15:00'),
(5, 'جامعة الأميرة نورة بنت عبدالرحمن', '203', 'ملخص المحاسبة المالية', 'ملخصات', 'ملخص', 'ملخص قيود اليومية والقوائم المالية.', 'ملخص للقيود المحاسبية', 'pnu-acc-1.pdf', 'resources/pnu-acc-1.pdf', '2026-12-01 11:20:00'),
(6, 'جامعة الأميرة نورة بنت عبدالرحمن', '203', 'نموذج اختبار المحاسبة المالية', 'نماذج اختبارات', 'ملخص', 'نموذج اختبار قيود اليومية والقوائم المالية.', 'نموذج اختبار للقيود المحاسبية', 'pnu-acc-2.pdf', 'resources/pnu-acc-2.pdf', '2026-12-01 11:25:00');

CREATE TABLE `community_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `sender_name` varchar(150) NOT NULL,
  `sender_role` varchar(30) NOT NULL DEFAULT 'student',
  `university` varchar(150) NOT NULL DEFAULT '',
  `message_text` text NOT NULL,
  `attachment_name` varchar(255) DEFAULT '',
  `attachment_path` varchar(255) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_community_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `community_messages` (`id`, `sender_id`, `sender_name`, `sender_role`, `university`, `message_text`, `attachment_name`, `attachment_path`, `created_at`) VALUES
(1, 10, 'د. خالد المنصور', 'doctor', 'جامعة الأمير سطام بن عبدالعزيز', 'أهلاً بكم في نقاش المجتمع، يمكنكم طرح استفساراتكم حول المقررات ومشاركة الملفات المفيدة.', '', '', '2026-12-01 12:00:00'),
(2, 1, 'فاطمة محمد', 'student', 'جامعة الأمير سطام بن عبدالعزيز', 'شكراً دكتور، هل يوجد نموذج اختبار إضافي لمقرر هندسة البرمجيات؟', '', '', '2026-12-01 12:05:00');

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(220) NOT NULL,
  `body` text NOT NULL,
  `university` varchar(150) NOT NULL DEFAULT 'كل الجامعات',
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `announcements` (`id`, `title`, `body`, `university`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'إعلان هام: فتح التسجيل للمجموعات الدراسية وتحديث المصادر حسب التصنيفات', 'يرجى الالتزام بعدم تكرار رقم الشعبة والمادة عند إضافة مجموعة جديدة، والاطلاع على المصادر المصنفة.', 'كل الجامعات', 1, 2, '2026-12-01 08:00:00');

CREATE TABLE `announcement_email_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `announcement_id` int(11) NOT NULL,
  `recipient_email` varchar(180) NOT NULL,
  `university` varchar(150) NOT NULL DEFAULT '',
  `delivery_status` varchar(50) NOT NULL DEFAULT 'sent',
  `sent_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ann_email` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `announcement_email_logs` (`id`, `announcement_id`, `recipient_email`, `university`, `delivery_status`, `sent_at`) VALUES
(1, 1, 'fatimah.m@psau.edu.sa', 'جامعة الأمير سطام بن عبدالعزيز', 'sent_or_queued', '2026-12-01 08:01:00'),
(2, 1, 'khaled.almansour@psau.edu.sa', 'جامعة الأمير سطام بن عبدالعزيز', 'sent_or_queued', '2026-12-01 08:01:00'),
(3, 1, 'm.alsubaie@psau.edu.sa', 'جامعة الأمير سطام بن عبدالعزيز', 'sent_or_queued', '2026-12-01 08:01:00'),
(4, 1, 'a.alqahtani@psau.edu.sa', 'جامعة الأمير سطام بن عبدالعزيز', 'sent_or_queued', '2026-12-01 08:01:00'),
(5, 1, 'haneen.s@ksu.edu.sa', 'جامعة الملك سعود', 'sent_or_queued', '2026-12-01 08:01:00'),
(6, 1, 'sarah.alotaibi@ksu.edu.sa', 'جامعة الملك سعود', 'sent_or_queued', '2026-12-01 08:01:00'),
(7, 1, 'a.alharbi@ksu.edu.sa', 'جامعة الملك سعود', 'sent_or_queued', '2026-12-01 08:01:00'),
(8, 1, 't.alshammari@ksu.edu.sa', 'جامعة الملك سعود', 'sent_or_queued', '2026-12-01 08:01:00'),
(9, 1, 'noura.m@pnu.edu.sa', 'جامعة الأميرة نورة بنت عبدالرحمن', 'sent_or_queued', '2026-12-01 08:01:00'),
(10, 1, 'fahad.aldosari@pnu.edu.sa', 'جامعة الأميرة نورة بنت عبدالرحمن', 'sent_or_queued', '2026-12-01 08:01:00'),
(11, 1, 'r.alghamdi@pnu.edu.sa', 'جامعة الأميرة نورة بنت عبدالرحمن', 'sent_or_queued', '2026-12-01 08:01:00'),
(12, 1, 'n.alzahrani@pnu.edu.sa', 'جامعة الأميرة نورة بنت عبدالرحمن', 'sent_or_queued', '2026-12-01 08:01:00');


CREATE TABLE `user_joined_groups` (
  `user_id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `joined_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`, `group_id`),
  CONSTRAINT `fk_joined_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_joined_group` FOREIGN KEY (`group_id`) REFERENCES `groups_table` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `university_verifications` (
  `user_id` int(11) NOT NULL,
  `university` varchar(150) NOT NULL,
  `university_email` varchar(150) NOT NULL,
  `verified_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`university`),
  CONSTRAINT `university_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;
