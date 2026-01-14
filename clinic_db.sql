CREATE DATABASE IF NOT EXISTS clinic_db;
USE clinic_db;

-- جدول المستخدمين (يحتوي على ثغرات متعمدة)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(100) NOT NULL, -- مخزنة كنص عادي (ثغرة)
    email VARCHAR(100) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('doctor', 'nurse', 'admin', 'patient') DEFAULT 'patient',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
print()
-- جدول المرضى
CREATE TABLE patients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    medical_history TEXT,
    blood_type VARCHAR(5),
    allergies TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول المواعيد
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    doctor_id INT,
    appointment_date DATETIME,
    symptoms TEXT,
    diagnosis TEXT,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- جدول الوصفات الطبية
CREATE TABLE prescriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT,
    doctor_id INT,
    medication TEXT,
    dosage VARCHAR(100),
    instructions TEXT,
    issued_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- إدراج بيانات تجريبية
INSERT INTO users (username, password, email, full_name, role) VALUES
('admin', 'admin123', 'admin@hospital.com', 'مدير النظام', 'admin'),
('doctor1', 'doctor123', 'doctor@hospital.com', 'د. أحمد محمد', 'doctor'),
('patient1', 'patient123', 'patient@hospital.com', 'مريض تجريبي', 'patient');

INSERT INTO patients (user_id, medical_history, blood_type, allergies) VALUES
(3, 'السكري من النوع الثاني', 'O+', 'البنسلين');