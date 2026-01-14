-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 03, 2026 at 12:41 AM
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
-- Database: `coursesuggestion`
--

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `Course_Code` varchar(6) NOT NULL,
  `Department` text NOT NULL,
  `Difficulty` decimal(2,1) NOT NULL DEFAULT 3.0,
  `Count` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`Course_Code`, `Department`, `Difficulty`, `Count`) VALUES
('CSE110', 'Computer Science', 1.0, 2),
('CSE111', 'Computer Science', 1.5, 2),
('CSE220', 'Computer Science', 5.0, 1),
('CSE221', 'Computer Science', 5.0, 1),
('CSE230', 'Computer Science', 2.0, 1),
('CSE320', 'Computer Science', 3.0, 1),
('CSE321', 'Computer Science', 3.0, 1),
('CSE330', 'Computer Science', 3.0, 1),
('CSE340', 'Computer Science', 3.0, 1),
('CSE420', 'Computer Science', 3.0, 1),
('CSE421', 'Computer Science', 3.0, 1),
('MAT110', 'Mathematics', 1.5, 2),
('MAT120', 'Mathematics', 2.0, 1),
('MAT210', 'Mathematics', 3.0, 1),
('MAT220', 'Mathematics', 3.0, 1),
('PHY111', 'Physics', 2.0, 1),
('PHY112', 'Physics', 3.0, 1),
('STA201', 'Statistics', 3.0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `donecourse`
--

CREATE TABLE `donecourse` (
  `ID` int(11) NOT NULL,
  `Course_Code` varchar(6) NOT NULL,
  `GPA` decimal(3,2) NOT NULL,
  `Review` int(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donecourse`
--

INSERT INTO `donecourse` (`ID`, `Course_Code`, `GPA`, `Review`) VALUES
(4, 'CSE110', 4.00, 1),
(4, 'CSE111', 4.00, 2),
(4, 'CSE220', 4.00, 5),
(4, 'CSE221', 3.30, 5),
(4, 'CSE230', 4.00, 2),
(4, 'MAT110', 4.00, 1),
(4, 'MAT120', 3.70, 2),
(5, 'CSE110', 4.00, 1),
(5, 'CSE111', 4.00, 1),
(5, 'MAT110', 4.00, 2),
(5, 'PHY111', 3.70, 2);

-- --------------------------------------------------------

--
-- Table structure for table `pre_requisite`
--

CREATE TABLE `pre_requisite` (
  `Course_Code` varchar(6) NOT NULL,
  `Pre_Req` varchar(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pre_requisite`
--

INSERT INTO `pre_requisite` (`Course_Code`, `Pre_Req`) VALUES
('CSE111', 'CSE110'),
('CSE220', 'CSE111'),
('CSE221', 'CSE220'),
('CSE230', 'CSE220'),
('CSE320', 'CSE220'),
('CSE321', 'CSE220'),
('CSE330', 'CSE230'),
('CSE340', 'CSE230'),
('CSE420', 'CSE321'),
('CSE420', 'CSE330'),
('CSE420', 'CSE340'),
('MAT120', 'MAT110'),
('MAT210', 'MAT120'),
('MAT220', 'MAT120'),
('PHY112', 'PHY111'),
('STA201', 'MAT110');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `ID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `CGPA` decimal(3,2) DEFAULT NULL,
  `Enrolled Semester` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`ID`, `StudentID`, `CGPA`, `Enrolled Semester`) VALUES
(4, 23301191, 3.86, 'Summer23'),
(5, 23201482, 3.93, 'Fall23');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `ID` int(11) NOT NULL,
  `Name` varchar(80) NOT NULL,
  `Password` varchar(32) NOT NULL,
  `Email` varchar(80) NOT NULL,
  `Super User` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`ID`, `Name`, `Password`, `Email`, `Super User`) VALUES
(4, 'Hridita', 'e10adc3949ba59abbe56e057f20f883e', 'sanjana.tahsin@g.bracu.ac.bd', 0),
(5, 'Maroof', 'e10adc3949ba59abbe56e057f20f883e', 'maroof.abdullah@g.bracu.ac.bd', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`Course_Code`);

--
-- Indexes for table `donecourse`
--
ALTER TABLE `donecourse`
  ADD PRIMARY KEY (`ID`,`Course_Code`);

--
-- Indexes for table `pre_requisite`
--
ALTER TABLE `pre_requisite`
  ADD PRIMARY KEY (`Course_Code`,`Pre_Req`),
  ADD KEY `fk_id4` (`Pre_Req`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `StudentID` (`StudentID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `donecourse`
--
ALTER TABLE `donecourse`
  ADD CONSTRAINT `fk_id2` FOREIGN KEY (`ID`) REFERENCES `user` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pre_requisite`
--
ALTER TABLE `pre_requisite`
  ADD CONSTRAINT `fk_id3` FOREIGN KEY (`Course_Code`) REFERENCES `courses` (`Course_Code`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_id4` FOREIGN KEY (`Pre_Req`) REFERENCES `courses` (`Course_Code`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `fk_id` FOREIGN KEY (`ID`) REFERENCES `user` (`ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
