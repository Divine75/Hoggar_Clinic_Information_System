-- Rotation 2 Seed Data: ICD-10 Codes, Doctor Schedules, and Sample Inventory Batches
USE hcis_db;

-- Common Primary Care ICD-10 Codes (DR-01)
INSERT IGNORE INTO icd10_codes (code, description, category) VALUES
('J06.9', 'Acute upper respiratory infection, unspecified', 'Respiratory'),
('J00', 'Acute nasopharyngitis [common cold]', 'Respiratory'),
('B54', 'Unspecified malaria', 'Infectious'),
('A09', 'Infectious gastroenteritis and colitis, unspecified', 'Infectious'),
('I10', 'Essential (primary) hypertension', 'Circulatory'),
('E11.9', 'Type 2 diabetes mellitus without complications', 'Endocrine'),
('R50.9', 'Fever, unspecified', 'Symptoms'),
('R51', 'Headache', 'Symptoms'),
('K29.70', 'Gastritis, unspecified, without bleeding', 'Digestive'),
('N39.0', 'Urinary tract infection, site not specified', 'Genitourinary');

-- Default Doctor Schedule (Mon-Fri 08:00 - 16:00, 15-min slots) for seeded Doctor (user_id=4)
INSERT IGNORE INTO doctor_schedules (schedule_id, doctor_id, day_of_week, start_time, end_time, slot_minutes) VALUES
(1, 4, 1, '08:00:00', '16:00:00', 15),
(2, 4, 2, '08:00:00', '16:00:00', 15),
(3, 4, 3, '08:00:00', '16:00:00', 15),
(4, 4, 4, '08:00:00', '16:00:00', 15),
(5, 4, 5, '08:00:00', '16:00:00', 15);

-- Sample Inventory Batches for E-Prescription selection (FR-12)
INSERT IGNORE INTO inventory_batches (batch_id, drug_name, formulation, strength, barcode, expiry_date, qty_on_hand, unit_price) VALUES
(1, 'Paracetamol', 'Tablet', '500mg', 'HCIS-MED-001', '2027-12-31', 500, 1.50),
(2, 'Amoxicillin', 'Capsule', '500mg', 'HCIS-MED-002', '2027-06-30', 250, 4.00),
(3, 'Artemether/Lumefantrine', 'Tablet', '20mg/120mg', 'HCIS-MED-003', '2027-09-30', 180, 18.00),
(4, 'Ibuprofen', 'Tablet', '400mg', 'HCIS-MED-004', '2027-11-30', 300, 2.00),
(5, 'Omeprazole', 'Capsule', '20mg', 'HCIS-MED-005', '2027-08-31', 200, 3.50);
