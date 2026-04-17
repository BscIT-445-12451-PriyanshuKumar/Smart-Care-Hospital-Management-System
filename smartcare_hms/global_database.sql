-- ============================================================
--  GLOBAL HOSPITAL — DATABASE: global
--  Import karo: phpMyAdmin → New → global → Import → global_database.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


CREATE DATABASE IF NOT EXISTS `global`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `global`;

-- ============================================================
-- TABLE 1: users
-- ============================================================
CREATE TABLE `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `full_name`  VARCHAR(100) NOT NULL,
  `role`       ENUM('admin','doctor','receptionist') NOT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `phone`      VARCHAR(15)  DEFAULT NULL,
  `status`     ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` VALUES
(1,'admin',   'admin123', 'Admin User',      'admin',         'admin@global.com', '9999999999','active',NOW()),
(2,'doctor',  'doctor123','Dr. Arjun Verma', 'doctor',        'arjun@global.com', '9876543200','active',NOW()),
(3,'drmeena', 'doctor123','Dr. Meena Patel', 'doctor',        'meena@global.com', '9876543201','active',NOW()),
(4,'drravi',  'doctor123','Dr. Ravi Sharma', 'doctor',        'ravi@global.com',  '9876543203','active',NOW()),
(5,'drsunita','doctor123','Dr. Sunita Rao',  'doctor',        'sunita@global.com','9876543204','active',NOW()),
(6,'drkiran', 'doctor123','Dr. Kiran Das',   'doctor',        'kiran@global.com', '9876543207','active',NOW()),
(7,'recep',   'recep123', 'Neha Gupta',       'receptionist',  'neha@global.com',  '9876543202','active',NOW());

-- ============================================================
-- TABLE 2: doctors
-- ============================================================
CREATE TABLE `doctors` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`        INT DEFAULT NULL,
  `doctor_id`      VARCHAR(10)  NOT NULL UNIQUE,
  `full_name`      VARCHAR(100) NOT NULL,
  `specialization` VARCHAR(100) DEFAULT NULL,
  `qualification`  VARCHAR(200) DEFAULT NULL,
  `department`     VARCHAR(100) DEFAULT NULL,
  `schedule`       VARCHAR(200) DEFAULT NULL,
  `phone`          VARCHAR(15)  DEFAULT NULL,
  `email`          VARCHAR(100) DEFAULT NULL,
  `status`         ENUM('active','on_leave','inactive') DEFAULT 'active',
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `doctors` VALUES
(1,2,'D001','Dr. Arjun Verma', 'Cardiologist',       'MBBS, MD, DM Cardiology',   'Cardiology', 'Mon-Sat 9AM-5PM', '9876543200','arjun@global.com', 'active',  NOW()),
(2,3,'D002','Dr. Meena Patel', 'Gynecologist',       'MBBS, MS Gynecology',       'Gynecology', 'Mon-Fri 10AM-4PM','9876543201','meena@global.com', 'active',  NOW()),
(3,4,'D003','Dr. Ravi Sharma', 'Orthopedic Surgeon', 'MBBS, MS Orthopedics',      'Orthopedics','Tue-Sun 8AM-2PM', '9876543203','ravi@global.com',  'active',  NOW()),
(4,5,'D004','Dr. Sunita Rao',  'Pediatrician',       'MBBS, MD Pediatrics',       'Pediatrics', 'Mon-Sat 9AM-3PM', '9876543204','sunita@global.com','on_leave',NOW()),
(5,NULL,'D005','Dr. Anil Bose','Neurologist',        'MBBS, DM Neurology',        'Neurology',  'Mon-Fri 11AM-5PM','9876543205','anil@global.com',  'active',  NOW()),
(6,6,'D006','Dr. Kiran Das',   'General Physician',  'MBBS, MD General Medicine', 'General',    'Mon-Sat 8AM-6PM', '9876543207','kiran@global.com', 'active',  NOW());

-- ============================================================
-- TABLE 3: patients
-- ============================================================
CREATE TABLE `patients` (
  `id`                INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id`        VARCHAR(10)  NOT NULL UNIQUE,
  `first_name`        VARCHAR(50)  NOT NULL,
  `last_name`         VARCHAR(50)  DEFAULT NULL,
  `dob`               DATE         DEFAULT NULL,
  `gender`            ENUM('male','female','other') DEFAULT NULL,
  `blood_group`       VARCHAR(5)   DEFAULT NULL,
  `phone`             VARCHAR(15)  NOT NULL,
  `email`             VARCHAR(100) DEFAULT NULL,
  `emergency_contact` VARCHAR(15)  DEFAULT NULL,
  `insurance_no`      VARCHAR(50)  DEFAULT NULL,
  `address`           TEXT,
  `department`        VARCHAR(100) DEFAULT 'General',
  `assigned_doctor`   INT          DEFAULT NULL,
  `referred_by`       VARCHAR(100) DEFAULT NULL,
  `status`            ENUM('OPD','IPD','Admitted','Discharged','Critical','Emergency') DEFAULT 'OPD',
  `registered_by`     INT          DEFAULT NULL,
  `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`assigned_doctor`) REFERENCES `doctors`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`registered_by`)   REFERENCES `users`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `patients` (`patient_id`,`first_name`,`last_name`,`dob`,`gender`,`blood_group`,`phone`,`email`,`department`,`assigned_doctor`,`status`) VALUES
('P001','Rahul',  'Sharma','1991-06-15','male',  'B+', '9811111111','rahul@mail.com', 'Cardiology', 1,'Admitted'),
('P002','Priya',  'Singh', '1998-03-22','female','O+', '9822222222','priya@mail.com', 'Gynecology', 2,'OPD'),
('P003','Amit',   'Kumar', '1974-11-10','male',  'A+', '9833333333','amit@mail.com',  'Orthopedics',3,'Discharged'),
('P004','Sunita', 'Devi',  '1982-07-05','female','AB+','9844444444','sunita@mail.com','Neurology',  5,'Admitted'),
('P005','Vikram', 'Rao',   '1966-01-30','male',  'O-', '9855555555','vikram@mail.com','Cardiology', 1,'Critical'),
('P006','Deepak', 'Jha',   '1990-09-18','male',  'B-', '9866666666',NULL,             'General',    6,'OPD'),
('P007','Anjali', 'Mishra','2001-04-12','female','A-', '9877777777',NULL,             'Gynecology', 2,'OPD'),
('P008','Suresh', 'Yadav', '1959-12-01','male',  'A+', '9888888888',NULL,             'Orthopedics',3,'IPD'),
('P009','Kavya',  'Nair',  '2005-08-14','female','B+', '9899999999',NULL,             'Pediatrics', 4,'OPD'),
('P010','Ramesh', 'Gupta', '1978-03-25','male',  'O+', '9900000000',NULL,             'Neurology',  5,'OPD');

-- ============================================================
-- TABLE 4: patient_accounts  (patient login)
-- ============================================================
CREATE TABLE `patient_accounts` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id` INT          NOT NULL UNIQUE,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `status`     ENUM('active','inactive') DEFAULT 'active',
  `last_login` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `patient_accounts` (`patient_id`,`username`,`password`) VALUES
