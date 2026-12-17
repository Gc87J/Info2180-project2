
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
    -- Unique ID for each user.
    id INT AUTO_INCREMENT PRIMARY KEY,
    -- User's first name.
    firstname VARCHAR(100) NOT NULL,
    -- User's last name.
    lastname VARCHAR(100) NOT NULL,
    -- Hashed password used for login authentication.
    password VARCHAR(255) NOT NULL,
   -- User's email address. Each email must be unique.
    email VARCHAR(150) NOT NULL UNIQUE,
   -- User's role: Admin or Member.
    role VARCHAR(20) NOT NULL DEFAULT 'Member',
   -- Date and time the user account was created.
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


/* Contacts Table
   Stores contact information, including their assigned
   user, the user who created the contact and timestamps.
*/

CREATE TABLE IF NOT EXISTS contacts (
   -- Unique ID for each contact.
    id INT AUTO_INCREMENT PRIMARY KEY,
   -- Contact's title
    title VARCHAR(20) NOT NULL,
   -- Contact's first name.
    firstname VARCHAR(100) NOT NULL,
   -- Contact's last name.
    lastname VARCHAR(100) NOT NULL,
    -- Contact's email address.
    email VARCHAR(150) NOT NULL,
    -- Contact's telephone number.
    telephone VARCHAR(30) NOT NULL,
   -- Name of the company associated with the contact.
    company VARCHAR(150) NOT NULL,
    -- Contact type: Sales Lead or Support.
    type VARCHAR(30) NOT NULL,
   -- ID of the user currently assigned to this contact.
    assigned_to INT NOT NULL,
    -- ID of the user who created this contact.
    created_by INT NOT NULL,
    -- Date and time the contact was created.
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    -- Date and time the contact was last updated.
    -- Automatically changes when the contact is updated.
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- Establish relationship with the users table.
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;


/* Notes Table
   Stores notes added to contacts and identifies
   the user who created each note.
*/

CREATE TABLE IF NOT EXISTS notes (
    -- Unique ID for each note. 
    id INT AUTO_INCREMENT PRIMARY KEY,
    -- ID of the contact that the note belongs to.
    contact_id INT NOT NULL,
    -- The note or comment.
    comment TEXT NOT NULL,
    -- ID of the user who created the note.
    created_by INT NOT NULL,
    -- Date and time the note was added.
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Establish relationships with contacts and users.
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
    '$2y$10$7s3O3eOuStkDVne6XYkwzOZxzbFj67yT6jFwlqJ1Mvja3clkVMBOu',
    'Admin'
);
