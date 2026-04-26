
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

USE `irms`;
DROP TABLE IF EXISTS `assessment_criterion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_criterion` (
  `code` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Criterion code C1..C8',
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Criterion description',
  `weight` decimal(5,2) NOT NULL COMMENT 'Weight percentage',
  `sort_order` tinyint NOT NULL COMMENT 'Display order',
  PRIMARY KEY (`code`),
  CONSTRAINT `chk_weight_range` CHECK (((`weight` > 0) and (`weight` <= 100)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Fixed 8 assessment criteria with weights';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assessment_criterion` WRITE;
/*!40000 ALTER TABLE `assessment_criterion` DISABLE KEYS */;
INSERT INTO `assessment_criterion` (`code`, `name`, `weight`, `sort_order`) VALUES ('C1','Undertaking Tasks/Projects',10.00,1),('C2','Health and Safety Requirements at the Workplace',10.00,2),('C3','Connectivity and Use of Theoretical Knowledge',10.00,3),('C4','Presentation of the Report as a Written Document',15.00,4),('C5','Clarity of Language and Illustration',10.00,5),('C6','Lifelong Learning Activities',15.00,6),('C7','Project Management',15.00,7),('C8','Time Management',15.00,8);
/*!40000 ALTER TABLE `assessment_criterion` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assessment_result`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_result` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'Auto-increment PK',
  `internship_id` int unsigned NOT NULL COMMENT 'FK to internship',
  `criterion_code` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'FK to assessment_criterion',
  `score` decimal(5,2) NOT NULL COMMENT 'Score 0.00-100.00',
  `comment` text COLLATE utf8mb4_unicode_ci COMMENT 'Assessor comment',
  `assessed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last assessment time',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_result_internship_criterion` (`internship_id`,`criterion_code`),
  KEY `idx_result_internship` (`internship_id`),
  KEY `idx_result_criterion` (`criterion_code`),
  CONSTRAINT `fk_result_criterion` FOREIGN KEY (`criterion_code`) REFERENCES `assessment_criterion` (`code`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_result_internship` FOREIGN KEY (`internship_id`) REFERENCES `internship` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_score_range` CHECK (((`score` >= 0) and (`score` <= 100)))
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Per-criterion score for an internship';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assessment_result` WRITE;
/*!40000 ALTER TABLE `assessment_result` DISABLE KEYS */;
INSERT INTO `assessment_result` (`id`, `internship_id`, `criterion_code`, `score`, `comment`, `assessed_at`) VALUES (1,1,'C1',85.00,'Completed all assigned tasks on time.','2026-04-25 00:43:53'),(2,1,'C2',90.00,'Excellent attention to workplace safety.','2026-04-25 00:43:53'),(3,1,'C3',78.00,'Good application of OOP concepts.','2026-04-25 00:43:53'),(4,1,'C4',82.00,'Well-structured written report.','2026-04-25 00:43:53'),(5,1,'C5',80.00,'Clear diagrams and language.','2026-04-25 00:43:53'),(6,1,'C6',88.00,'Actively attended workshops.','2026-04-25 00:43:53'),(7,1,'C7',84.00,'Solid project planning skills.','2026-04-25 00:43:53'),(8,1,'C8',86.00,'Strong time management.','2026-04-25 00:43:53'),(9,2,'C1',72.00,'Met most deliverables.','2026-04-25 00:43:53'),(10,2,'C2',80.00,'Followed safety protocols.','2026-04-25 00:43:53'),(11,2,'C3',70.00,'Adequate use of theory.','2026-04-25 00:43:53'),(12,2,'C4',75.00,'Report acceptable but could be clearer.','2026-04-25 00:43:53'),(13,2,'C5',73.00,'Language clear; figures basic.','2026-04-25 00:43:53'),(14,2,'C6',78.00,'Self-learning shown.','2026-04-25 00:43:53'),(15,2,'C7',70.00,'Acceptable PM skills.','2026-04-25 00:43:53'),(16,2,'C8',74.00,'Reasonable time management.','2026-04-25 00:43:53'),(17,5,'C1',75.00,'Solid execution','2026-04-25 00:48:01'),(18,5,'C2',80.00,NULL,'2026-04-25 00:48:01'),(19,5,'C3',85.00,NULL,'2026-04-25 00:48:01'),(20,5,'C4',70.00,NULL,'2026-04-25 00:48:01'),(21,5,'C5',82.00,NULL,'2026-04-25 00:48:01'),(22,5,'C6',88.00,NULL,'2026-04-25 00:48:01'),(23,5,'C7',76.00,NULL,'2026-04-25 00:48:01'),(24,5,'C8',90.00,NULL,'2026-04-25 00:48:01');
/*!40000 ALTER TABLE `assessment_result` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'Auto-increment PK',
  `user_id` int unsigned DEFAULT NULL COMMENT 'FK to user, NULL if deleted',
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Username snapshot at action time',
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Action e.g. student.create',
  `target_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Target entity e.g. student',
  `target_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Target ID e.g. 20231001',
  `details` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Short human description',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IPv4 or IPv6 address',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Action timestamp',
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_created` (`created_at`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Append-only audit trail for admin actions';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
INSERT INTO `audit_log` (`id`, `user_id`, `username`, `action`, `target_type`, `target_id`, `details`, `ip_address`, `created_at`) VALUES (1,2,'lect01','logout','user','2','Signed out','::1','2026-04-25 00:59:04'),(2,1,'admin','login.success','user','1','Signed in','::1','2026-04-25 00:59:14'),(3,1,'admin','student.import_csv','student',NULL,'Imported 3, skipped 0, errors 0','::1','2026-04-25 01:00:33'),(4,1,'admin','login.success','user','1','Signed in','::1','2026-04-25 03:49:17'),(5,1,'admin','student.import_csv','student',NULL,'Imported 1, skipped 0, errors 0','::1','2026-04-25 03:49:43'),(6,1,'admin','login.success','user','1','Signed in','::1','2026-04-25 04:45:27'),(7,1,'admin','student.import_csv','student',NULL,'Imported 1, skipped 1, errors 0','::1','2026-04-25 04:45:28');
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `internship`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `internship` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'Auto-increment PK',
  `student_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'FK to student',
  `assessor_id` int unsigned NOT NULL COMMENT 'FK to user (assessor)',
  `company_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Internship company',
  `position` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Job title / role',
  `start_date` date DEFAULT NULL COMMENT 'Internship start date',
  `end_date` date DEFAULT NULL COMMENT 'Internship end date',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation time',
  PRIMARY KEY (`id`),
  KEY `idx_internship_student` (`student_id`),
  KEY `idx_internship_assessor` (`assessor_id`),
  CONSTRAINT `fk_internship_assessor` FOREIGN KEY (`assessor_id`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_internship_student` FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_internship_dates` CHECK (((`end_date` is null) or (`start_date` is null) or (`end_date` >= `start_date`)))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Internship assignment between student and assessor';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `internship` WRITE;
/*!40000 ALTER TABLE `internship` DISABLE KEYS */;
INSERT INTO `internship` (`id`, `student_id`, `assessor_id`, `company_name`, `position`, `start_date`, `end_date`, `created_at`) VALUES (1,'20231001',2,'Tech Innovate Sdn Bhd','Frontend Intern','2026-01-06','2026-04-30','2026-04-25 00:43:53'),(2,'20231002',2,'CodeWorks Asia','Backend Intern','2026-01-06','2026-04-30','2026-04-25 00:43:53'),(3,'20231003',3,'DataSphere','Data Analyst Intern','2026-01-06','2026-04-30','2026-04-25 00:43:53'),(4,'20231004',3,'CloudNova','DevOps Intern','2026-01-06','2026-04-30','2026-04-25 00:43:53'),(5,'20231005',2,'AppForge','Mobile Dev Intern','2026-01-06','2026-04-30','2026-04-25 00:43:53');
/*!40000 ALTER TABLE `internship` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student` (
  `student_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Student ID e.g. 20231234',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Student name',
  `programme` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Academic programme',
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contact email',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation time',
  PRIMARY KEY (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student profile';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `student` WRITE;
/*!40000 ALTER TABLE `student` DISABLE KEYS */;
INSERT INTO `student` (`student_id`, `name`, `programme`, `email`, `created_at`) VALUES ('20231001','Wong Mei Ling','BSc Computer Science','wml@stu.edu','2026-04-25 00:43:53'),('20231002','Ahmad bin Hassan','BSc Software Engineering','abh@stu.edu','2026-04-25 00:43:53'),('20231003','Chen Wei','BSc Information Systems','cw@stu.edu','2026-04-25 00:43:53'),('20231004','Siti Nurhaliza','BSc Computer Science','sn@stu.edu','2026-04-25 00:43:53'),('20231005','Raj Kumar','BSc Software Engineering','rk@stu.edu','2026-04-25 00:43:53'),('20231006','Lim Hui Ying','BSc Data Science','lim@uni.edu','2026-04-25 01:00:33'),('20231007','Tan Wei Ming','BSc Software Engineering','tan@uni.edu','2026-04-25 01:00:33'),('20231008','Kavitha Devi','BSc Computer Science',NULL,'2026-04-25 01:00:33'),('20231009','Goh Kai Lin','BSc Information Systems','goh@uni.edu','2026-04-25 04:45:28'),('20231010','Vincent Ooi','BSc Computer Science','vincent@uni.edu','2026-04-25 03:49:43');
/*!40000 ALTER TABLE `student` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'Auto-increment PK',
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Login username',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'BCrypt hash',
  `role` enum('admin','assessor') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'admin or assessor',
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Display name',
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contact email',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Registration time',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Unified login table for admin and assessor';
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user` WRITE;
/*!40000 ALTER TABLE `user` DISABLE KEYS */;
INSERT INTO `user` (`id`, `username`, `password_hash`, `role`, `full_name`, `email`, `created_at`) VALUES (1,'admin','$2y$10$LmYMVbQSBn5EczHg6Pxg8eV9zPMBYyCORP0wU2qHSp9otGmX44qWW','admin','System Admin','admin@uni.edu','2026-04-25 00:43:37'),(2,'lect01','$2y$10$HR4vrifWpZpVvgwVeA7pPOklte18g5RmNuATrAqhHB6CRsyCYrh1y','assessor','Dr. Alice Tan','alice@uni.edu','2026-04-25 00:43:37'),(3,'lect02','$2y$10$HR4vrifWpZpVvgwVeA7pPOklte18g5RmNuATrAqhHB6CRsyCYrh1y','assessor','Dr. Bob Lee','bob@uni.edu','2026-04-25 00:43:37');
/*!40000 ALTER TABLE `user` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `v_internship_total`;
/*!50001 DROP VIEW IF EXISTS `v_internship_total`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_internship_total` AS SELECT
 1 AS `internship_id`,
  1 AS `student_id`,
  1 AS `assessor_id`,
  1 AS `graded_count`,
  1 AS `final_score` */;
SET character_set_client = @saved_cs_client;

USE `irms`;
/*!50001 DROP VIEW IF EXISTS `v_internship_total`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = gbk */;
/*!50001 SET character_set_results     = gbk */;
/*!50001 SET collation_connection      = gbk_chinese_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_internship_total` AS select `i`.`id` AS `internship_id`,`i`.`student_id` AS `student_id`,`i`.`assessor_id` AS `assessor_id`,count(`r`.`id`) AS `graded_count`,(case when (count(`r`.`id`) = 8) then round((sum((`r`.`score` * `c`.`weight`)) / 100),2) else NULL end) AS `final_score` from ((`internship` `i` left join `assessment_result` `r` on((`r`.`internship_id` = `i`.`id`))) left join `assessment_criterion` `c` on((`c`.`code` = `r`.`criterion_code`))) group by `i`.`id`,`i`.`student_id`,`i`.`assessor_id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

