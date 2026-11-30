# System Architecture

```mermaid
flowchart TD
 Browser[Customer or Admin Browser] --> PHP[PHP Application]
 PHP --> Auth[Session Authentication and Role Checks]
 PHP --> Logic[Code Verification and Rewards Logic]
 Logic --> DB[(MySQL Database)]
 Auth --> DB
```

## Customer flow
Register → Login → Enter unique box code → Server locks code row → Checks unused status → Marks code used → Credits points → Writes transaction.

## Admin flow
Admin login → Dashboard → Generate unique codes → Manage reward catalogue → Review customers and code status.

## Security
Passwords are stored using PHP password hashing. SQL uses PDO prepared statements. Important forms use CSRF tokens. Customer and admin routes check session roles. Code redemption uses an InnoDB transaction and row lock to reduce race conditions.
