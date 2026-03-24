CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id VARCHAR(50),
  customer_name VARCHAR(100),
  customer_number VARCHAR(20),
  customer_email VARCHAR(100),
  company_name VARCHAR(100),
  company_email VARCHAR(100),
  company_address TEXT,
  gst_number VARCHAR(50),
  services VARCHAR(255),
  purchase_date DATE,
  expiry_date DATE,
  price DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE customers ADD status ENUM('active', 'inactive') DEFAULT 'active';

ALTER TABLE customers
ADD COLUMN username VARCHAR(50),
ADD COLUMN password VARCHAR(255),
ADD COLUMN renew_token VARCHAR(64),
ADD COLUMN payment_status VARCHAR(20) DEFAULT 'unpaid';

CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    invoice_number VARCHAR(50) NOT NULL,
    invoice_date DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_id VARCHAR(100) NOT NULL,
    pdf_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);
ALTER TABLE invoices ADD COLUMN cgst_amount DECIMAL(10,2) DEFAULT 0;
ALTER TABLE invoices ADD COLUMN sgst_amount DECIMAL(10,2) DEFAULT 0;
ALTER TABLE invoices ADD COLUMN subtotal DECIMAL(10,2) DEFAULT 0;
ALTER TABLE customers ADD out_of_state TINYINT(1) DEFAULT 0;
