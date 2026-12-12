-- Cloudflare D1 (SQLite) Schema & Seed Data
-- Hospital Management System (EMR)

CREATE TABLE IF NOT EXISTS appointment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT DEFAULT NULL,
    fromm TEXT NOT NULL,
    phone TEXT NOT NULL,
    message TEXT NOT NULL,
    too TEXT NOT NULL,
    cTime TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS hiv (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    age TEXT NOT NULL,
    location TEXT NOT NULL,
    moc TEXT NOT NULL,
    dComments TEXT NOT NULL,
    cTime TEXT NOT NULL,
    token TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS outbreaks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    outBreak TEXT NOT NULL,
    comments TEXT NOT NULL,
    location TEXT NOT NULL,
    cTime TEXT NOT NULL,
    measures TEXT NOT NULL,
    token TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS patients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    location TEXT NOT NULL,
    age TEXT NOT NULL,
    gender TEXT NOT NULL,
    phone TEXT NOT NULL,
    dateOfBirth TEXT NOT NULL,
    cTime TEXT NOT NULL,
    diagnosis TEXT NOT NULL,
    prescription TEXT NOT NULL,
    token TEXT NOT NULL,
    doctor TEXT NOT NULL,
    number TEXT DEFAULT NULL,
    pcondition TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    firstName TEXT NOT NULL,
    secondName TEXT NOT NULL,
    email TEXT NOT NULL,
    password TEXT NOT NULL,
    token TEXT NOT NULL,
    status INTEGER NOT NULL,
    phone TEXT NOT NULL,
    profile TEXT DEFAULT NULL,
    gender TEXT NOT NULL,
    role TEXT DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS idx_users_token ON users(token);
CREATE INDEX IF NOT EXISTS idx_users_email_status ON users(email, status);
CREATE INDEX IF NOT EXISTS idx_patients_token ON patients(token);
CREATE INDEX IF NOT EXISTS idx_patients_number ON patients(number);
CREATE INDEX IF NOT EXISTS idx_appointment_fromm ON appointment(fromm);
CREATE INDEX IF NOT EXISTS idx_appointment_too ON appointment(too);
CREATE INDEX IF NOT EXISTS idx_outbreaks_token ON outbreaks(token);
CREATE INDEX IF NOT EXISTS idx_hiv_token ON hiv(token);

INSERT OR IGNORE INTO appointment (id, name, fromm, phone, message, too, cTime) VALUES
(1, 'Benson Karue', '4066', '0725667841', 'I want to see you tomorrow', '7854uiplk87dadkl87', '1554916571'),
(2, 'Doctor', '7854uiplk87dadkl87', '0725895256', 'OKay no problem I will be available', '4066', '1554917369');

INSERT OR IGNORE INTO hiv (id, name, age, location, moc, dComments, cTime, token) VALUES
(1, 'Francis Kamau', '30', 'Muranga Township Ward', 'Blood Transfusion', 'This what it happened', '1554814784', 'e5f5f3afdfab4b6a11a3aed3932eee20');

INSERT OR IGNORE INTO outbreaks (id, outBreak, comments, location, cTime, measures, token) VALUES
(1, 'Tb', 'There is a serious problem', 'Muranga Township Ward', '1554913667', 'testing', 'f946c63a3187a5059ac6eed1fc82c1e4');

INSERT OR IGNORE INTO patients (id, name, location, age, gender, phone, dateOfBirth, cTime, diagnosis, prescription, token, doctor, number, pcondition) VALUES
(2, 'Benson Karue', 'Muranga', '40', 'Female', '0725667841', '04 - 04 - 1979', '1554756586', 'Headache<br />Vomiting<br />Neusea', 'C/h4 x3<br />Cs4/w<br />CQ-WS', 'c760e767719b5196ce99cb0ed4b29c63', '7854uiplk87dadkl87', '4066', NULL),
(3, 'Testing Data', 'muranga', '40', 'Male', '0713345678', '01 - 01 - 1979', '1554817535', 'Vomiting<br />Coughing<br />Others', 'i9<br />op09jk<br />kjdkfa', '6dc616e76193284f5078080b97067e30', '7854uiplk87dadkl87', '1234', NULL),
(4, 'Benson Karue', 'Muranga', '40', 'Male', '0725667841', '04 - 04 - 1979', '1554903224', 'sdfafadf', 'dfada', 'aada38f92af7dabbe949bb03c2c995d1', '7854uiplk87dadkl87', '4066', 'Outpatient');

INSERT OR IGNORE INTO users (id, firstName, secondName, email, password, token, status, phone, profile, gender, role) VALUES
(1, 'Benson', 'Testing', 'bensontesting@gmail.com', 'programming', '1236548lpoik58965', 1, '0712345678', NULL, 'Male', NULL),
(2, 'Joyce', 'Totona', 'totonajoyce@gmail.com', '12345', '7854uiplk87dadkl87', 2, '0712345672', NULL, 'Female', 'Surgeon'),
(4, 'Benson', 'Wainaina', 'bensonwainaina30gmail.com', 'hospital', 'dd69920006c75a4f5b0166e37b1da51b', 2, '0725667841', NULL, 'Male', 'Clinical Officer'),
(5, 'System', 'Admin', 'admin@admin.com', 'admin123', 'admin_sys_token_001', 1, '0700000000', NULL, 'Male', 'Administrator');