(1, 'rahul.sharma', 'patient123'),
(2, 'priya.singh',  'patient123'),
(3, 'amit.kumar',   'patient123'),
(4, 'sunita.devi',  'patient123'),
(5, 'vikram.rao',   'patient123'),
(6, 'deepak.jha',   'patient123'),
(7, 'anjali.mishra','patient123'),
(8, 'suresh.yadav', 'patient123'),
(9, 'kavya.nair',   'patient123'),
(10,'ramesh.gupta', 'patient123');

-- ============================================================
-- TABLE 5: appointments
-- ============================================================
CREATE TABLE `appointments` (
  `id`               INT AUTO_INCREMENT PRIMARY KEY,
  `appointment_id`   VARCHAR(10) NOT NULL UNIQUE,
  `patient_id`       INT NOT NULL,
  `doctor_id`        INT NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `type`             ENUM('OPD','Follow-up','Emergency','Consultation','IPD') DEFAULT 'OPD',
  `department`       VARCHAR(100) DEFAULT NULL,
  `complaint`        TEXT,
  `status`           ENUM('Pending','Confirmed','Waiting','In Progress','Completed','Cancelled') DEFAULT 'Pending',
  `booked_by`        INT  DEFAULT NULL,
  `token_no`         INT  DEFAULT NULL,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`booked_by`)  REFERENCES `users`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `appointments` (`appointment_id`,`patient_id`,`doctor_id`,`appointment_date`,`appointment_time`,`type`,`department`,`complaint`,`status`,`token_no`) VALUES
