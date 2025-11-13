-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 05, 2025 at 01:21 PM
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
-- Database: `db.sql`
--

-- --------------------------------------------------------

--
-- Table structure for table `il_admins`
--

CREATE TABLE `il_admins` (
  `admin_id` int(11) NOT NULL,
  `admin_name` varchar(255) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `admin_number` varchar(50) NOT NULL COMMENT 'Unique admin ID/staff number',
  `admin_phone` varchar(20) DEFAULT NULL,
  `admin_address` text DEFAULT NULL,
  `admin_password` varchar(255) NOT NULL,
  `admin_gender` enum('Male','Female','Other') DEFAULT NULL,
  `admin_account_status` enum('Active','Pending','Suspended') DEFAULT 'Pending',
  `admin_registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_last_login` timestamp NULL DEFAULT NULL,
  `login_token` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_admins`
--

INSERT INTO `il_admins` (`admin_id`, `admin_name`, `admin_email`, `admin_number`, `admin_phone`, `admin_address`, `admin_password`, `admin_gender`, `admin_account_status`, `admin_registration_date`, `admin_last_login`, `login_token`) VALUES
(1, 'Charo Santos', 'csantos@plm.edu.ph', 'ADMIN001', '0912345678', '2025 Malacañang Palace, Manila', 'admin', 'Female', 'Active', '2025-10-30 09:34:10', NULL, 'bdb85e6f835c9d57e350c7621815de65dfa7f819753c751ff0c95789d09f4594'),
(2, 'Luis Manzano', 'lmanzano@plm.edu.ph', 'ADMIN002', '0923456789', '199A Mendiola St. Manila', 'admin', 'Male', 'Active', '2025-10-30 09:34:10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `il_books`
--

CREATE TABLE `il_books` (
  `book_id` int(11) NOT NULL,
  `book_title` varchar(255) NOT NULL,
  `book_author` varchar(255) NOT NULL,
  `book_isbn` varchar(50) NOT NULL,
  `book_category_id` int(11) DEFAULT NULL,
  `book_publisher` varchar(255) DEFAULT NULL,
  `book_year_published` year(4) DEFAULT NULL,
  `book_copies_available` int(11) NOT NULL DEFAULT 0,
  `book_location` varchar(100) DEFAULT NULL COMMENT 'Physical location of the book in the library'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_books`
--

INSERT INTO `il_books` (`book_id`, `book_title`, `book_author`, `book_isbn`, `book_category_id`, `book_publisher`, `book_year_published`, `book_copies_available`) VALUES
(1, 'The Quantum Paradox', 'Elara Vance', '978-1-56619-909-4', 1, 'Galaxy Press', '2022', 5),
(2, 'Echoes of the Void', 'Julian Croft', '978-0-7432-7356-5', 1, 'Stellar Publishing', '2021', 3),
(3, 'A City of Brass and Shadow', 'Seraphina Moon', '978-0-316-01584-4', 2, 'Mythic Tomes', '2020', 8),
(4, 'The Last Alchemist', 'Kaelen Blackwood', '978-0-451-52493-5', 2, 'Arcane Books', '2019', 6),
(5, 'The Serpent\'s Cipher', 'Adrian Vale', '978-0-14-312656-0', 3, 'Enigma House', '2023', 10),
(6, 'Whispers in the Fog', 'Isla Rhys', '978-1-4000-7917-9', 3, 'Crimson Quill', '2022', 4),
(7, 'The Tudor Conspiracy', 'Gareth Holloway', '978-0-679-72276-2', 4, 'Past Times Press', '2018', 7),
(8, 'A Life in Code', 'Dr. Evelyn Reed', '978-0-385-53785-8', 5, 'Modern Biographies', '2021', 5),
(9, 'Advanced Algorithms', 'Kenji Tanaka', '978-0-262-03384-8', 6, 'Tech Knowledge Pub', '2023', 12),
(10, 'The Mind Architect', 'Dr. Anya Sharma', '978-0-393-35432-2', 7, 'Cognitive Press', '2020', 9),
(11, 'Meditations on Modernity', 'Marcus Aurelius II', '978-0-14-044933-4', 8, 'Stoic Publishing', '2019', 11),
(12, 'Pride and Prejudice', 'Jane Austen', '978-0-141-43951-8', 9, 'Penguin Classics', '0000', 15),
(13, 'Sonnets of the Digital Age', 'Leo Fitz', '978-1-933693-99-9', 10, 'Poetic Endeavors', '2024', 8),
(14, 'The Silent Patient', 'Alex Michaelides', '978-1-250-30169-7', 11, 'Celadon Books', '2019', 6),
(15, 'Red, White & Royal Blue', 'Casey McQuiston', '978-1-250-31677-6', 12, 'St. Martin\'s Griffin', '2019', 9),
(16, 'The Hunger Games', 'Suzanne Collins', '978-0-439-02352-8', 13, 'Scholastic Press', '2008', 20),
(17, '1984', 'George Orwell', '978-0-452-28423-4', 14, 'Signet Classics', '1949', 21),
(18, 'Atomic Habits', 'James Clear', '978-0-7352-1129-2', 15, 'Avery', '2018', 18),
(19, 'Freakonomics', 'Steven D. Levitt', '978-0-06-073133-5', 16, 'William Morrow', '2005', 10),
(20, 'The Body Keeps the Score', 'Bessel van der Kolk', '978-0-14-312774-1', 17, 'Penguin Books', '2014', 13),
(21, 'Into the Wild', 'Jon Krakauer', '978-0-385-48680-4', 18, 'Anchor', '1997', 7),
(22, 'Salt, Fat, Acid, Heat', 'Samin Nosrat', '978-1-4767-5383-6', 19, 'Simon & Schuster', '2017', 11),
(23, 'The Photographer\'s Eye', 'Michael Freeman', '978-0-240-80934-2', 20, 'Focal Press', '2007', 8),
(24, 'I\'ll Be Gone in the Dark', 'Michelle McNamara', '978-0-06-231978-4', 21, 'HarperCollins', '2018', 5),
(25, 'The Haunting of Hill House', 'Shirley Jackson', '978-0-14-303998-3', 22, 'Penguin Classics', '1959', 9),
(26, 'Maus', 'Art Spiegelman', '978-0-394-74723-1', 23, 'Pantheon', '1986', 12),
(27, 'Educated', 'Tara Westover', '978-0-399-59050-4', 24, 'Random House', '2018', 14),
(28, 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', '978-0-06-231609-7', 25, 'Harper', '2015', 22),
(29, 'How to Talk So Kids Will Listen', 'Adele Faber', '978-1-4516-6388-4', 26, 'Scribner', '2012', 10),
(30, 'Born a Crime', 'Trevor Noah', '978-0-399-58819-8', 27, 'Spiegel & Grau', '2016', 16);

-- --------------------------------------------------------

--
-- Table structure for table `il_book_category`
--

CREATE TABLE `il_book_category` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_description` text DEFAULT NULL,
  `category_code` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_book_category`
--

INSERT INTO `il_book_category` (`category_id`, `category_name`, `category_description`, `category_code`) VALUES
(1, 'Science Fiction', 'Books featuring futuristic concepts, space travel, and advanced technology.', 'BC-SCIFI'),
(2, 'Fantasy', 'Literature set in a fictional universe, often with magical or supernatural elements.', 'BC-FNTASY'),
(3, 'Mystery', 'Stories centered around solving a crime or unraveling a secret.', 'BC-MYSTR'),
(4, 'Historical Fiction', 'Fictional stories set in a real historical period.', 'BC-HISTF'),
(5, 'Biography', 'A detailed description of a person\'s life.', 'BC-BIO'),
(6, 'Computer Science', 'Books related to computing, programming, and algorithms.', 'BC-CS'),
(7, 'Psychology', 'Works exploring the human mind and behavior.', 'BC-PSYCH'),
(8, 'Philosophy', 'Fundamental questions about existence, knowledge, values, reason, mind, and language.', 'BC-PHILO'),
(9, 'Classic Literature', 'Works considered to be of high artistic merit, timeless, and influential.', 'BC-CLASS'),
(10, 'Poetry', 'Literature that evokes a concentrated imaginative awareness of experience.', 'BC-POET'),
(11, 'Thriller', 'Characterized by suspense, excitement, and anticipation.', 'BC-THRILL'),
(12, 'Romance', 'Stories focusing on the relationship and romantic love between two people.', 'BC-ROM'),
(13, 'Young Adult', 'Fiction written for readers from 12 to 18 years of age.', 'BC-YA'),
(14, 'Dystopian', 'Stories of a futuristic, imagined universe in which oppressive societal control is maintained.', 'BC-DYS'),
(15, 'Self-Help', 'Books written with the intention to instruct its readers on solving personal problems.', 'BC-SELF'),
(16, 'Business & Economics', 'Topics covering business management, finance, and economic theory.', 'BC-BIZ'),
(17, 'Health & Fitness', 'Books about physical wellness, diet, and exercise.', 'BC-HEALTH'),
(18, 'Travel', 'Literature about travel and exploration.', 'BC-TRAVEL'),
(19, 'Cookbooks', 'Collections of recipes and culinary techniques.', 'BC-COOK'),
(20, 'Art & Photography', 'Books focusing on visual arts and the practice of photography.', 'BC-ART'),
(21, 'True Crime', 'Non-fiction accounts of actual crimes.', 'BC-TRUCRM'),
(22, 'Horror', 'Fiction intended to scare, shock, or disgust readers.', 'BC-HORROR'),
(23, 'Graphic Novels', 'Novels presented in comic-strip format.', 'BC-GRAPHIC'),
(24, 'Memoir', 'A historical account or biography written from personal knowledge.', 'BC-MEMOIR'),
(25, 'Science & Nature', 'Books explaining scientific principles and the natural world.', 'BC-SCINAT'),
(26, 'Parenting & Families', 'Guidance and stories about raising children and family life.', 'BC-PARENT'),
(27, 'Humor', 'Books written to be amusing or comical.', 'BC-HUMOR'),
(28, 'Political Science', 'Analysis of political systems, behavior, and theory.', 'BC-POLISCI'),
(29, 'Crafts & Hobbies', 'Instructional books for various crafts and hobbies.', 'BC-CRAFTS'),
(30, 'Music', 'Books about music theory, history, and musicians.', 'BC-MUSIC');

-- --------------------------------------------------------

--
-- Table structure for table `il_operations`
--

CREATE TABLE `il_operations` (
  `operation_id` int(11) NOT NULL,
  `operation_number` varchar(50) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrower_account_number` varchar(50) NOT NULL,
  `borrower_name` varchar(255) NOT NULL,
  `borrow_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `due_date` date NOT NULL,
  `return_date` timestamp NULL DEFAULT NULL,
  `operation_status` enum('Borrowed','Returned','Lost','Damaged') NOT NULL DEFAULT 'Borrowed',
  `finance_status` enum('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  `date_issued` datetime NULL DEFAULT NULL,
  `date_paid` datetime NULL DEFAULT NULL,
  `payment_reference_number` varchar(50) DEFAULT NULL,
  `payment_amount` decimal(10,2) DEFAULT NULL,
  `payment_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_operations`
--

INSERT INTO `il_operations` (`operation_id`, `operation_number`, `book_id`, `borrower_account_number`, `borrower_name`, `borrow_date`, `due_date`, `return_date`, `operation_status`, `finance_status`, `date_issued`, `date_paid`, `payment_reference_number`, `payment_amount`, `payment_date`) VALUES
(1, 'LO-20251030C245B1', 17, '', 'Juan Dela Cruz', '2025-10-30 09:38:39', '2025-11-06', '2025-10-30 09:41:12', 'Returned', 'Unpaid', '2025-10-30 09:38:39', NULL, NULL, NULL, NULL),
(2, 'LO-2025103003566B', 17, 'STAFF001', 'Juan Dela Cruz', '2025-10-30 09:41:05', '2025-11-06', '2025-10-30 09:41:33', 'Lost', 'Unpaid', '2025-10-30 09:41:05', NULL, NULL, NULL, NULL),
(3, 'LO-202510308CC5C6', 17, 'STAFF001', 'Juan Dela Cruz', '2025-10-30 09:41:29', '2025-11-06', '2025-10-30 09:41:37', 'Lost', 'Paid', '2025-10-30 09:41:29', '2025-10-30 09:41:59', 'PAY-2025103020D967', 1000.00, '2025-10-30 09:41:59'),
(4, 'LO-2025103009769D', 17, 'ADMIN001', 'Charo Santos', '2025-10-30 10:02:57', '2025-11-06', NULL, 'Borrowed', 'Unpaid', '2025-10-30 10:02:57', NULL, NULL, NULL, NULL),
(5, 'LO-20251030ABA05F', 17, 'ADMIN001', 'Charo Santos', '2025-10-30 10:03:17', '2025-10-06', '2025-10-30 10:03:32', 'Returned', 'Unpaid', '2025-10-30 10:03:17', NULL, NULL, NULL, NULL),
(6, 'LO-20251030B8DD14', 3, 'ADMIN001', 'Charo Santos', '2025-10-30 10:04:28', '2025-11-06', '2025-10-30 10:04:38', 'Returned', 'Unpaid', '2025-10-30 10:04:28', NULL, NULL, NULL, NULL),
(7, 'LO-20251030FECB83', 17, '202410401', 'Cardo Dalisay', '2025-10-30 10:37:24', '2025-11-06', '2025-10-30 10:37:52', 'Lost', 'Paid', '2025-10-30 10:37:24', '2025-10-30 10:53:00', 'PAY-20251030615987', 1000.00, '2025-10-30 10:53:00'),
(8, 'LO-20251030B23C75', 3, '202410401', 'Cardo Dalisay', '2025-10-30 10:44:19', '2025-10-06', '2025-10-30 11:07:46', 'Returned', 'Paid', '2025-10-30 10:44:19', '2025-10-30 10:53:26', 'PAY-2025103007F9BA', 50.00, '2025-10-30 10:53:26'),
(9, 'LO-202510308EC364', 17, '202410401', 'Cardo Dalisay', '2025-10-30 10:53:46', '2025-11-06', '2025-10-30 11:07:49', 'Returned', 'Unpaid', '2025-10-30 10:53:46', NULL, NULL, NULL, NULL);
-- --------------------------------------------------------

--
-- Table structure for table `il_passwordresets`
--

CREATE TABLE `il_passwordresets` (
  `pr_id` int(11) NOT NULL,
  `pr_useremail` varchar(255) NOT NULL,
  `pr_usertype` enum('Student','Staff','Admin') NOT NULL,
  `pr_token` varchar(255) NOT NULL,
  `pr_dummypwd` varchar(255) DEFAULT NULL,
  `pr_status` enum('Pending','Used','Expired') DEFAULT 'Pending',
  `pr_created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `il_penalty_rates`
--

CREATE TABLE `il_penalty_rates` (
  `penalty_rate_id` int(11) NOT NULL,
  `penalty_purpose` varchar(255) NOT NULL COMMENT 'e.g., Lost Book, Damaged Book, Overdue',
  `penalty_amount` decimal(10,2) NOT NULL,
  `penalty_code` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_penalty_rates`
--

INSERT INTO `il_penalty_rates` (`penalty_rate_id`, `penalty_purpose`, `penalty_amount`, `penalty_code`) VALUES
(1, 'Lost Book', 1000.00, 'PR-LOST'),
(2, 'Damaged Book', 500.00, 'PR-DAMAGE'),
(3, 'Overdue', 50.00, 'PR-OVERDUE');

-- --------------------------------------------------------

--
-- Table structure for table `il_recommendations`
--

CREATE TABLE `il_recommendations` (
  `reco_id` int(11) NOT NULL,
  `reco_book_title` varchar(255) NOT NULL,
  `reco_book_author` varchar(255) NOT NULL,
  `reco_reason` text DEFAULT NULL,
  `reco_by_user_id` int(11) DEFAULT NULL,
  `reco_by_user_type` enum('Student','Staff','Admin') DEFAULT NULL,
  `reco_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reco_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_recommendations`
--

INSERT INTO `il_recommendations` (`reco_id`, `reco_book_title`, `reco_book_author`, `reco_reason`, `reco_by_user_id`, `reco_by_user_type`, `reco_date`, `reco_status`) VALUES
(1, 'Dune', 'Frank Herbert', 'A sci-fi classic that our library needs.', 1, 'Student', '2025-10-30 09:34:11', 'Pending'),
(2, 'The Name of the Wind', 'Patrick Rothfuss', 'Highly requested fantasy book.', 2, 'Student', '2025-10-30 09:34:11', 'Pending'),
(3, 'And Then There Were None', 'Agatha Christie', 'Essential mystery novel.', 1, 'Staff', '2025-10-30 09:34:11', 'Approved'),
(4, 'The Pillars of the Earth', 'Ken Follett', 'Great historical fiction.', 3, 'Student', '2025-10-30 09:34:11', 'Pending'),
(5, 'Steve Jobs', 'Walter Isaacson', 'Popular biography.', 4, 'Student', '2025-10-30 09:34:11', 'Rejected'),
(6, 'Structure and Interpretation of Computer Programs', 'Harold Abelson', 'Foundational CS text.', 1, 'Staff', '2025-10-30 09:34:11', 'Pending'),
(7, 'Thinking, Fast and Slow', 'Daniel Kahneman', 'Important psychology book.', 5, 'Student', '2025-10-30 09:34:11', 'Pending'),
(8, 'The Republic', 'Plato', 'A must-have for philosophy section.', 1, 'Admin', '2025-10-30 09:34:11', 'Approved'),
(9, 'To Kill a Mockingbird', 'Harper Lee', 'A timeless classic.', 1, 'Student', '2025-10-30 09:34:11', 'Pending'),
(10, 'The Waste Land', 'T.S. Eliot', 'Key work of modernist poetry.', 2, 'Student', '2025-10-30 09:34:11', 'Pending'),
(11, 'Gone Girl', 'Gillian Flynn', 'Popular modern thriller.', 1, 'Staff', '2025-10-30 09:34:11', 'Pending'),
(12, 'The Notebook', 'Nicholas Sparks', 'A romance staple.', 3, 'Student', '2025-10-30 09:34:11', 'Approved'),
(13, 'Six of Crows', 'Leigh Bardugo', 'Very popular YA fantasy.', 4, 'Student', '2025-10-30 09:34:11', 'Pending'),
(14, 'Brave New World', 'Aldous Huxley', 'Classic dystopian novel.', 5, 'Student', '2025-10-30 09:34:11', 'Pending'),
(15, 'The 7 Habits of Highly Effective People', 'Stephen R. Covey', 'A self-help classic.', 1, 'Admin', '2025-10-30 09:34:11', 'Rejected'),
(16, 'The Intelligent Investor', 'Benjamin Graham', 'Essential for finance students.', 1, 'Staff', '2025-10-30 09:34:11', 'Pending'),
(17, 'Why We Sleep', 'Matthew Walker', 'Important health book.', 2, 'Student', '2025-10-30 09:34:11', 'Pending'),
(18, 'A Walk in the Woods', 'Bill Bryson', 'Humorous travel literature.', 3, 'Student', '2025-10-30 09:34:11', 'Pending'),
(19, 'The Joy of Cooking', 'Irma S. Rombauer', 'A comprehensive cookbook.', 1, 'Staff', '2025-10-30 09:34:11', 'Approved'),
(20, 'Ways of Seeing', 'John Berger', 'Critical text for art students.', 4, 'Student', '2025-10-30 09:34:11', 'Pending'),
(21, 'In Cold Blood', 'Truman Capote', 'A foundational true crime book.', 5, 'Student', '2025-10-30 09:34:11', 'Pending'),
(22, 'Frankenstein', 'Mary Shelley', 'Classic horror that we are missing.', 1, 'Student', '2025-10-30 09:34:11', 'Pending'),
(23, 'Watchmen', 'Alan Moore', 'A landmark graphic novel.', 2, 'Student', '2025-10-30 09:34:11', 'Approved'),
(24, 'The Glass Castle', 'Jeannette Walls', 'A very popular and inspiring memoir.', 1, 'Staff', '2025-10-30 09:34:11', 'Pending'),
(25, 'A Brief History of Time', 'Stephen Hawking', 'Makes complex science accessible.', 3, 'Student', '2025-10-30 09:34:11', 'Pending'),
(26, 'Bringing Up Bébé', 'Pamela Druckerman', 'A different perspective on parenting.', 4, 'Student', '2025-10-30 09:34:11', 'Rejected'),
(27, 'Me Talk Pretty One Day', 'David Sedaris', 'A hilarious collection of essays.', 5, 'Student', '2025-10-30 09:34:11', 'Pending'),
(28, 'The Prince', 'Niccolò Machiavelli', 'Essential for political science.', 1, 'Admin', '2025-10-30 09:34:11', 'Approved'),
(29, 'The Life-Changing Magic of Tidying Up', 'Marie Kondo', 'Popular in the hobbies/self-help space.', 1, 'Student', '2025-10-30 09:34:11', 'Pending'),
(30, 'This Is Your Brain on Music', 'Daniel J. Levitin', 'Fascinating read for music lovers.', 2, 'Student', '2025-10-30 09:34:11', 'Pending'),
(31, 'Heartstopper', 'Alice Oseman', 'The best', 1, 'Staff', '2025-10-30 09:42:26', 'Pending'),
(32, 'Heartstopper', 'Alice Oseman', 'Beauty', 1, 'Staff', '2025-10-30 11:05:36', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `il_staffs`
--

CREATE TABLE `il_staffs` (
  `staff_id` int(11) NOT NULL,
  `staff_name` varchar(255) NOT NULL,
  `staff_email` varchar(255) NOT NULL,
  `staff_number` varchar(50) DEFAULT NULL COMMENT 'Unique staff ID/registration number',
  `staff_phone` varchar(20) DEFAULT NULL,
  `staff_address` text DEFAULT NULL,
  `staff_password` varchar(255) NOT NULL,
  `staff_role` varchar(50) DEFAULT 'Librarian',
  `staff_account_status` enum('Active','Inactive') DEFAULT 'Active',
  `staff_bio` text DEFAULT NULL,
  `login_token` varchar(255) DEFAULT NULL,
  `staff_created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_staffs`
--

INSERT INTO `il_staffs` (`staff_id`, `staff_name`, `staff_email`, `staff_number`, `staff_phone`, `staff_address`, `staff_password`, `staff_role`, `staff_account_status`, `staff_bio`, `login_token`, `staff_created_at`) VALUES
(1, 'Juan Dela Cruz', 'jdcruz@plm.edu.ph', 'STAFF001', '0712345678', '1968 Tayuman, Manila', 'staff', 'Librarian', 'Active', 'Bio of Juan Dela Cruz', NULL, '2025-10-30 09:34:10');

-- --------------------------------------------------------

--
-- Table structure for table `il_staff_password_resets`
--

CREATE TABLE `il_staff_password_resets` (
  `reset_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `new_password` varchar(255) NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_staff_password_resets`
--

INSERT INTO `il_staff_password_resets` (`reset_id`, `staff_id`, `new_password`, `request_date`, `status`) VALUES
(1, 1, 'staff', '2025-10-30 10:56:17', 'Approved'),
(2, 1, 'staff', '2025-10-30 11:51:13', 'Approved');

-- --------------------------------------------------------

--
-- Table structure for table `il_students`
--

CREATE TABLE `il_students` (
  `student_id` int(11) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_number` varchar(50) NOT NULL COMMENT 'Unique student ID/registration number',
  `student_phone` varchar(20) DEFAULT NULL,
  `student_address` text DEFAULT NULL,
  `student_password` varchar(255) NOT NULL,
  `student_gender` enum('Male','Female','Other') DEFAULT NULL,
  `student_bio` text DEFAULT NULL,
  `student_profile_picture` varchar(255) DEFAULT NULL,
  `student_account_status` enum('Active','Inactive') DEFAULT 'Active',
  `student_registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `student_last_login` timestamp NULL DEFAULT NULL,
  `login_token` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_students`
--

INSERT INTO `il_students` (`student_id`, `student_name`, `student_email`, `student_number`, `student_phone`, `student_address`, `student_password`, `student_gender`, `student_bio`, `student_profile_picture`, `student_account_status`, `student_registration_date`, `student_last_login`, `login_token`) VALUES
(1, 'Cardo Dalisay', 'cdalisay@plm.edu.ph', '202410401', '0712345678', '192C Cornelia St. T.Swift', '$2y$10$kaPMrry3e6vsczuTTKDpP..7LlHyQmX5nOGaHRoi9WD/Br6ruliKm', 'Female', 'Im so ganda', '/GitHub/ACCLATAN/uploads/profile_pictures/student_1_1761822126.png', 'Active', '2025-10-30 09:34:10', NULL, NULL),
(2, 'Kcideneb Oba-gam', 'kobagam@plm.edu.ph', '202410301', '0723456789', 'Bambang St. Manila', 'student', 'Male', NULL, NULL, 'Active', '2025-10-30 09:34:10', NULL, NULL),
(3, 'Victor Wembanyama', 'vwembanyama@plm.edu.ph', '201895134', '0734567890', 'Janlang, Quezon City', 'student', 'Female', NULL, NULL, 'Pending', '2025-10-30 09:34:10', NULL, NULL),
(4, 'Post Malone', 'pmalone@plm.edu.ph', '202095205', '0745678901', '114B Pandacan, Manila', 'student', 'Male', NULL, NULL, 'Active', '2025-10-30 09:34:10', NULL, NULL),
(5, 'Bulak Bol', 'bbol@plm.edu.ph', '202495618', '0756789012', 'Africa', 'student', 'Male', NULL, NULL, 'Suspended', '2025-10-30 09:34:10', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `il_student_password_resets`
--

CREATE TABLE `il_student_password_resets` (
  `reset_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `new_password` varchar(255) NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `il_student_password_resets`
--

INSERT INTO `il_student_password_resets` (`reset_id`, `student_id`, `new_password`, `request_date`, `status`) VALUES
(1, 1, 'student', '2025-10-30 10:55:41', 'Approved');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `il_admins`
--
ALTER TABLE `il_admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_email` (`admin_email`),
  ADD UNIQUE KEY `admin_number` (`admin_number`);

--
-- Indexes for table `il_books`
--
ALTER TABLE `il_books`
  ADD PRIMARY KEY (`book_id`),
  ADD UNIQUE KEY `book_isbn` (`book_isbn`),
  ADD KEY `book_category_id` (`book_category_id`);

--
-- Indexes for table `il_book_category`
--
ALTER TABLE `il_book_category`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_code` (`category_code`);

--
-- Indexes for table `il_operations`
--
ALTER TABLE `il_operations`
  ADD PRIMARY KEY (`operation_id`),
  ADD UNIQUE KEY `operation_number` (`operation_number`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `il_passwordresets`
--
ALTER TABLE `il_passwordresets`
  ADD PRIMARY KEY (`pr_id`),
  ADD UNIQUE KEY `pr_token` (`pr_token`);

--
-- Indexes for table `il_penalty_rates`
--
ALTER TABLE `il_penalty_rates`
  ADD PRIMARY KEY (`penalty_rate_id`),
  ADD UNIQUE KEY `penalty_code` (`penalty_code`);

--
-- Indexes for table `il_recommendations`
--
ALTER TABLE `il_recommendations`
  ADD PRIMARY KEY (`reco_id`);

--
-- Indexes for table `il_staffs`
--
ALTER TABLE `il_staffs`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `staff_email` (`staff_email`),
  ADD UNIQUE KEY `staff_number` (`staff_number`);

--
-- Indexes for table `il_staff_password_resets`
--
ALTER TABLE `il_staff_password_resets`
  ADD PRIMARY KEY (`reset_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `il_students`
--
ALTER TABLE `il_students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `student_email` (`student_email`),
  ADD UNIQUE KEY `student_number` (`student_number`);

--
-- Indexes for table `il_student_password_resets`
--
ALTER TABLE `il_student_password_resets`
  ADD PRIMARY KEY (`reset_id`),
  ADD KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `il_admins`
--
ALTER TABLE `il_admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `il_books`
--
ALTER TABLE `il_books`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `il_book_category`
--
ALTER TABLE `il_book_category`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `il_operations`
--
ALTER TABLE `il_operations`
  MODIFY `operation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `il_passwordresets`
--
ALTER TABLE `il_passwordresets`
  MODIFY `pr_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `il_penalty_rates`
--
ALTER TABLE `il_penalty_rates`
  MODIFY `penalty_rate_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `il_recommendations`
--
ALTER TABLE `il_recommendations`
  MODIFY `reco_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `il_staffs`
--
ALTER TABLE `il_staffs`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `il_staff_password_resets`
--
ALTER TABLE `il_staff_password_resets`
  MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `il_students`
--
ALTER TABLE `il_students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `il_student_password_resets`
--
ALTER TABLE `il_student_password_resets`
  MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `il_books`
--
ALTER TABLE `il_books`
  ADD CONSTRAINT `iL_Books_ibfk_1` FOREIGN KEY (`book_category_id`) REFERENCES `il_book_category` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `il_operations`
--
ALTER TABLE `il_operations`
  ADD CONSTRAINT `iL_Operations_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `il_books` (`book_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;