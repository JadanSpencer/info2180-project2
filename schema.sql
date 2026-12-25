CREATE DATABASE IF NOT EXISTS dolphin_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dolphin_crm;

CREATE TABLE IF NOT EXISTS Users (
    id         INTEGER AUTO_INCREMENT PRIMARY KEY,
    firstname  VARCHAR(50)  NOT NULL,
    lastname   VARCHAR(50)  NOT NULL,
    password   VARCHAR(255) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    role       VARCHAR(10)  NOT NULL DEFAULT 'Member',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS Contacts (
    id          INTEGER AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(10)  NOT NULL,
    firstname   VARCHAR(50)  NOT NULL,
    lastname    VARCHAR(50)  NOT NULL,
    email       VARCHAR(100) NOT NULL,
    telephone   VARCHAR(20)  NOT NULL,
    company     VARCHAR(100) NOT NULL,
    type        VARCHAR(20)  NOT NULL,
    assigned_to INTEGER      NOT NULL,
    created_by  INTEGER      NOT NULL,
    created_at  DATETIME     NOT NULL,
    updated_at  DATETIME     NOT NULL,
    FOREIGN KEY (assigned_to) REFERENCES Users(id),
    FOREIGN KEY (created_by)  REFERENCES Users(id)
);

CREATE TABLE IF NOT EXISTS Notes (
    id         INTEGER AUTO_INCREMENT PRIMARY KEY,
    contact_id INTEGER  NOT NULL,
    comment    TEXT     NOT NULL,
    created_by INTEGER  NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (contact_id) REFERENCES Contacts(id),
    FOREIGN KEY (created_by) REFERENCES Users(id)
);

-- Login: admin@project2.com / password123
INSERT IGNORE INTO Users (firstname, lastname, password, email, role)
VALUES ('System', 'Admin', '$2y$10$t5M6yri2ma/xCoI8wQIfa.k5OVMeNpmen84xW3Yn18yPI1o0navXa', 'admin@project2.com', 'Admin');
