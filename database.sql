
DROP TABLE IF EXISTS medical_records, appointments, doctor_schedules, patients, doctors, specialties;


CREATE TABLE specialties (
  specialty_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT
);

CREATE TABLE doctors (
  doctor_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  specialty_id INT NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  consultation_fee NUMERIC(10,2) NOT NULL,
  room_number VARCHAR(20) NOT NULL,
  FOREIGN KEY (specialty_id) REFERENCES specialties(specialty_id),
  CONSTRAINT chk_fee CHECK (consultation_fee >= 0)
);

CREATE TABLE doctor_schedules (
  schedule_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_of_week VARCHAR(10) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  slot_duration_minutes INT NOT NULL DEFAULT 30,
  FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE,
  CONSTRAINT chk_day CHECK (day_of_week IN ('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday')),
  CONSTRAINT chk_dur CHECK (slot_duration_minutes > 0),
  CONSTRAINT chk_time CHECK (end_time > start_time)
);

CREATE TABLE patients (
  patient_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20)  NOT NULL UNIQUE,
  email VARCHAR(120) 
);

CREATE TABLE appointments (
  appointment_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  appointment_date DATE NOT NULL,
  time_slot TIME NOT NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'Booked',

  FOREIGN KEY (patient_id) REFERENCES patients(patient_id),
  FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id),
  CONSTRAINT chk_status CHECK (status IN ('Booked','Completed','Cancelled')),

  CONSTRAINT uq_doctor_slot UNIQUE (doctor_id, appointment_date, time_slot)
);


CREATE TABLE medical_records (
  record_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  appointment_id INT NOT NULL UNIQUE,
  diagnosis TEXT,
  prescription TEXT,
  FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE
);


INSERT INTO specialties (name, description) VALUES
 ('Orthopedics','treats bone and muscle injuries'),
 ('Ophthalmology','treats eye and vision disorders'),
 ('Dentistry','treats teeth and gum conditions'),
 ('Internal Medicine','treats adult internal organ diseases');

INSERT INTO doctors (specialty_id, full_name, consultation_fee, room_number) VALUES
 (1,'Ahmed',300,'101'),
 (1,'Mohamed',250,'102'),
 (2,'Karim',200,'201'),
 (3,'Omar',150,'301'),
 (4,'Fathy',220,'401');

INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes) VALUES
 (1,'Saturday','10:00','14:00',30),
 (1,'Monday','16:00','20:00',30),
 (2,'Sunday','09:00','13:00',20),
 (3,'Tuesday','12:00','16:00',30),
 (4,'Wednesday','10:00','15:00',30),
 (5,'Thursday','11:00','17:00',20);

INSERT INTO patients (full_name, phone, email) VALUES
 ('Mohamed Ibrahim','01088888888','mohamed@gmail.com'),
 ('Fatma Hassan','01099999999','fatma@gmail.com'),
 ('Youssef Khaled','01077777777',NULL),
 ('Adel Khaled','01066666666','hoda@gmail.com');


INSERT INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status) VALUES
(1,1,'2026-11-28','10:00','Completed'),
(2,4,'2026-12-09','10:00','Completed'),
(3,1,'2026-11-28','11:00','Cancelled');

INSERT INTO medical_records (appointment_id, diagnosis, prescription) VALUES
(1,'Knee joint inflammation','Painkiller + physiotherapy'),
(2,'Lower back muscle strain','Muscle relaxant for one week');

SELECT * FROM specialties ORDER BY name;


SELECT d.*, s.name AS specialty_name
FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id
ORDER BY s.name, d.full_name;


SELECT d.*, s.name AS specialty_name
FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id
WHERE d.specialty_id = 1
ORDER BY s.name, d.full_name;


SELECT d.*, s.name AS specialty_name
FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id
WHERE d.full_name LIKE '%Ahmed%'
ORDER BY s.name, d.full_name;


