-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 24, 2026 at 07:28 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `study_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `activity_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `lab_id` int(11) DEFAULT NULL,
  `language` varchar(20) DEFAULT NULL,
  `source_code` longtext DEFAULT NULL,
  `output` text DEFAULT NULL,
  `activity_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_by` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `created_by`, `created_at`) VALUES
(2, 'Final Exam Schedule', 'The final exams will start from August 15th.', 'S001', '2026-07-22 08:01:50'),
(3, '12', 'xyz', 'S001', '2026-07-22 08:03:09'),
(4, 'result', '15th may is result date', 'S001', '2026-07-22 08:05:00'),
(5, 'exam portal', 'closed', 'SOO7', '2026-07-23 10:57:20');

-- --------------------------------------------------------

--
-- Table structure for table `announcement_reads`
--

CREATE TABLE `announcement_reads` (
  `id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `is_read` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcement_reads`
--

INSERT INTO `announcement_reads` (`id`, `announcement_id`, `student_id`, `is_read`) VALUES
(1, 2, 123, 1),
(2, 3, 123, 1),
(3, 4, 123, 1),
(4, 5, 123, 1);

-- --------------------------------------------------------

--
-- Table structure for table `coding_drafts`
--

CREATE TABLE `coding_drafts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT 1,
  `language` varchar(50) NOT NULL,
  `code` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coding_drafts`
--

INSERT INTO `coding_drafts` (`id`, `student_id`, `language`, `code`, `updated_at`) VALUES
(1, 123, 'c', '#include <stdio.h>\n\nint main() {\n    // Welcome to ZealHub Online C Compiler\n    printf(\"Hello World! Welcome to Study Portal Lab Practice.\\n\");\n    return 0;\n}', '2026-07-24 04:08:37'),
(7, 123, 'cpp', '#include <iostream>\nusing namespace std;\n\nint main() {\n    // Welcome to ZealHub Online C++ Compiler\n    cout << \"Hello World! Welcome to Study Portal Lab Practice.\" << endl;\n    return 0;\n}', '2026-07-23 19:04:34'),
(14, 123, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '2026-07-24 04:39:37'),
(17, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '2026-07-24 04:08:47'),
(21, 123, 'php', '<?php\n// Welcome to ZealHub Online PHP Executor\necho \"Hello World! Welcome to Study Portal Lab Practice.\n\";\n?>', '2026-07-23 17:31:50'),
(24, 123, 'javascript', '// Welcome to ZealHub Online JavaScript Engine\nfunction greeting() {\n    console.log(\"Hello World! Welcome to Study Portal Lab Practice.\");\n}\n\ngreeting();', '2026-07-23 16:56:44'),
(27, 123, 'sql', '-- Welcome to ZealHub SQL Practice Mode\n-- Example query execution:\nSELECT \'Hello World! Welcome to Study Portal SQL Lab\' AS Message;', '2026-07-23 10:31:27'),
(33, 1, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '2026-07-23 10:49:38'),
(35, 1, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '2026-07-23 10:49:55');

-- --------------------------------------------------------

--
-- Table structure for table `coding_history`
--

CREATE TABLE `coding_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT 1,
  `language` varchar(50) DEFAULT NULL,
  `code` longtext DEFAULT NULL,
  `program_input` text DEFAULT NULL,
  `program_output` text DEFAULT NULL,
  `output` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coding_history`
--

INSERT INTO `coding_history` (`id`, `student_id`, `language`, `code`, `program_input`, `program_output`, `output`, `created_at`) VALUES
(1, 123, 'c', '#include <stdio.h>\n\nint main() {\n    // Welcome to ZealHub Online C Compiler\n    printf(\"Hello World! Welcome to Study Portal Lab Practice.\\n\");\n    return 0;\n}', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 10:29:43'),
(2, 123, 'cpp', '#include <iostream>\nusing namespace std;\n\nint main() {\n    // Welcome to ZealHub Online C++ Compiler\n    cout << \"Hello World! Welcome to Study Portal Lab Practice.\" << endl;\n    return 0;\n}', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 10:30:17'),
(3, 123, 'cpp', '#include <iostream>\nusing namespace std;\n\nint main() {\n    // Welcome to ZealHub Online C++ Compiler\n    cout << \"Hello World! Welcome to Study Portal Lab Practice.\" << endl;\n    return 0;\n}', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 10:30:26'),
(4, 123, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 10:30:28'),
(5, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 10:30:38'),
(6, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 10:30:41'),
(7, 123, 'php', '<?php\n// Welcome to ZealHub Online PHP Executor\necho \"Hello World! Welcome to Study Portal Lab Practice.\n\";\n?>', '', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 10:30:46'),
(8, 123, 'javascript', '// Welcome to ZealHub Online JavaScript Engine\nfunction greeting() {\n    console.log(\"Hello World! Welcome to Study Portal Lab Practice.\");\n}\n\ngreeting();', '', '\'node\' is not recognized as an internal or external command,\noperable program or batch file.', '\'node\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 10:30:57'),
(9, 123, 'sql', '-- Welcome to ZealHub SQL Practice Mode\n-- Example query execution:\nSELECT \'Hello World! Welcome to Study Portal SQL Lab\' AS Message;', '', 'SQL execution requires a database connection.\nOnly SELECT statements are supported here.\n(Connect feature coming soon)', 'SQL execution requires a database connection.\nOnly SELECT statements are supported here.\n(Connect feature coming soon)', '2026-07-23 10:31:06'),
(10, 123, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 16:56:18'),
(11, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 16:56:30'),
(12, 123, 'javascript', '// Welcome to ZealHub Online JavaScript Engine\nfunction greeting() {\n    console.log(\"Hello World! Welcome to Study Portal Lab Practice.\");\n}\n\ngreeting();', '', '\'node\' is not recognized as an internal or external command,\noperable program or batch file.', '\'node\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 16:56:43'),
(13, 123, 'php', '<?php\n// Welcome to ZealHub Online PHP Executor\necho \"Hello World! Welcome to Study Portal Lab Practice.\n\";\n?>', '', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 16:56:53'),
(14, 123, 'php', '<?php\n// Welcome to ZealHub Online PHP Executor\necho \"Hello World! Welcome to Study Portal Lab Practice.\n\";\n?>', '', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 17:09:48'),
(15, 123, 'php', '<?php\n// Welcome to ZealHub Online PHP Executor\necho \"Hello World! Welcome to Study Portal Lab Practice.\n\";\n?>', '', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '\'php\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 17:25:45'),
(16, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 17:47:12'),
(17, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 17:47:59'),
(18, 123, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 18:54:54'),
(19, 123, 'c', '#include <stdio.h>\n\nint main() {\n    // Welcome to ZealHub Online C Compiler\n    printf(\"Hello World! Welcome to Study Portal Lab Practice.\\n\");\n    return 0;\n}', '', '\'C:\\Users\\Chanvir\\AppData\\Local\\Temp\\zealhub_6a6265ac4c402\\main_out.exe\' was blocked by your organization\'s Device Guard policy.\nContact your support person for more info.', '\'C:\\Users\\Chanvir\\AppData\\Local\\Temp\\zealhub_6a6265ac4c402\\main_out.exe\' was blocked by your organization\'s Device Guard policy.\nContact your support person for more info.', '2026-07-23 19:04:17'),
(20, 123, 'cpp', '#include <iostream>\nusing namespace std;\n\nint main() {\n    // Welcome to ZealHub Online C++ Compiler\n    cout << \"Hello World! Welcome to Study Portal Lab Practice.\" << endl;\n    return 0;\n}', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 19:04:34'),
(21, 123, 'python', '# Welcome to ZealHub Online Python Compiler\ndef main():\n    print(\"Hello World! Welcome to Study Portal Lab Practice.\")\n\nif __name__ == \"__main__\":\n    main()', '', 'Hello World! Welcome to Study Portal Lab Practice.', 'Hello World! Welcome to Study Portal Lab Practice.', '2026-07-23 19:04:40'),
(22, 123, 'java', 'public class Main {\n    public static void main(String[] args) {\n        // Welcome to ZealHub Online Java Compiler\n        System.out.println(\"Hello World! Welcome to Study Portal Lab Practice.\");\n    }\n}', '', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', 'Compilation Error:\n\'javac\' is not recognized as an internal or external command,\noperable program or batch file.', '2026-07-23 19:04:46'),
(23, 123, 'c', '#include <stdio.h>\n\nint main() {\n    // Welcome to ZealHub Online C Compiler\n    printf(\"Hello World! Welcome to Study Portal Lab Practice.\\n\");\n    return 0;\n}', '', '\'C:\\Users\\Chanvir\\AppData\\Local\\Temp\\zealhub_6a62e52508c0c\\main_out.exe\' was blocked by your organization\'s Device Guard policy.\nContact your support person for more info.', '\'C:\\Users\\Chanvir\\AppData\\Local\\Temp\\zealhub_6a62e52508c0c\\main_out.exe\' was blocked by your organization\'s Device Guard policy.\nContact your support person for more info.', '2026-07-24 04:08:08');

-- --------------------------------------------------------

--
-- Table structure for table `downloads`
--

CREATE TABLE `downloads` (
  `download_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `material_id` int(11) DEFAULT NULL,
  `download_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lab_records`
--

CREATE TABLE `lab_records` (
  `record_id` int(11) NOT NULL,
  `student_name` varchar(100) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `language` varchar(50) DEFAULT NULL,
  `program_title` varchar(100) DEFAULT NULL,
  `source_code` longtext DEFAULT NULL,
  `output` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_favorites`
--

CREATE TABLE `library_favorites` (
  `id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `rater_id` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_ratings`
--

CREATE TABLE `library_ratings` (
  `id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `rater_id` varchar(50) NOT NULL,
  `rating` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_ratings`
--

INSERT INTO `library_ratings` (`id`, `resource_id`, `rater_id`, `rating`, `created_at`) VALUES
(1, 4, 'student_123', 1, '2026-07-24 03:53:43'),
(2, 4, 'student_123', 1, '2026-07-24 03:53:44');

-- --------------------------------------------------------

--
-- Table structure for table `library_resources`
--

CREATE TABLE `library_resources` (
  `id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `uploader_id` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `downloads_count` int(11) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resource_type` varchar(50) DEFAULT 'pdf'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_resources`
--

INSERT INTO `library_resources` (`id`, `subject_id`, `uploader_id`, `title`, `description`, `file_path`, `original_filename`, `status`, `downloads_count`, `views_count`, `created_at`, `resource_type`) VALUES
(2, 5, 'S001', 'book', 'book', 'res_6a626cbf35fbb4.25719674.pdf', 'sample1.pdf', 'approved', 0, 0, '2026-07-23 19:34:23', 'pdf'),
(3, 4, 'S001', 'BOOK', 'NEW', 'res_6a626ccf7aa451.27062528.pdf', 'sample2.pdf', 'approved', 0, 2, '2026-07-23 19:34:39', 'pdf'),
(4, 4, 'S001', 'BOOK', 'NEW', 'res_6a626cd776afe7.88219512.pdf', 'sample2.pdf', 'approved', 0, 7, '2026-07-23 19:34:47', 'pdf');

-- --------------------------------------------------------

--
-- Table structure for table `library_subjects`
--

CREATE TABLE `library_subjects` (
  `subject_id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_subjects`
--

INSERT INTO `library_subjects` (`subject_id`, `subject_name`) VALUES
(1, 'Computer Science'),
(2, 'Mathematics'),
(3, 'Physics'),
(4, 'General'),
(5, 'java');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset`
--

CREATE TABLE `password_reset` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `otp` varchar(10) DEFAULT NULL,
  `expiry` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset`
--

INSERT INTO `password_reset` (`id`, `email`, `otp`, `expiry`) VALUES
(6, 'yj64003@gmail.com', '792540', '2026-07-23 23:07:02');

-- --------------------------------------------------------

--
-- Table structure for table `portal_activity`
--

CREATE TABLE `portal_activity` (
  `id` int(11) NOT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_role` varchar(20) DEFAULT NULL,
  `action_type` varchar(50) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portal_activity`
--

INSERT INTO `portal_activity` (`id`, `user_name`, `user_role`, `action_type`, `message`, `created_at`) VALUES
(1, 'Chanvir shivputra jamadar', 'Staff', 'Upload', 'Uploaded new material: chapter 2 (MATH PART 2)', '2026-07-20 06:07:14'),
(2, 'Chanvir shivputra jamadar', 'Staff', 'Upload', 'Uploaded new material: ddd (MATH PART 2)', '2026-07-20 06:30:48'),
(3, 'Chanvir shivputra jamadar', 'Staff', 'Delete', 'Deleted material: ddd', '2026-07-20 07:41:15'),
(4, 'Chanvir shivputra jamadar', 'Staff', 'Delete', 'Deleted material: Unit 1 Notes', '2026-07-20 07:43:47'),
(5, 'Chanvir shivputra jamadar', 'Staff', 'Upload', 'Uploaded Question Bank: mid term question paper (MATH PART 2 - 2026)', '2026-07-20 07:51:39'),
(6, 'Chanvir shivputmadar', 'Staff', 'Upload', 'Uploaded Question Bank: jhd (ywgd - jehw)', '2026-07-20 08:36:57'),
(7, 'Chanvir  jamadar', 'Staff', 'Delete', 'Deleted material: chapter 2', '2026-07-20 09:37:43'),
(8, 'Chanvir  jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: jhd', '2026-07-20 09:37:53'),
(9, 'Chanvir  jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: mid term question paper', '2026-07-20 09:37:57'),
(10, 'Admin Staff', 'Staff', 'Upload', 'Uploaded Question Bank: qb (math - 2026)', '2026-07-21 17:57:02'),
(11, 'Chanvir jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: qb', '2026-07-23 06:28:13'),
(12, 'Chanvir jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: unit1 ', '2026-07-23 06:28:19'),
(13, 'Chanvir jamadar', 'Staff', 'Upload', 'Uploaded Question Bank: 12 (Data Structures - 2026)', '2026-07-23 06:28:39'),
(14, 'Chanvir jamadar', 'Staff', 'Upload', 'Uploaded Question Bank: 12 (Data Structures - 2026)', '2026-07-23 06:32:38'),
(15, 'Chanvir jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: 12', '2026-07-23 06:32:44'),
(16, 'Chanvir jamadar', 'Staff', 'Delete', 'Deleted Question Bank item: 12', '2026-07-23 06:32:50'),
(17, 'Chanvir jamadar', 'Staff', 'Upload', 'Uploaded Question Bank: 11 (Data Structures - 2026)', '2026-07-23 07:40:33');

-- --------------------------------------------------------

--
-- Table structure for table `queries`
--

CREATE TABLE `queries` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `category` enum('questionbank','syllabus','timetable','other') NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('pending','answered') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queries`
--

INSERT INTO `queries` (`id`, `student_id`, `category`, `subject`, `message`, `status`, `created_at`) VALUES
(1, 123, 'syllabus', 'ywgd', 'xys', 'answered', '2026-07-22 08:03:44'),
(2, 123, 'questionbank', 'MATH PART 2', 'qb is not visible', 'answered', '2026-07-24 03:15:13');

-- --------------------------------------------------------

--
-- Table structure for table `query_replies`
--

CREATE TABLE `query_replies` (
  `id` int(11) NOT NULL,
  `query_id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `reply` text NOT NULL,
  `replied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `query_replies`
--

INSERT INTO `query_replies` (`id`, `query_id`, `staff_id`, `reply`, `replied_at`) VALUES
(1, 1, 'S001', 'yz', '2026-07-23 04:42:50'),
(2, 2, 'S001', 'it will update soon', '2026-07-24 03:21:36');

-- --------------------------------------------------------

--
-- Table structure for table `question_bank`
--

CREATE TABLE `question_bank` (
  `id` int(11) NOT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `year` varchar(50) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `uploaded_by` varchar(100) DEFAULT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `semester` int(11) DEFAULT NULL,
  `course_code` varchar(50) DEFAULT NULL,
  `Teacher name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `question_bank`
--

INSERT INTO `question_bank` (`id`, `subject`, `year`, `title`, `description`, `file_name`, `uploaded_by`, `upload_date`, `semester`, `course_code`, `Teacher name`) VALUES
(11, 'Data Structures', '2026', '11', 'bh', '1784792433_11.pdf', NULL, '2026-07-23 07:40:33', NULL, NULL, 'Chanvir Jamadar');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `semester` int(11) DEFAULT NULL,
  `subject_name` varchar(100) DEFAULT NULL,
  `internal_marks` int(11) DEFAULT NULL,
  `external_marks` int(11) DEFAULT NULL,
  `total_marks` int(11) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_profile`
--

CREATE TABLE `staff_profile` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(10) DEFAULT NULL,
  `mobile_no` varchar(10) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `Subject` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_profile`
--

INSERT INTO `staff_profile` (`id`, `staff_id`, `name`, `email`, `password`, `phone`, `mobile_no`, `qualification`, `department`, `designation`, `gender`, `dob`, `address`, `photo`, `reset_token`, `token_expiry`, `Subject`) VALUES
(1, 'S001', 'Chanvir jamadar', 'shivputrajamadar057@gmail.com', '12345', '90219243', '96998072', 'xyz', 'IT Department', 'Senior Manager', 'Male', '1999-05-11', 'ganganagr, phurusungi, pune-412308', '1784606758_IMG_20260219_132131706.jpg', NULL, NULL, 'Java Programming'),
(2, 'S002', 'Bhavana Jakka ', 'bhavanajakka10@gmail.com', 'Bhavana2', '1234567890', '0987654321', 'M.Sc', 'IT', 'Teacher', 'Female', '2026-07-01', 'Narhegaon,katraj,pune-422092 ', NULL, NULL, NULL, 'CPP'),
(3, 'S003', 'Sumit Kale', 'sumitkale3008@gmail.com', 'Sumit3', '0987654321', '1234567899', 'M.Sc', 'IT', 'Teacher', 'Male', '2026-07-13', 'Narhegaon,katraj,pune-422092 ', NULL, NULL, NULL, 'Physics'),
(4, 'S004', 'Wrushab sirsat', 'wrushab.sirsat@zealeducation.com', 'Wrushab4', '8551982198', '9699807254', 'M.Tech', 'IT', 'HOD', 'Male', '2007-08-22', 'PUNE', NULL, NULL, NULL, 'JAVA'),
(5, 'S005', 'Balaji chaugule', 'balaji.chaugule@zealeducation.com', 'Balaji5', '9021924376', '96998073', 'M.Tech', 'IT', 'PRINCIPAL', 'Male', '2007-08-22', 'PUNE', NULL, NULL, NULL, 'PYTHON'),
(6, 'SOO6', 'Shubham Kundurke', 'internshipzeal@gmail.com', 'Shubham6', '90219243', '96998072', 'B.Tech', 'IT', 'PROFESSOR', 'Male', '2016-08-22', 'OUNE', NULL, NULL, NULL, 'MATH'),
(7, 'SOO7', 'Yash Jadhav', 'yj64003@gmail.com', 'Yash7', '9021924376', '96998072', 'M.TECH', 'IT', 'SENIOR FACULTY ', 'Male', '2016-08-22', 'PUNE', NULL, NULL, NULL, 'CHEM');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `theme` varchar(20) NOT NULL DEFAULT 'light',
  `generated_id` varchar(50) DEFAULT NULL,
  `active_id` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`id`, `name`, `email`, `password`, `created_at`, `theme`, `generated_id`, `active_id`) VALUES
(1001, 'Yash Vinodbhai Jadhav', 'yj64003@gmail.com', '123456', '2026-07-21 06:16:01', 'light', NULL, 0),
(1002, 'Chanvir Shivputra Jamadar', 'shiivpurajamadar057@gmail.com', '12345', '2026-07-24 03:04:49', 'light', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `prn` varchar(20) DEFAULT NULL,
  `roll_no` varchar(20) DEFAULT NULL,
  `branch` varchar(50) DEFAULT NULL,
  `semester` int(11) DEFAULT NULL,
  `division` varchar(10) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `aadhaar_no` varchar(20) DEFAULT NULL,
  `abc_id` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `father_mobile` varchar(15) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `mother_mobile` varchar(15) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_mobile` varchar(15) DEFAULT NULL,
  `admission_year` int(11) DEFAULT NULL,
  `cgpa` decimal(4,2) DEFAULT NULL,
  `attendance` decimal(5,2) DEFAULT NULL,
  `fees_status` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `password`, `full_name`, `user_id`, `prn`, `roll_no`, `branch`, `semester`, `division`, `phone`, `email`, `dob`, `gender`, `blood_group`, `aadhaar_no`, `abc_id`, `address`, `city`, `state`, `pincode`, `father_name`, `father_mobile`, `mother_name`, `mother_mobile`, `guardian_name`, `guardian_mobile`, `admission_year`, `cgpa`, `attendance`, `fees_status`, `photo`) VALUES
(1, '12345', 'Yash Jadhav', 1, 'PRN20260001', '101', 'Information Technology', 6, 'A', '9876543210', 'yash@gmail.com', '2004-01-15', 'Male', 'O+', '123412341234', 'ABC123456789', 'Pune Maharashtra', 'Pune', 'Maharashtra', '411041', 'Rajesh Jadhav', '9876543201', 'Sunita Jadhav', '9876543202', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_academic`
--

CREATE TABLE `student_academic` (
  `academic_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `roll` varchar(50) DEFAULT NULL,
  `prn` varchar(50) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `attendance` int(11) DEFAULT NULL,
  `total_lectures` int(11) DEFAULT NULL,
  `present_lectures` int(11) DEFAULT NULL,
  `absent_lectures` int(11) DEFAULT NULL,
  `cgpa` decimal(3,2) DEFAULT NULL,
  `mentor` varchar(100) DEFAULT NULL,
  `fee_status` varchar(20) DEFAULT NULL,
  `total_fees` int(11) DEFAULT NULL,
  `paid_fees` int(11) DEFAULT NULL,
  `pending_fees` int(11) DEFAULT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `internship_duration` varchar(50) DEFAULT NULL,
  `internship_domain` varchar(100) DEFAULT NULL,
  `internship_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_academic`
--

INSERT INTO `student_academic` (`academic_id`, `student_id`, `roll`, `prn`, `department`, `semester`, `mobile`, `attendance`, `total_lectures`, `present_lectures`, `absent_lectures`, `cgpa`, `mentor`, `fee_status`, `total_fees`, `paid_fees`, `pending_fees`, `company_name`, `internship_duration`, `internship_domain`, `internship_status`) VALUES
(0, 123, 'IT1216', '125UIT1142', 'Information Technology', '3', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(1, 1, 'IT1216', '125UIT1142', 'Information Technology', 'Semester III', '9876543210', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_code`
--

CREATE TABLE `student_code` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `lab_id` int(11) DEFAULT NULL,
  `saved_code` text DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_documents`
--

CREATE TABLE `student_documents` (
  `document_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `aadhaar_file` varchar(255) DEFAULT NULL,
  `pan_file` varchar(255) DEFAULT NULL,
  `ssc_marksheet` varchar(255) DEFAULT NULL,
  `hsc_marksheet` varchar(255) DEFAULT NULL,
  `diploma_marksheet` varchar(255) DEFAULT NULL,
  `leaving_certificate` varchar(255) DEFAULT NULL,
  `caste_certificate` varchar(255) DEFAULT NULL,
  `income_certificate` varchar(255) DEFAULT NULL,
  `domicile_certificate` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `signature` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_profile`
--

CREATE TABLE `student_profile` (
  `profile_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `aadhaar_no` varchar(20) DEFAULT NULL,
  `abc_id` varchar(30) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `father_mobile` varchar(15) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `mother_mobile` varchar(15) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_mobile` varchar(15) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `cgpa` decimal(4,2) DEFAULT NULL,
  `attendance` decimal(5,2) DEFAULT NULL,
  `fees_status` varchar(30) DEFAULT NULL,
  `guardian_relation` varchar(50) DEFAULT NULL,
  `guardian_email` varchar(100) DEFAULT NULL,
  `guardian_occupation` varchar(100) DEFAULT NULL,
  `medical_condition` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(15) DEFAULT NULL,
  `aadhaar_file` varchar(255) DEFAULT NULL,
  `pan_file` varchar(255) DEFAULT NULL,
  `ssc_file` varchar(255) DEFAULT NULL,
  `hsc_file` varchar(255) DEFAULT NULL,
  `lc_file` varchar(255) DEFAULT NULL,
  `caste_file` varchar(255) DEFAULT NULL,
  `income_file` varchar(255) DEFAULT NULL,
  `domicile_file` varchar(255) DEFAULT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `roll_no` varchar(50) DEFAULT NULL,
  `prn` varchar(50) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `father_occupation` varchar(100) DEFAULT NULL,
  `mother_occupation` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_profile`
--

INSERT INTO `student_profile` (`profile_id`, `student_id`, `aadhaar_no`, `abc_id`, `dob`, `gender`, `blood_group`, `address`, `city`, `state`, `pincode`, `father_name`, `father_mobile`, `mother_name`, `mother_mobile`, `guardian_name`, `guardian_mobile`, `photo`, `cgpa`, `attendance`, `fees_status`, `guardian_relation`, `guardian_email`, `guardian_occupation`, `medical_condition`, `emergency_contact`, `aadhaar_file`, `pan_file`, `ssc_file`, `hsc_file`, `lc_file`, `caste_file`, `income_file`, `domicile_file`, `receipt_file`, `roll_no`, `prn`, `department`, `semester`, `mobile`, `father_occupation`, `mother_occupation`) VALUES
(1, 123, '913614142540', '330173569214', '2012-02-29', 'Male', 'A+', 'PARAL,MUMBAI,MAHARSHTRA-412308\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n', 'Mumbai', 'Maharashtra', '412308', 'xyz', '7066124567', 'xyz', '7865789065', 'Vinodbhai Vasantbhai Jadhav', '7066124018', '1784803868_ChatGPT Image Jun 25, 2026, 11_57_50 AM.png', 8.75, 91.00, 'Paid', 'Father', '', 'Farmer', 'None', '6754321789', 'aadhaar_file_123_1784620156.jpg', 'pan_file_123_1784620156.png', 'ssc_file_123_1784620156.png', 'hsc_file_123_1784620156.jpg', NULL, NULL, NULL, NULL, NULL, '23IT001', '1234567890', 'Information Technology', 'Semester VI', '8551290543', 'xyz', 'xyz');

-- --------------------------------------------------------

--
-- Table structure for table `student_queries`
--

CREATE TABLE `student_queries` (
  `query_id` int(11) NOT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `student_name` varchar(100) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `staff_reply` text DEFAULT NULL,
  `status` enum('Pending','Resolved') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_queries`
--

INSERT INTO `student_queries` (`query_id`, `student_id`, `student_name`, `subject`, `message`, `staff_reply`, `status`, `created_at`) VALUES
(1, '123', 'Yash Vinodbhai Jadhav', 'Study Material', 'it will not seen', 'ok i will see', 'Resolved', '2026-07-21 18:23:19');

-- --------------------------------------------------------

--
-- Table structure for table `study_materials`
--

CREATE TABLE `study_materials` (
  `id` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` varchar(100) NOT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `study_materials`
--

INSERT INTO `study_materials` (`id`, `subject`, `title`, `description`, `file_path`, `uploaded_by`, `upload_date`) VALUES
(14, 'Web Development', '1', NULL, 'uploads/materials/1784786966_1.pdf', 'SOO7', '2026-07-23 06:09:26');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(11) NOT NULL,
  `subject_name` varchar(100) DEFAULT NULL,
  `subject_code` varchar(20) DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `branch` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_name`, `subject_code`, `semester`, `branch`) VALUES
(1, 'Programming in C', 'CS101', 'Semester 1', 'IT'),
(2, 'Java Programming', 'CS102', 'Semester 2', 'IT'),
(3, 'Python Programming', 'CS103', 'Semester 3', 'IT'),
(4, 'PHP Programming', 'CS104', 'Semester 4', 'IT');

-- --------------------------------------------------------

--
-- Table structure for table `syllabus`
--

CREATE TABLE `syllabus` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `staff_name` varchar(150) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `syllabus`
--

INSERT INTO `syllabus` (`id`, `staff_id`, `staff_name`, `subject`, `file_name`, `file_path`, `upload_date`) VALUES
(1, 'S001', 'Chanvir jamadar', 'Java Programming', '1784708443_Unit_4_Notes.pdf', 'uploads/syllabus/1784708443_Unit_4_Notes.pdf', '2026-07-22 08:20:43'),
(2, 'S003', 'Sumit Kale', 'Physics', '1784708500_Unit_6_Notes.pdf', 'uploads/syllabus/1784708500_Unit_6_Notes.pdf', '2026-07-22 08:21:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` varchar(50) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`activity_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `lab_id` (`lab_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `announcement_id` (`announcement_id`);

--
-- Indexes for table `coding_drafts`
--
ALTER TABLE `coding_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_draft` (`student_id`,`language`);

--
-- Indexes for table `coding_history`
--
ALTER TABLE `coding_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `downloads`
--
ALTER TABLE `downloads`
  ADD PRIMARY KEY (`download_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `lab_records`
--
ALTER TABLE `lab_records`
  ADD PRIMARY KEY (`record_id`);

--
-- Indexes for table `library_favorites`
--
ALTER TABLE `library_favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resource_id` (`resource_id`);

--
-- Indexes for table `library_ratings`
--
ALTER TABLE `library_ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resource_id` (`resource_id`);

--
-- Indexes for table `library_resources`
--
ALTER TABLE `library_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `library_subjects`
--
ALTER TABLE `library_subjects`
  ADD PRIMARY KEY (`subject_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset`
--
ALTER TABLE `password_reset`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `portal_activity`
--
ALTER TABLE `portal_activity`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `queries`
--
ALTER TABLE `queries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `query_replies`
--
ALTER TABLE `query_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `query_id` (`query_id`);

--
-- Indexes for table `question_bank`
--
ALTER TABLE `question_bank`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `staff_profile`
--
ALTER TABLE `staff_profile`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `prn` (`prn`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `student_academic`
--
ALTER TABLE `student_academic`
  ADD PRIMARY KEY (`academic_id`);

--
-- Indexes for table `student_code`
--
ALTER TABLE `student_code`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_documents`
--
ALTER TABLE `student_documents`
  ADD PRIMARY KEY (`document_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `student_profile`
--
ALTER TABLE `student_profile`
  ADD PRIMARY KEY (`profile_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `student_queries`
--
ALTER TABLE `student_queries`
  ADD PRIMARY KEY (`query_id`);

--
-- Indexes for table `study_materials`
--
ALTER TABLE `study_materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`);

--
-- Indexes for table `syllabus`
--
ALTER TABLE `syllabus`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `coding_drafts`
--
ALTER TABLE `coding_drafts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=367;

--
-- AUTO_INCREMENT for table `coding_history`
--
ALTER TABLE `coding_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `lab_records`
--
ALTER TABLE `lab_records`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_favorites`
--
ALTER TABLE `library_favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_ratings`
--
ALTER TABLE `library_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `library_resources`
--
ALTER TABLE `library_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `library_subjects`
--
ALTER TABLE `library_subjects`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset`
--
ALTER TABLE `password_reset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `portal_activity`
--
ALTER TABLE `portal_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `queries`
--
ALTER TABLE `queries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `query_replies`
--
ALTER TABLE `query_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `question_bank`
--
ALTER TABLE `question_bank`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `staff_profile`
--
ALTER TABLE `staff_profile`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1003;

--
-- AUTO_INCREMENT for table `student_code`
--
ALTER TABLE `student_code`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_queries`
--
ALTER TABLE `student_queries`
  MODIFY `query_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `study_materials`
--
ALTER TABLE `study_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `syllabus`
--
ALTER TABLE `syllabus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcement_reads`
--
ALTER TABLE `announcement_reads`
  ADD CONSTRAINT `announcement_reads_ibfk_1` FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `library_favorites`
--
ALTER TABLE `library_favorites`
  ADD CONSTRAINT `library_favorites_ibfk_1` FOREIGN KEY (`resource_id`) REFERENCES `library_resources` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `library_ratings`
--
ALTER TABLE `library_ratings`
  ADD CONSTRAINT `library_ratings_ibfk_1` FOREIGN KEY (`resource_id`) REFERENCES `library_resources` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `library_resources`
--
ALTER TABLE `library_resources`
  ADD CONSTRAINT `library_resources_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `library_subjects` (`subject_id`) ON DELETE SET NULL;

--
-- Constraints for table `query_replies`
--
ALTER TABLE `query_replies`
  ADD CONSTRAINT `query_replies_ibfk_1` FOREIGN KEY (`query_id`) REFERENCES `queries` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
