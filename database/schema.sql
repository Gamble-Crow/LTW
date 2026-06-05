






DROP TABLE IF EXISTS follow_up_tasks;
DROP TABLE IF EXISTS interactions;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS customer_types;
DROP TABLE IF EXISTS users;




CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) UNIQUE,
    role           ENUM('admin','staff')      NOT NULL,
    status         ENUM('active','inactive')  NOT NULL DEFAULT 'active',
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE customer_types (
    type_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name    VARCHAR(100) NOT NULL UNIQUE,
    description  VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE customers (
    customer_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name         VARCHAR(100) NOT NULL,
    phone             VARCHAR(20)  NOT NULL UNIQUE,
    email             VARCHAR(100) UNIQUE,
    gender            ENUM('male','female','other'),
    date_of_birth     DATE,
    address           VARCHAR(255),
    type_id           INT UNSIGNED,
    assigned_user_id  INT UNSIGNED,
    status            ENUM('active','inactive') DEFAULT 'active',
    note              TEXT,
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        DATETIME DEFAULT NULL,
    CONSTRAINT fk_customers_type
        FOREIGN KEY (type_id) REFERENCES customer_types(type_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_customers_assigned_user
        FOREIGN KEY (assigned_user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_customers_phone  (phone),
    INDEX idx_customers_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE interactions (
    interaction_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id         INT UNSIGNED NOT NULL,
    user_id             INT UNSIGNED NOT NULL,
    interaction_type    ENUM('call','email','meeting','chat','other','transaction') NOT NULL,
    interaction_time    DATETIME NOT NULL,
    content             TEXT     NOT NULL,
    result              VARCHAR(255),
    next_followup_date  DATETIME,
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_interactions_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_interactions_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE follow_up_tasks (
    task_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id       INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    interaction_id    INT UNSIGNED DEFAULT NULL,
    task_title        VARCHAR(150) NOT NULL,
    task_description  TEXT,
    due_date          DATETIME NOT NULL,
    task_status       ENUM('pending','done','cancelled') DEFAULT 'pending',
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_tasks_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_interaction
        FOREIGN KEY (interaction_id) REFERENCES interactions(interaction_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_tasks_due_status (due_date, task_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