('A001',1,1,CURDATE(),                          '09:00:00','OPD',         'Cardiology', 'Chest pain and breathlessness', 'Completed',1),
('A002',2,2,CURDATE(),                          '10:30:00','Follow-up',   'Gynecology', 'Routine follow-up',             'Waiting',  2),
('A003',3,3,CURDATE(),                          '11:00:00','Consultation','Orthopedics','Knee pain since 2 weeks',       'Completed',3),
('A004',6,6,CURDATE(),                          '09:30:00','OPD',         'General',    'Fever and cold',                'Confirmed',4),
('A005',7,2,CURDATE(),                          '14:00:00','OPD',         'Gynecology', 'Regular checkup',               'Pending',  5),
('A006',5,1,DATE_ADD(CURDATE(),INTERVAL 1 DAY), '10:00:00','Emergency',   'Cardiology', 'Sudden chest pain',             'Confirmed',1),
('A007',8,3,DATE_ADD(CURDATE(),INTERVAL 2 DAY), '09:00:00','Follow-up',   'Orthopedics','Post surgery follow-up',        'Pending',  1),
('A008',1,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY), '09:00:00','OPD',         'Cardiology', 'ECG review',                    'Completed',1),
('A009',2,2,DATE_SUB(CURDATE(),INTERVAL 5 DAY), '11:00:00','Follow-up',   'Gynecology', 'Blood test review',             'Completed',2),
('A010',4,5,DATE_SUB(CURDATE(),INTERVAL 3 DAY), '14:30:00','Consultation','Neurology',  'Headache and dizziness',        'Completed',3);

-- ============================================================
-- TABLE 6: prescriptions
-- ============================================================
CREATE TABLE `prescriptions` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `prescription_id` VARCHAR(10) NOT NULL UNIQUE,
  `patient_id`      INT NOT NULL,
  `doctor_id`       INT NOT NULL,
  `appointment_id`  INT DEFAULT NULL,
  `diagnosis`       TEXT,
  `medicines`       TEXT,
  `instructions`    TEXT,
  `next_visit`      DATE DEFAULT NULL,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`)     REFERENCES `patients`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`)      REFERENCES `doctors`(`id`)      ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `prescriptions` (`prescription_id`,`patient_id`,`doctor_id`,`appointment_id`,`diagnosis`,`medicines`,`instructions`,`next_visit`) VALUES
('RX001',1,1,1,'Hypertension Stage 2',
 'Amlodipine 5mg    - 1-0-1 x 30 days\nMetoprolol 25mg   - 1-0-1 x 30 days\nAspirin 75mg      - 0-0-1 x 30 days',
 'Low salt diet. No stress. Walk 30 min daily.',DATE_ADD(CURDATE(),INTERVAL 30 DAY)),
('RX002',2,2,2,'Iron Deficiency Anaemia',
 'Ferrous Sulfate 150mg - 1-0-1 x 30 days\nFolic Acid 5mg        - 1-0-0 x 30 days\nVitamin C 500mg       - 0-0-1 x 30 days',
 'Take iron with orange juice. Avoid tea with meals.',DATE_ADD(CURDATE(),INTERVAL 30 DAY)),
('RX003',3,3,3,'Osteoarthritis Right Knee Grade 2',
 'Diclofenac 50mg   - 1-0-1 x 7 days\nPantoprazole 40mg - 1-0-0 x 7 days\nCalcium + D3      - 0-0-1 x 60 days',
 'Avoid squatting. Strengthening exercises. Hot fomentation twice daily.',DATE_ADD(CURDATE(),INTERVAL 14 DAY)),
('RX004',6,6,4,'Viral Upper Respiratory Infection',
 'Paracetamol 500mg  - 1-1-1 x 5 days\nCetirizine 10mg    - 0-0-1 x 5 days\nAmbroxol 30mg Syrup - 2 tsp x 3 times x 5 days',
 'Rest. Drink warm fluids. Steam inhalation twice daily.',DATE_ADD(CURDATE(),INTERVAL 5 DAY)),
('RX005',4,5,10,'Migraine with Aura',
 'Sumatriptan 50mg   - As needed max 2/day\nAmitriptyline 10mg - 0-0-1 x 30 days\nMetoclopramide 10mg - 1-0-1 x 5 days',
 'Avoid bright lights. Sleep regularly. Keep headache diary.',DATE_ADD(CURDATE(),INTERVAL 30 DAY));

