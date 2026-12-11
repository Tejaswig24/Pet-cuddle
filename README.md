&#x20;\<div align="center">

\<img src="images/logo.svg" alt="Pet Cuddle Logo" width="250">

# Pet Cuddle

### A Community Pet Adoption Web App

*Adopt Love • Save a Life*

\</div>

---

## 📖 About

**Pet Cuddle** is a web-based pet adoption platform that connects pets looking for homes with people willing to adopt them.

Users can create accounts, browse available pets, view detailed pet profiles, and submit adoption requests. Pet owners can approve or decline requests, while administrators manage the platform through a secure dashboard.

The application also includes **Cuddle Buddy**, an integrated chatbot that assists users with pet adoption, registration, and account-related queries.

Built using PHP and MySQL.

## ✨ Features

### 🐾 Customer Features

- Create an account and securely log in.
- Forgot password and change password functionality.
- Browse available pets and search by name, breed, city, or description.
- Filter pets by species.
- View detailed pet profiles, including:
  - Breed, gender, age, size, and colour.
  - Location and health information.
  - Vaccination and neutering details.
  - Contact person's name, phone, and email.
- Submit adoption requests with optional messages.
- Track adoption requests and view their status (Pending, Approved, or Declined) through My Account.
- Register pets with detailed information and photos.
- Manage adoption requests for registered pets.
- View adoption statistics and recent adoptions.
- Contact pet owners through WhatsApp, email, or phone.
- Get assistance through the Cuddle Buddy chatbot.

### 🔐 Admin Features

- Secure admin login with brute-force protection.
- View and manage all adoption requests.
- Approve or decline adoption requests.
- Edit pet details and contact information.
- Update pet status or delete listings.
- View and manage adoption records.
- Export adoption records to CSV.
- Manage customer accounts.
- Generate one-time password reset links.
- Change administrator password.
- Automatic session expiration.

## 🛠 Tech Stack

| Technology      | Purpose                         |
| --------------- | ------------------------------- |
| PHP 8+          | Backend                         |
| MySQL / MariaDB | Database                        |
| HTML5, CSS3     | Frontend                        |
| JavaScript      | Client-side functionality       |
| MySQLi          | Database connectivity           |
| Chart.js        | Adoption statistics and charts  |
| Claude API      | Optional AI chatbot integration |

## 📁 Project Structure

```text
pet-cuddle/
│
├── index.php
├── pet.php
├── register.php
├── about.php
├── adopt.php
│
├── login.php
├── signup.php
├── logout.php
├── forgot_password.php
├── reset_password.php
├── account_password.php
├── account.php
├── account_action.php
│
├── admin.php
├── admin_edit.php
├── admin_action.php
├── admin_password.php
├── export.php
├── chart_data.php
│
├── chat.php
├── chatbot_lib.php
├── chatbot_widget.php
│
├── config.php
├── pet_lib.php
├── auth_lib.php
│
├── pet_adoption.sql
│
├── css/
├── js/
├── images/
│
└── README.md
```

## 🚀 Installation and Setup

### Requirements

- PHP 8.0+ with `mysqli`, `mbstring`, and `fileinfo` extensions.
- MySQL 5.7+ or MariaDB 10.3+.
- XAMPP (Apache and MySQL).
- PHP cURL (optional, for AI chatbot functionality).

### Setup Instructions

**1. Clone the repository**

```bash
git clone https://github.com/YOUR-USERNAME/pet-cuddle.git
cd pet-cuddle
```

**2. Move the project**

Place the project folder inside the XAMPP `htdocs` directory.

**3. Start the server**

Start Apache and MySQL from the XAMPP Control Panel.

**4. Create the database**

Open phpMyAdmin and create a database named `pet_adoption_db`.

**5. Import the database**

Import `pet_adoption.sql` into the newly created database.

**6. Configure the database connection**

Update the database details in `config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pet_adoption_db');
define('DB_PORT', 3307);
```

Use the MySQL port configured in your XAMPP installation.

**7. Run the application**

Open your browser and visit:

```text
http://localhost/pet-cuddle/
```

## 💌 Adoption Process

1. Customers browse available pets and select **Adopt Now**.
2. They log in or create an account.
3. Customers view the pet's details and submit an adoption request.
4. Pet owners receive requests through their account dashboard.
5. Customers can contact owners through WhatsApp, email, or phone.
6. Owners or administrators approve or decline requests.
7. Once approved, the pet's status changes to **Adopted**, and the customer receives an adoption confirmation.

Customers can track their requests through **My Account**.

## 🤖 Cuddle Buddy – Chatbot

Pet Cuddle includes an integrated chatbot called **Cuddle Buddy** to assist users with common queries.

It supports two modes:

- **Built-in Mode:** Uses predefined rules and database information to answer questions about pets, adoption, registration, and accounts.
- **AI Mode:** Uses the Anthropic Claude API to generate AI-powered responses.

The chatbot automatically falls back to built-in mode if AI functionality is unavailable.

## 🔑 Account and Password Management

- Customers can register and log in using their accounts.
- Passwords can be changed through My Account.
- Forgot password functionality provides one-time reset links.
- Reset links expire after 30 minutes and cannot be reused.
- Administrators can generate password reset links for customers.

## 🗄️ Database

The application uses MySQL/MariaDB with the following main tables:

| Table               | Purpose                                                                       |
| ------------------- | ----------------------------------------------------------------------------- |
| `pets`              | Stores pet details, health information, contact details, and adoption status. |
| `users`             | Stores customer account information.                                          |
| `adoption_requests` | Stores adoption requests and their approval status.                           |
| `adoption_records`  | Stores completed adoption information and feedback.                           |
| `password_resets`   | Stores password reset tokens and expiration details.                          |
| `admin_users`       | Stores administrator login credentials.                                       |

## 🛡️ Security

- Prepared statements to prevent SQL injection.
- Password hashing using bcrypt.
- CSRF protection for forms and chatbot requests.
- Secure session management and automatic expiration.
- Server-side image validation and upload restrictions.
- Transaction-based adoption processing.
- Login rate limiting.
- Role-based access for pet owners and administrators.
- Hashed, single-use password reset tokens.
- Protection against CSV formula injection.

> **Important:** Never upload API keys, database passwords, or sensitive configuration files to GitHub. Add files containing secrets, such as `.env` or `config.php` where applicable, to `.gitignore`.

## 🗺️ Future Enhancements

- [ ] Owners can edit or remove their own listings.
- [ ] Pagination.
- [ ] Image resizing and thumbnail generation.

## 📄 License

This project is licensed under the **MIT License**.

See the `LICENSE` file for more information.

---

\<div align="center">

**Made with ❤️ for pets everywhere**

\</div>
