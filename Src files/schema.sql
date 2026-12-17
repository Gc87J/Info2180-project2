
/*
 * INFO2180 Project 2
 * Dolphin CRM Database
 * Created by: Chiantina Lawrence
 *
 * This file creates the dolphin_crm database,
 * its three required tables and the default
 * administrator account.
 */

CREATE DATABASE IF NOT EXISTS dolphin_crm;

USE dolphin_crm;


/* Users Table
   Stores user information, login credentials and roles.
   Users can have either an Admin or Member role.
*/

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    role VARCHAR(20) NOT NULL DEFAULT 'Member',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


/* Contacts Table
   Stores contact information, including their assigned
   user, the user who created the contact and timestamps.
*/

CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(20) NOT NULL,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    company VARCHAR(150) NOT NULL,
    type VARCHAR(30) NOT NULL,
    assigned_to INT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;


/* Notes Table
   Stores notes added to contacts and identifies
   the user who created each note.
*/

CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (contact_id) REFERENCES contacts(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;


/* Default Administrator Account
   Email: admin@project2.com
   Password: password123
   The password is stored as a secure hash.
*/

INSERT IGNORE INTO users (
    firstname, lastname, email, password, role
)
VALUES (
    'Admin',
    'User',
    'admin@project2.com',
    '$2y$12$L.ZC5u.YQ1LAAt7BKZHwpOhYdPPsW1KSrC9C7qC4yT5pDcWFswY/6',
    'Admin'
);