-- ============================================================
-- TABLE 7: lab_reports
-- ============================================================
CREATE TABLE `lab_reports` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `report_id`   VARCHAR(10)  NOT NULL UNIQUE,
  `patient_id`  INT NOT NULL,
  `doctor_id`   INT NOT NULL,
  `test_name`   VARCHAR(100) NOT NULL,
  `report_date` DATE NOT NULL,
  `result`      TEXT,
  `file_path`   VARCHAR(255) DEFAULT NULL,
  `status`      ENUM('Pending','Done','Cancelled') DEFAULT 'Pending',
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `lab_reports` (`report_id`,`patient_id`,`doctor_id`,`test_name`,`report_date`,`result`,`status`) VALUES
('LAB001',1,1,'Complete Blood Count (CBC)',    CURDATE(),                         'Hb: 13.2, WBC: 8500, Platelets: 2.5L — Normal','Done'),
('LAB002',1,1,'Lipid Profile',                DATE_SUB(CURDATE(),INTERVAL 2 DAY),'Total Chol: 210, LDL: 140 — Borderline high.', 'Done'),
('LAB003',3,3,'X-Ray Right Knee AP/Lateral',  DATE_SUB(CURDATE(),INTERVAL 1 DAY),'Grade 2 OA changes. No fracture seen.',         'Done'),
('LAB004',4,5,'MRI Brain with Contrast',       CURDATE(),                         'Pending radiologist review',                    'Pending'),
('LAB005',5,1,'ECG + 2D Echocardiography',    CURDATE(),                         'EF 45%. Mild LVH. Cardiology review advised.',  'Done'),
('LAB006',2,2,'Serum Iron & TIBC',             DATE_SUB(CURDATE(),INTERVAL 3 DAY),'Serum Iron: 40 Low. TIBC: 420 High.',          'Done'),
('LAB007',8,3,'Post-Op X-Ray Hip',             DATE_SUB(CURDATE(),INTERVAL 5 DAY),'Implant in situ. Healing satisfactory.',        'Done'),
('LAB008',6,6,'Blood Sugar Random',            CURDATE(),                         'Pending',                                       'Pending'),
('LAB009',4,5,'EEG Brain Wave Test',           DATE_SUB(CURDATE(),INTERVAL 1 DAY),'Mild abnormality. Follow-up in 4 weeks.',      'Done'),
('LAB010',1,1,'Kidney Function Test',          DATE_SUB(CURDATE(),INTERVAL 4 DAY),'Creatinine: 1.1, Urea: 28 — Normal.',          'Done');

