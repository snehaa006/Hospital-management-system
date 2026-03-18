-- ============================================================
-- HMS — HospitalDB Full Schema + Sample Data
-- Run this entire file in phpMyAdmin or MySQL CLI
-- ============================================================

DROP DATABASE IF EXISTS HospitalDB;
CREATE DATABASE HospitalDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE HospitalDB;

-- ---- TABLES ----

CREATE TABLE Hospitals (
    hospital_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(15)
);

CREATE TABLE Departments (
    department_id INT PRIMARY KEY AUTO_INCREMENT,
    hospital_id INT,
    name VARCHAR(100),
    FOREIGN KEY (hospital_id) REFERENCES Hospitals(hospital_id) ON DELETE CASCADE
);

CREATE TABLE Staff (
    staff_id INT PRIMARY KEY AUTO_INCREMENT,
    hospital_id INT,
    name VARCHAR(100),
    role ENUM('Doctor','Nurse','Admin'),
    phone VARCHAR(15),
    salary DECIMAL(10,2),
    FOREIGN KEY (hospital_id) REFERENCES Hospitals(hospital_id) ON DELETE CASCADE
);

CREATE TABLE Doctors (
    doctor_id INT PRIMARY KEY,
    department_id INT,
    specialization VARCHAR(100),
    FOREIGN KEY (doctor_id) REFERENCES Staff(staff_id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES Departments(department_id)
);

CREATE TABLE Patients (
    patient_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100),
    age INT,
    gender VARCHAR(10),
    phone VARCHAR(15),
    address TEXT
);

CREATE TABLE Appointments (
    appointment_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    doctor_id INT,
    appointment_time DATETIME,
    status VARCHAR(50) DEFAULT 'Scheduled',
    FOREIGN KEY (patient_id) REFERENCES Patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id) ON DELETE CASCADE
);

CREATE TABLE Admissions (
    admission_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    doctor_id INT,
    admission_date DATETIME,
    discharge_date DATETIME,
    status VARCHAR(50) DEFAULT 'Admitted',
    FOREIGN KEY (patient_id) REFERENCES Patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id) ON DELETE CASCADE
);

CREATE TABLE Rooms (
    room_id INT PRIMARY KEY AUTO_INCREMENT,
    hospital_id INT,
    room_type VARCHAR(50),
    cost_per_day DECIMAL(10,2),
    status VARCHAR(20) DEFAULT 'Available',
    FOREIGN KEY (hospital_id) REFERENCES Hospitals(hospital_id) ON DELETE CASCADE
);

CREATE TABLE Room_Allocation (
    allocation_id INT PRIMARY KEY AUTO_INCREMENT,
    admission_id INT,
    room_id INT,
    start_date DATETIME,
    end_date DATETIME,
    FOREIGN KEY (admission_id) REFERENCES Admissions(admission_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES Rooms(room_id)
);

CREATE TABLE Medical_Records (
    record_id INT PRIMARY KEY AUTO_INCREMENT,
    admission_id INT UNIQUE,
    diagnosis TEXT,
    treatment TEXT,
    FOREIGN KEY (admission_id) REFERENCES Admissions(admission_id) ON DELETE CASCADE
);

CREATE TABLE Medications (
    medication_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100),
    price DECIMAL(10,2)
);

CREATE TABLE Prescriptions (
    prescription_id INT PRIMARY KEY AUTO_INCREMENT,
    record_id INT,
    medication_id INT,
    dosage VARCHAR(100),
    FOREIGN KEY (record_id) REFERENCES Medical_Records(record_id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES Medications(medication_id)
);

CREATE TABLE Billing (
    bill_id INT PRIMARY KEY AUTO_INCREMENT,
    admission_id INT,
    total_amount DECIMAL(10,2),
    bill_date DATETIME,
    FOREIGN KEY (admission_id) REFERENCES Admissions(admission_id)
);

CREATE TABLE Payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    bill_id INT,
    amount DECIMAL(10,2),
    payment_method VARCHAR(50),
    payment_date DATETIME,
    FOREIGN KEY (bill_id) REFERENCES Billing(bill_id) ON DELETE CASCADE
);

-- ---- SAMPLE DATA ----

INSERT INTO Hospitals (name, address, phone) VALUES
('MediCare General Hospital', '12 MG Road, New Delhi - 110001', '011-23456789'),
('City Heart Institute',       '45 Station Road, Mumbai - 400001', '022-87654321');

INSERT INTO Departments (hospital_id, name) VALUES
(1, 'Cardiology'),
(1, 'Neurology'),
(1, 'Orthopedics'),
(1, 'General Medicine'),
(1, 'Pediatrics'),
(2, 'Cardiology'),
(2, 'Oncology');