SELECT * FROM doctor_schedules WHERE doctor_id = 1;



SELECT d.*, s.name AS specialty_name
FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id
WHERE d.doctor_id = 1;


SELECT * FROM doctor_schedules WHERE doctor_id = 1 AND day_of_week = 'Saturday';


SELECT time_slot FROM appointments
WHERE doctor_id = 1 AND appointment_date = '2026-12-12' AND status <> 'Cancelled';


BEGIN;


  SELECT patient_id FROM patients WHERE phone = '01099998888';


  INSERT INTO patients (full_name, phone, email) VALUES ('Nour Adel', '01099998888', 'nour@example.com');



  DELETE FROM appointments
  WHERE doctor_id = 1 AND appointment_date = '2026-12-12' AND time_slot = '11:00' AND status = 'Cancelled';


  INSERT INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status)
  VALUES ((SELECT patient_id FROM patients WHERE phone = '01099998888'), 1, '2026-12-12', '11:00', 'Booked');

COMMIT;


SELECT a.*, d.full_name AS doctor, d.room_number, s.name AS specialty
FROM appointments a
JOIN patients p    ON p.patient_id = a.patient_id
JOIN doctors d     ON d.doctor_id = a.doctor_id
JOIN specialties s ON s.specialty_id = d.specialty_id
WHERE p.phone = '01099998888'
ORDER BY a.appointment_date DESC, a.time_slot DESC;


UPDATE appointments
SET status = 'Cancelled'
WHERE appointment_id = 4
  AND status = 'Booked'
  AND patient_id IN (SELECT patient_id FROM patients WHERE phone = '01099998888');



SELECT a.*, p.full_name AS patient, p.phone, d.full_name AS doctor, s.name AS specialty, m.record_id
FROM appointments a
JOIN patients p    ON p.patient_id = a.patient_id
JOIN doctors d     ON d.doctor_id = a.doctor_id
JOIN specialties s ON s.specialty_id = d.specialty_id
LEFT JOIN medical_records m ON m.appointment_id = a.appointment_id
ORDER BY a.appointment_date DESC, a.time_slot;

UPDATE appointments SET status = 'Completed' WHERE appointment_id = 4;



SELECT a.*, p.full_name AS patient, d.full_name AS doctor
FROM appointments a
JOIN patients p ON p.patient_id = a.patient_id
JOIN doctors d  ON d.doctor_id = a.doctor_id
WHERE a.appointment_id = 4 AND a.status = 'Completed';


SELECT * FROM medical_records WHERE appointment_id = 4;


INSERT INTO medical_records (appointment_id, diagnosis, prescription)
VALUES (4, 'Mild knee strain', 'Rest and cold compress');

UPDATE medical_records
SET diagnosis = 'Mild knee strain', prescription = 'Rest, cold compress and painkiller'
WHERE appointment_id = 4;



SELECT s.name,
       COUNT(a.appointment_id) AS visits,
       SUM(d.consultation_fee) AS revenue
FROM specialties s
LEFT JOIN doctors d ON d.specialty_id = s.specialty_id
LEFT JOIN appointments a ON a.doctor_id = d.doctor_id AND a.status = 'Completed'
GROUP BY s.specialty_id, s.name
ORDER BY s.name;





INSERT INTO specialties (name, description) VALUES ('Dermatology', 'Skin, hair and nail conditions');


INSERT INTO doctors (specialty_id, full_name, consultation_fee, room_number)
VALUES ((SELECT specialty_id FROM specialties WHERE name = 'Dermatology'), 'Dr. Laila Nabil', 180, '501');


INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes)
VALUES ((SELECT doctor_id FROM doctors WHERE full_name = 'Dr. Laila Nabil'), 'Tuesday', '10:00', '14:00', 30);


SELECT * FROM specialties ORDER BY name;
SELECT doctor_id, full_name FROM doctors ORDER BY full_name;
