

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS payment;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS administrator;
DROP TABLE IF EXISTS employee;
DROP TABLE IF EXISTS customer;
DROP TABLE IF EXISTS room;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
    user_id        INT PRIMARY KEY,
    user_name      VARCHAR(100) NOT NULL,
    nid            VARCHAR(20)  NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('customer','employee','admin') NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customer (
    customer_id INT PRIMARY KEY,
    email       VARCHAR(100) UNIQUE,
    phone       VARCHAR(20),
    address     VARCHAR(255),
    CONSTRAINT fk_customer_user
      FOREIGN KEY (customer_id) REFERENCES users(user_id)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE employee (
    emp_id     INT PRIMARY KEY,
    job_role   VARCHAR(50),
    phone_no   VARCHAR(20),
    hire_date  DATE,
    status     VARCHAR(20),
    CONSTRAINT fk_employee_user
      FOREIGN KEY (emp_id) REFERENCES users(user_id)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE administrator (
    admin_id  INT PRIMARY KEY,
    username  VARCHAR(100) UNIQUE NOT NULL,
    CONSTRAINT fk_admin_employee
      FOREIGN KEY (admin_id) REFERENCES employee(emp_id)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE room (
    room_id  INT PRIMARY KEY,
    type     VARCHAR(50),
    price    DECIMAL(10,2) NOT NULL,
    place    VARCHAR(50),
    number   INT NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE reservation (
    reservation_id INT PRIMARY KEY,
    customer_id    INT NOT NULL,
    room_id        INT NOT NULL,
    check_in_date  DATE NOT NULL,
    check_out_date DATE NOT NULL,
    total_amount   DECIMAL(10,2) NOT NULL,
    status         ENUM('pending','confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'pending',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_res_customer
      FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
      ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_res_room
      FOREIGN KEY (room_id) REFERENCES room(room_id)
      ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT chk_dates CHECK (check_out_date > check_in_date)
) ENGINE=InnoDB;

CREATE TABLE payment (
    payment_id     INT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    method         ENUM('cash','card','bkash','nagad','rocket','bank') NOT NULL,
    payment_date   DATE NOT NULL,
    status         ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    approved_by    INT NULL,

    CONSTRAINT fk_pay_res
      FOREIGN KEY (reservation_id) REFERENCES reservation(reservation_id)
      ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_pay_admin
      FOREIGN KEY (approved_by) REFERENCES administrator(admin_id)
      ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feedback (
    review_id    INT PRIMARY KEY,
    customer_id  INT NOT NULL,
    rating       INT NOT NULL,
    comment      TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_feedback_customer
      FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
      ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;