-- ============================================================
-- TABLE 8: billing
-- ============================================================
CREATE TABLE `billing` (
  `id`               INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_no`       VARCHAR(15)   NOT NULL UNIQUE,
  `patient_id`       INT NOT NULL,
  `appointment_id`   INT DEFAULT NULL,
  `services`         TEXT NOT NULL,
  `amount`           DECIMAL(10,2) NOT NULL,
  `discount`         DECIMAL(10,2) DEFAULT 0,
  `insurance_type`   VARCHAR(50)   DEFAULT 'None',
  `insurance_amount` DECIMAL(10,2) DEFAULT 0,
  `net_amount`       DECIMAL(10,2) DEFAULT NULL,
  `payment_mode`     ENUM('Cash','Card','UPI','Pending','Insurance') DEFAULT 'Cash',
  `status`           ENUM('Paid','Pending','Partial','Cancelled') DEFAULT 'Pending',
  `bill_date`        DATE NOT NULL,
  `created_by`       INT  DEFAULT NULL,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`)     REFERENCES `patients`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`)     REFERENCES `users`(`id`)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `billing` (`invoice_no`,`patient_id`,`appointment_id`,`services`,`amount`,`discount`,`insurance_type`,`insurance_amount`,`net_amount`,`payment_mode`,`status`,`bill_date`) VALUES
('INV-0001',1,1,  'OPD Consultation + ECG',               850.00,  0,  'ESIC',           200.00, 650.00, 'Cash',    'Paid',   DATE_SUB(CURDATE(),INTERVAL 1 DAY)),
('INV-0002',1,8,  'Consultation + Lipid Profile',        1200.00,  0,  'ESIC',           200.00,1000.00, 'UPI',     'Paid',   DATE_SUB(CURDATE(),INTERVAL 7 DAY)),
('INV-0003',2,9,  'Follow-up + Blood Tests',              900.00,  0,  'None',             0.00, 900.00, 'Cash',    'Paid',   DATE_SUB(CURDATE(),INTERVAL 5 DAY)),
('INV-0004',2,2,  'Consultation + USG Abdomen',          1500.00,  0,  'None',             0.00,1500.00, 'Pending', 'Pending',CURDATE()),
('INV-0005',3,3,  'Consultation + X-Ray + Physiotherapy',2200.00,200,  'None',             0.00,2000.00, 'Card',    'Paid',   CURDATE()),
('INV-0006',4,10, 'Neurology Consult + MRI',             8500.00,  0,  'Ayushman Bharat',8500.00,   0.00,'Insurance','Paid',  DATE_SUB(CURDATE(),INTERVAL 3 DAY)),
('INV-0007',5,NULL,'2D Echo + Cardiology Consultation',  3500.00,  0,  'None',             0.00,3500.00, 'Pending', 'Pending',CURDATE()),
('INV-0008',8,7,  'Post-Op Review + X-Ray Hip',          1800.00,100,  'None',             0.00,1700.00, 'Cash',    'Paid',   DATE_SUB(CURDATE(),INTERVAL 5 DAY)),
('INV-0009',6,4,  'General OPD + Blood Sugar Test',       600.00,  0,  'None',             0.00, 600.00, 'UPI',     'Paid',   CURDATE()),
('INV-0010',7,5,  'Gynecology OPD Consultation',          800.00,  0,  'None',             0.00, 800.00, 'Cash',    'Pending',CURDATE());

-- ============================================================
-- TABLE 9: staff
-- ============================================================
CREATE TABLE `staff` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id`     VARCHAR(10)  NOT NULL UNIQUE,
  `full_name`    VARCHAR(100) NOT NULL,
  `role`         VARCHAR(50)  NOT NULL,
  `department`   VARCHAR(100) DEFAULT NULL,
  `shift`        ENUM('Morning','Evening','Night') DEFAULT 'Morning',
  `phone`        VARCHAR(15)  DEFAULT NULL,
  `email`        VARCHAR(100) DEFAULT NULL,
  `joining_date` DATE         DEFAULT NULL,
  `status`       ENUM('active','inactive') DEFAULT 'active',
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `staff` (`staff_id`,`full_name`,`role`,`department`,`shift`,`phone`,`joining_date`) VALUES
('S001','Rajesh Kumar',  'Nurse',          'ICU',          'Morning','9876543210','2023-01-15'),
('S002','Kavita Singh',  'Lab Technician', 'Laboratory',   'Evening','9876543211','2022-06-01'),
('S003','Mohan Das',     'Ward Boy',       'General Ward', 'Night',  '9876543212','2021-09-20'),
('S004','Pooja Verma',   'Nurse',          'ICU',          'Evening','9876543213','2024-02-10'),
('S005','Ramesh Yadav',  'Pharmacist',     'Pharmacy',     'Morning','9876543214','2020-11-05'),
('S006','Seema Tiwari',  'Nurse',          'OPD',          'Morning','9876543215','2023-08-01'),
('S007','Dinesh Prasad', 'Security',       'Main Gate',    'Night',  '9876543216','2019-04-12');

-- ============================================================
-- TABLE 10: feedback
-- ============================================================
CREATE TABLE `feedback` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `patient_id`     INT          DEFAULT NULL,
  `patient_name`   VARCHAR(100) DEFAULT NULL,
  `doctor_id`      INT          DEFAULT NULL,
  `appointment_id` INT          DEFAULT NULL,
  `rating`         INT          DEFAULT 5,
  `category`       ENUM('General','Doctor','Facility','Staff','Billing','Other') DEFAULT 'General',
  `message`        TEXT,
  `status`         ENUM('new','read','replied') DEFAULT 'new',
  `response`       TEXT DEFAULT NULL,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`(`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `feedback` (`patient_id`,`patient_name`,`doctor_id`,`rating`,`category`,`message`,`status`) VALUES
(1,'Rahul Sharma',1,5,'Doctor',  'Dr. Arjun Verma is excellent! Very thorough and caring. Highly recommended.','read'),
(2,'Priya Singh', 2,4,'Facility','Hospital is clean and staff is helpful. Waiting time could be less.','new'),
(3,'Amit Kumar',  3,5,'General', 'Overall great experience. Dr. Ravi explained everything clearly.','new'),
(6,'Deepak Jha',  6,4,'Staff',   'Dr. Kiran is very professional. Reception staff is polite and helpful.','new'),
(8,'Suresh Yadav',3,5,'Doctor',  'Dr. Ravi is the best orthopedic doctor. Surgery went perfectly.','new');

SET FOREIGN_KEY_CHECKS = 1;

