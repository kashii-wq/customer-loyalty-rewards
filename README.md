# BoxBonus — Customer Loyalty Rewards System

MCA Assignment 2 project built using PHP 8, MySQL, HTML, CSS and JavaScript. The application is designed to run locally using XAMPP.

## Features

- Customer registration and login.
- Unique, one-time product reward codes.
- Purchase code verification and point crediting.
- Customer points balance and transaction history.
- Reward catalogue and reward redemption.
- Separate admin dashboard.
- Customer management and reward code generation.
- Password hashing, prepared statements, CSRF tokens and role checks.

## Technologies Used

- PHP 8+
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP

## Requirements

- XAMPP with Apache and MySQL.
- PHP 8 or later.
- Web browser.

## Installation

1. Copy the project folder to `C:\xampp\htdocs\customer-loyalty-rewards`.
2. Start Apache and MySQL from XAMPP.
3. Open `http://localhost/phpmyadmin`.
4. Import the `database.sql` file.
5. Configure database settings in `config.php` if required.
6. Complete the local administrator setup using the provided setup instructions.
7. Open `http://localhost/customer-loyalty-rewards/`.

Do not expose setup scripts or default credentials in a public deployment.

## Customer Demo

Register a customer through the Register page. The administrator can generate product reward codes from the Codes section. Customers can verify a generated code to receive loyalty points.

Customers can also view available rewards and redeem rewards when they have sufficient points.

## Testing

Refer to `MANUAL_TESTS.md` for the documented manual testing procedures and results.

## Assumptions and Architecture

Refer to the following documentation:

- `ASSUMPTIONS.md`
- `ARCHITECTURE.md`
- `AI_LOG.md`

## Limitations

This is an educational prototype. Admin password change, email verification, password reset, product batch tracking, fulfilment workflow and production deployment hardening are not implemented.

The application is intended for local academic demonstration and should not be deployed publicly without additional security improvements.