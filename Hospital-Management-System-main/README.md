# 🏥 Hospital Management System (EMR) - Render + Cloudflare D1

Full-fledged **Hospital Management System (Electronic Medical Records - EMR)** built in PHP 8.2, containerized with Docker, ready for **Render** deployment, and connected to **Cloudflare D1 (`hpms`)** over HTTPS REST API.

---

## 🗄️ Cloudflare D1 Database Configuration

| Parameter | Value |
|---|---|
| **Provider** | Cloudflare D1 (SQLite) |
| **Database Name** | `hpms` |
| **Account ID** | `32cbc60d58af68dc6887fa102e910269` |
| **Database ID** | `cad09b26-2be8-4dd3-b788-d9447c4a2b31` |
| **Schema & Seed File** | `database/hospital_d1.sql` |
| **Tables (5)** | `appointment`, `hiv`, `outbreaks`, `patients`, `users` |

---

## 🚀 Deploy on Render

### Environment Variables on Render

Set these environment variables in Render (or deploy via `render.yaml` Blueprint):

| Key | Value / Note |
|---|---|
| `CF_API_TOKEN` | *(Your Cloudflare API Token — set as Secret in Render)* |
| `CF_ACCOUNT_ID` | `32cbc60d58af68dc6887fa102e910269` |
| `CF_D1_DATABASE_ID` | `cad09b26-2be8-4dd3-b788-d9447c4a2b31` |
| `CF_D1_DATABASE_NAME` | `hpms` |
| `PORT` | `10000` |
| `BASE_URL` | *(Optional — your Render service URL)* |

### Endpoints after Deploy
- **Homepage / Dashboard:** `/` (`index.php`)
- **Login:** `/login.php`
- **Patient Portal:** `/login-patient.php`
- **D1 Setup & Diagnostics:** `/db_setup.php`
- **Health Check:** `/health.php` (or `/healthz`)

---

## 🔑 Default Login Credentials

### 👑 System Administrator (`login.php?attempt=1`)
* **Email:** `bensontesting@gmail.com` | **Password:** `programming`
* **Email:** `admin@admin.com` | **Password:** `admin123`

### 👨‍⚕️ Doctor (`login.php?attempt=2`)
* **Email:** `totonajoyce@gmail.com` | **Password:** `12345`
* **Email:** `bensonwainaina30gmail.com` | **Password:** `hospital`

### 🧑‍🦽 Patient Portal (`login-patient.php`)
* **Phone:** `0725667841` | **Patient Number:** `4066` (Benson Karue)
* **Phone:** `0713345678` | **Patient Number:** `1234` (Testing Data)