-- Staff (Doctors)
INSERT INTO Staff (hospital_id, name, role, phone, salary) VALUES
(1, 'Rajesh Sharma',   'Doctor', '9876500001', 120000),
(1, 'Priya Mehta',     'Doctor', '9876500002', 115000),
(1, 'Arjun Kapoor',    'Doctor', '9876500003', 110000),
(1, 'Sneha Gupta',     'Doctor', '9876500004', 108000),
(1, 'Vikram Singh',    'Nurse',  '9876500005',  42000),
(1, 'Anita Roy',       'Nurse',  '9876500006',  40000),
(2, 'Deepak Nair',     'Doctor', '9876500007', 125000),
(2, 'Kavitha Reddy',   'Admin',  '9876500008',  35000);

INSERT INTO Doctors (doctor_id, department_id, specialization) VALUES
(1, 1, 'Cardiologist'),
(2, 2, 'Neurologist'),
(3, 3, 'Orthopedic Surgeon'),
(4, 4, 'General Physician'),
(7, 6, 'Interventional Cardiologist');

INSERT INTO Patients (name, age, gender, phone, address) VALUES
('Amit Kumar',    35, 'Male',   '9811001001', '23 Civil Lines, Delhi'),
('Sunita Verma',  42, 'Female', '9811001002', '7 Lajpat Nagar, Delhi'),
('Rahul Joshi',   28, 'Male',   '9811001003', '15 Sarojini Nagar, Delhi'),
('Meera Patel',   55, 'Female', '9811001004', '4 Connaught Place, Delhi'),
('Kiran Bhat',    67, 'Male',   '9811001005', '9 Green Park, Delhi');

INSERT INTO Rooms (hospital_id, room_type, cost_per_day, status) VALUES
(1, 'General Ward',  800,  'Available'),
(1, 'Semi-Private', 1500,  'Available'),
(1, 'Private',      3000,  'Occupied'),
(1, 'ICU',          8000,  'Occupied'),
(1, 'ICU',          8000,  'Available'),
(2, 'General Ward',  900,  'Available'),
(2, 'Private',      3500,  'Available');

INSERT INTO Appointments (patient_id, doctor_id, appointment_time, status) VALUES
(1, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), 'Scheduled'),
(2, 2, DATE_ADD(NOW(), INTERVAL 2 DAY), 'Scheduled'),
(3, 4, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Completed'),
(4, 1, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Completed'),
(5, 3, DATE_ADD(NOW(), INTERVAL 3 DAY), 'Scheduled'),
(1, 4, NOW(), 'Scheduled');

INSERT INTO Admissions (patient_id, doctor_id, admission_date, status) VALUES
(3, 1, DATE_SUB(NOW(), INTERVAL 5 DAY), 'Admitted'),
(4, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Admitted'),
(1, 3, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Discharged');

UPDATE Admissions SET discharge_date = DATE_SUB(NOW(), INTERVAL 4 DAY) WHERE admission_id = 3 AND status = 'Discharged';

INSERT INTO Room_Allocation (admission_id, room_id, start_date) VALUES
(1, 3, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 4, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO Medications (name, price) VALUES
('Paracetamol 500mg',   12.50),
('Amoxicillin 500mg',   45.00),
('Metformin 500mg',     18.00),
('Atorvastatin 10mg',   55.00),
('Omeprazole 20mg',     22.00),
('Aspirin 75mg',        10.00),
('Clopidogrel 75mg',    85.00),
('Pantoprazole 40mg',   30.00),
('Azithromycin 250mg',  75.00),
('Cetirizine 10mg',      8.50);

INSERT INTO Medical_Records (admission_id, diagnosis, treatment) VALUES
(1, 'Acute Myocardial Infarction (Heart Attack)', 'IV nitroglycerin, aspirin loading dose, beta-blockers, monitoring in ICU'),
(2, 'Ischemic Stroke', 'tPA thrombolysis, antiplatelet therapy, physiotherapy, speech therapy');

INSERT INTO Prescriptions (record_id, medication_id, dosage) VALUES
(1, 6, '150mg once daily'),
(1, 7, '75mg once daily'),
(1, 4, '20mg at night'),
(2, 6, '100mg once daily'),
(2, 8, '40mg before meals');

INSERT INTO Billing (admission_id, total_amount, bill_date) VALUES
(3, 38000.00, DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO Payments (bill_id, amount, payment_method, payment_date) VALUES
(1, 20000.00, 'Card', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 18000.00, 'UPI',  DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ============================================================
-- DONE! All sample data loaded.
-- Login credentials:
--   Admin:   admin / admin123
--   Doctor:  Rajesh Sharma / doctor123
--   Patient: Amit Kumar / patient123
-- ============================================================
