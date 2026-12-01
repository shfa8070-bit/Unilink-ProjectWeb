CREATE DATABASE IF NOT EXISTS `unilink_db`
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `unilink_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `university_verifications`;
DROP TABLE IF EXISTS `shares_table`;
DROP TABLE IF EXISTS `groups_table`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE TABLE `groups_table` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `university` varchar(150) NOT NULL,
  `college` varchar(150) DEFAULT '',
  `level` varchar(50) DEFAULT '',
  `group_name` varchar(150) NOT NULL,
  `course_code` varchar(80) NOT NULL,
  `leader_name` varchar(150) NOT NULL,
  `meeting_time` varchar(150) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `invite_link` varchar(500) NOT NULL DEFAULT '',
  `owner_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `groups_table` (`id`, `university`, `college`, `level`, `group_name`, `course_code`, `leader_name`, `meeting_time`, `created_at`, `invite_link`, `owner_id`) VALUES
(1, 'جامعة الأمير سطام بن عبدالعزيز', 'كلية الهندسة وعلوم الحاسب', '5', 'هندسة برمجيات', 'SE201', 'سارة العلي', 'الاثنين 8:00 مساءً', '2026-12-01 10:00:00', 'https://chat.whatsapp.com/UniLinkPSAU1', 1),
(2, 'جامعة الأمير سطام بن عبدالعزيز', 'كلية الهندسة وعلوم الحاسب', '6', 'برمجة ويب', 'CS382', 'لمى الحربي', 'الأربعاء 7:00 مساءً', '2026-12-01 10:05:00', 'https://chat.whatsapp.com/UniLinkPSAU2', 1),
(3, 'جامعة الأمير سطام بن عبدالعزيز', 'كلية العلوم والدراسات الإنسانية', '2', 'فيزياء عامة', 'PHYS101', 'دانة السالم', 'الخميس 5:00 مساءً', '2026-12-01 10:10:00', 'https://chat.whatsapp.com/UniLinkPSAU3', 2),

(4, 'جامعة الملك سعود', 'كلية الطب', '4', 'تشريح الإنسان', 'MED201', 'رهف القحطاني', 'الأحد 6:00 مساءً', '2026-12-01 10:15:00', 'https://chat.whatsapp.com/UniLinkKSU1', 7),
(5, 'جامعة الملك سعود', 'كلية الطب', '5', 'فسيولوجيا طبية', 'MED204', 'ريم الدوسري', 'الثلاثاء 6:30 مساءً', '2026-12-01 10:20:00', 'https://chat.whatsapp.com/UniLinkKSU2', 7),
(6, 'جامعة الملك سعود', 'كلية إدارة الأعمال', '2', 'مبادئ الاقتصاد', 'ECON101', 'جود الزهراني', 'الخميس 4:00 مساءً', '2026-12-01 10:25:00', 'https://chat.whatsapp.com/UniLinkKSU3', 2),

(7, 'جامعة الأميرة نورة بنت عبدالرحمن', 'كلية الإدارة والأعمال', '4', 'المحاسبة المالية', 'ACC201', 'أثير الشمري', 'الأحد 8:00 مساءً', '2026-12-01 10:30:00', 'https://chat.whatsapp.com/UniLinkPNU1', 5),
(8, 'جامعة الأميرة نورة بنت عبدالرحمن', 'كلية الإدارة والأعمال', '6', 'محاسبة التكاليف', 'ACC302', 'غيداء العتيبي', 'الثلاثاء 8:00 مساءً', '2026-12-01 10:35:00', 'https://chat.whatsapp.com/UniLinkPNU2', 5),
(9, 'جامعة الأميرة نورة بنت عبدالرحمن', 'كلية التربية', '2', 'مدخل إلى علم النفس', 'PSY101', 'لينا المطيري', 'الأربعاء 5:00 مساءً', '2026-12-01 10:40:00', 'https://chat.whatsapp.com/UniLinkPNU3', 2);

CREATE TABLE `shares_table` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `university` varchar(150) NOT NULL,
  `course_code` varchar(80) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content_type` varchar(80) DEFAULT 'ملخص',
  `text_body` longtext DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT '',
  `file_path` varchar(255) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `shares_table` (`id`, `university`, `course_code`, `title`, `content_type`, `text_body`, `summary`, `file_name`, `file_path`, `created_at`) VALUES
(1, 'جامعة الأمير سطام بن عبدالعزيز', 'SE201', 'ملخص نماذج هندسة البرمجيات', 'ملخص', 'مراجعة شاملة لنماذج تطوير البرمجيات والمتطلبات.', 'مراجعة نماذج هندسة البرمجيات', 'psau-se-1.pdf', 'resources/psau-se-1.pdf', '2026-12-01 11:00:00'),
(2, 'جامعة الأمير سطام بن عبدالعزيز', 'CS382', 'أساسيات بناء صفحات الويب', 'ملخص', 'ملخص تطبيقات الويب وتنظيم الواجهات.', 'أساسيات بناء صفحات الويب', 'psau-se-2.pdf', 'resources/psau-se-2.pdf', '2026-12-01 11:05:00'),

(3, 'جامعة الملك سعود', 'MED201', 'مراجعة تشريح الأجهزة الحيوية', 'ملخص', 'ملخص مراجعة لتشريح الإنسان.', 'مراجعة تشريح الأجهزة الحيوية', 'ksu-med-1.pdf', 'resources/ksu-med-1.pdf', '2026-12-01 11:10:00'),
(4, 'جامعة الملك سعود', 'MED204', 'ملخص الوظائف الفسيولوجية', 'ملخص', 'ملخص مراجعة لمقرر الفسيولوجيا الطبية.', 'ملخص الوظائف الفسيولوجية', 'ksu-med-2.pdf', 'resources/ksu-med-2.pdf', '2026-12-01 11:15:00'),

(5, 'جامعة الأميرة نورة بنت عبدالرحمن', 'ACC201', 'أساسيات القيود المحاسبية', 'ملخص', 'ملخص القيود اليومية والقوائم المالية.', 'أساسيات القيود المحاسبية', 'pnu-acc-1.pdf', 'resources/pnu-acc-1.pdf', '2026-12-01 11:20:00'),
(6, 'جامعة الأميرة نورة بنت عبدالرحمن', 'ACC302', 'طرق توزيع التكاليف', 'ملخص', 'ملخص طرق تحميل وتوزيع التكاليف.', 'طرق توزيع التكاليف', 'pnu-acc-2.pdf', 'resources/pnu-acc-2.pdf', '2026-12-01 11:25:00');

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_name` varchar(150) NOT NULL,
  `university` varchar(150) NOT NULL,
  `major` varchar(150) NOT NULL,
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
(2, 'جنان خالد', '', 'مشرف', 'leader@unilink.edu', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'leader', '2026-12-01 09:05:00'),
(5, 'نورة محمد', 'جامعة الأميرة نورة بنت عبدالرحمن', 'محاسبة', 'noura.m@pnu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'student', '2026-12-01 09:10:00'),
(7, 'حنين سعد', 'جامعة الملك سعود', 'طب وجراحة', 'haneen.s@ksu.edu.sa', '$2b$12$micDFFxDErbzZ5Q2Fbz0Q.9qdUUqkffD/UniUxJhHQJugU7/EyfRm', 1, NULL, 'student', '2026-12-01 09:15:00');

CREATE TABLE `university_verifications` (
  `user_id` int(11) NOT NULL,
  `university` varchar(150) NOT NULL,
  `university_email` varchar(150) NOT NULL,
  `verified_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`university`),
  CONSTRAINT `university_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;
