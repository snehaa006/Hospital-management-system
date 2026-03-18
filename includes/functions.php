<?php
// ============================================================
// SHARED UTILITY FUNCTIONS
// ============================================================
require_once __DIR__ . '/db.php';

// ---------- HOSPITALS ----------
function getAllHospitals() {
    $db = getDB();
    return $db->query("SELECT * FROM Hospitals ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

// ---------- DEPARTMENTS ----------
function getAllDepartments() {
    $db = getDB();
    return $db->query("SELECT d.*, h.name AS hospital_name FROM Departments d JOIN Hospitals h ON d.hospital_id = h.hospital_id ORDER BY d.name")->fetch_all(MYSQLI_ASSOC);
}

// ---------- DOCTORS ----------
function getAllDoctors() {
    $db = getDB();
    return $db->query("
        SELECT s.staff_id AS doctor_id, s.name, s.phone, d.specialization, dep.name AS dept_name
        FROM Staff s
        JOIN Doctors d ON s.staff_id = d.doctor_id
        JOIN Departments dep ON d.department_id = dep.department_id
        ORDER BY s.name
    ")->fetch_all(MYSQLI_ASSOC);
}

function getDoctorById($id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT s.staff_id AS doctor_id, s.name, s.phone, s.salary, d.specialization, dep.name AS dept_name, dep.department_id
        FROM Staff s
        JOIN Doctors d ON s.staff_id = d.doctor_id
        JOIN Departments dep ON d.department_id = dep.department_id
        WHERE s.staff_id = ?
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ---------- PATIENTS ----------
function getAllPatients() {
    $db = getDB();
    return $db->query("SELECT * FROM Patients ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

function getPatientById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM Patients WHERE patient_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// ---------- APPOINTMENTS ----------
function getAppointmentsByDoctor($doctor_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT a.*, p.name AS patient_name, p.phone AS patient_phone
        FROM Appointments a
        JOIN Patients p ON a.patient_id = p.patient_id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_time DESC
    ");
    $stmt->bind_param('i', $doctor_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getAppointmentsByPatient($patient_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT a.*, s.name AS doctor_name, doc.specialization
        FROM Appointments a
        JOIN Doctors doc ON a.doctor_id = doc.doctor_id
        JOIN Staff s ON doc.doctor_id = s.staff_id
        JOIN Departments dep ON doc.department_id = dep.department_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_time DESC
    ");
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getAllAppointments() {
    $db = getDB();
    return $db->query("
        SELECT a.*, p.name AS patient_name, s.name AS doctor_name
        FROM Appointments a
        JOIN Patients p ON a.patient_id = p.patient_id
        JOIN Staff s ON a.doctor_id = s.staff_id
        ORDER BY a.appointment_time DESC
        LIMIT 200
    ")->fetch_all(MYSQLI_ASSOC);
}

// ---------- ADMISSIONS ----------
function getActiveAdmissions() {
    $db = getDB();
    return $db->query("
        SELECT ad.*, p.name AS patient_name, s.name AS doctor_name,
               rm.room_type, rm.room_id, rm.cost_per_day
        FROM Admissions ad
        JOIN Patients p ON ad.patient_id = p.patient_id
        JOIN Staff s ON ad.doctor_id = s.staff_id
        LEFT JOIN Room_Allocation ra ON ad.admission_id = ra.admission_id AND ra.end_date IS NULL
        LEFT JOIN Rooms rm ON ra.room_id = rm.room_id
        WHERE ad.status = 'Admitted'
        ORDER BY ad.admission_date DESC
    ")->fetch_all(MYSQLI_ASSOC);
}

function getAllAdmissions() {
    $db = getDB();
    return $db->query("
        SELECT ad.*, p.name AS patient_name, s.name AS doctor_name
        FROM Admissions ad
        JOIN Patients p ON ad.patient_id = p.patient_id
        JOIN Staff s ON ad.doctor_id = s.staff_id
        ORDER BY ad.admission_date DESC
        LIMIT 200
    ")->fetch_all(MYSQLI_ASSOC);
}

function getAdmissionsByDoctor($doctor_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT ad.*, p.name AS patient_name, rm.room_type
        FROM Admissions ad
        JOIN Patients p ON ad.patient_id = p.patient_id
        LEFT JOIN Room_Allocation ra ON ad.admission_id = ra.admission_id AND ra.end_date IS NULL
        LEFT JOIN Rooms rm ON ra.room_id = rm.room_id
        WHERE ad.doctor_id = ? AND ad.status = 'Admitted'
        ORDER BY ad.admission_date DESC
    ");
    $stmt->bind_param('i', $doctor_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getAdmissionsByPatient($patient_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT ad.*, s.name AS doctor_name, rm.room_type
        FROM Admissions ad
        JOIN Staff s ON ad.doctor_id = s.staff_id
        LEFT JOIN Room_Allocation ra ON ad.admission_id = ra.admission_id AND ra.end_date IS NULL
        LEFT JOIN Rooms rm ON ra.room_id = rm.room_id
        WHERE ad.patient_id = ?
        ORDER BY ad.admission_date DESC
    ");
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- ROOMS ----------
function getAvailableRooms() {
    $db = getDB();
    return $db->query("SELECT r.*, h.name AS hospital_name FROM Rooms r JOIN Hospitals h ON r.hospital_id = h.hospital_id WHERE r.status = 'Available' ORDER BY r.room_type")->fetch_all(MYSQLI_ASSOC);
}

function getAllRooms() {
    $db = getDB();
    return $db->query("SELECT r.*, h.name AS hospital_name FROM Rooms r JOIN Hospitals h ON r.hospital_id = h.hospital_id ORDER BY r.status, r.room_type")->fetch_all(MYSQLI_ASSOC);
}

// ---------- MEDICAL RECORDS ----------
function getMedicalRecordByAdmission($admission_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM Medical_Records WHERE admission_id = ?");
    $stmt->bind_param('i', $admission_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getPrescriptionsByRecord($record_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT pr.*, m.name AS med_name, m.price
        FROM Prescriptions pr
        JOIN Medications m ON pr.medication_id = m.medication_id
        WHERE pr.record_id = ?
    ");
    $stmt->bind_param('i', $record_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- MEDICATIONS ----------
function getAllMedications() {
    $db = getDB();
    return $db->query("SELECT * FROM Medications ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

// ---------- BILLING ----------
function getBillByAdmission($admission_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM Billing WHERE admission_id = ?");
    $stmt->bind_param('i', $admission_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getPaymentsByBill($bill_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM Payments WHERE bill_id = ? ORDER BY payment_date DESC");
    $stmt->bind_param('i', $bill_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getBillsByPatient($patient_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT b.*, ad.admission_date, ad.discharge_date
        FROM Billing b
        JOIN Admissions ad ON b.admission_id = ad.admission_id
        WHERE ad.patient_id = ?
        ORDER BY b.bill_date DESC
    ");
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- STAFF ----------
function getAllStaff() {
    $db = getDB();
    return $db->query("SELECT s.*, h.name AS hospital_name FROM Staff s JOIN Hospitals h ON s.hospital_id = h.hospital_id ORDER BY s.role, s.name")->fetch_all(MYSQLI_ASSOC);
}

// ---------- STATS ----------
function getDashboardStats() {
    $db = getDB();
    $stats = [];
    $stats['total_patients']     = $db->query("SELECT COUNT(*) c FROM Patients")->fetch_assoc()['c'];
    $stats['total_doctors']      = $db->query("SELECT COUNT(*) c FROM Doctors")->fetch_assoc()['c'];
    $stats['active_admissions']  = $db->query("SELECT COUNT(*) c FROM Admissions WHERE status='Admitted'")->fetch_assoc()['c'];
    $stats['today_appointments'] = $db->query("SELECT COUNT(*) c FROM Appointments WHERE DATE(appointment_time)=CURDATE()")->fetch_assoc()['c'];
    $stats['available_rooms']    = $db->query("SELECT COUNT(*) c FROM Rooms WHERE status='Available'")->fetch_assoc()['c'];
    $stats['total_revenue']      = $db->query("SELECT COALESCE(SUM(amount),0) c FROM Payments")->fetch_assoc()['c'];
    return $stats;
}

function getMonthlyRevenue() {
    $db = getDB();
    return $db->query("
        SELECT DATE_FORMAT(payment_date,'%b') AS month, MONTH(payment_date) AS m,
               SUM(amount) AS revenue
        FROM Payments
        WHERE payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY MONTH(payment_date), DATE_FORMAT(payment_date,'%b')
        ORDER BY m
    ")->fetch_all(MYSQLI_ASSOC);
}
?>