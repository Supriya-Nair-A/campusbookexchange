DROP TABLE IF EXISTS `books`;

CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_code` varchar(20) NOT NULL,
  `title` varchar(150) NOT NULL,
  `author` varchar(100) NOT NULL,
  `department` varchar(50) NOT NULL,
  `price` decimal(7,2) NOT NULL,
  `seller_name` varchar(100) NOT NULL,
  `contact_phone` varchar(20) NOT NULL,
  `passcode` varchar(50) NOT NULL DEFAULT '1234',
  `status` enum('AVAILABLE','SOLD','RECEIVED') DEFAULT 'AVAILABLE',
  `listing_type` enum('SELL','REQUEST') NOT NULL DEFAULT 'SELL',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `book_code` (`book_code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `books` WRITE;
INSERT INTO `books` (`id`, `book_code`, `title`, `author`, `department`, `price`, `seller_name`, `contact_phone`, `passcode`, `status`, `listing_type`, `created_at`) VALUES
(1,'CS101-01','Introduction to Algorithms','Cormen et al.','Computer Science',650.00,'Supriya N','9876543210','1234','AVAILABLE','SELL','2026-10-24 14:55:12'),
(2,'EC201-04','Signals and Systems','Alan V. Oppenheim','Electronics',420.00,'Arjun K','9876501234','1234','SOLD','SELL','2026-10-24 14:55:12'),
(3,'ME301-02','Thermodynamics: An Engineering Approach','Yunus Cengel','Mechanical',550.00,'Rahul V','9876512345','1234','AVAILABLE','SELL','2026-10-24 14:55:12'),
(4,'BK-2547','Web technology','Bhupesh','Computer Science',250.00,'Supriya Nair A','8578690541','1234','AVAILABLE','SELL','2026-10-24 15:30:04');
UNLOCK TABLES;
