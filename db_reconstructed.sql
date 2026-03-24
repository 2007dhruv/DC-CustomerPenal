-- Reconstructed SQL schema for your project
CREATE DATABASE IF NOT EXISTS `designclube_penal`;
USE `designclube_penal`;

CREATE TABLE `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_number` VARCHAR(20) NOT NULL,
  `customer_email` VARCHAR(100) NOT NULL,
  `company_name` VARCHAR(100) NOT NULL,
  `company_email` VARCHAR(100) NOT NULL,
  `company_address` VARCHAR(255) NOT NULL,
  `gst_number` VARCHAR(30),
  `services` VARCHAR(255) NOT NULL,
  `purchase_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `payment_status` VARCHAR(20) DEFAULT 'unpaid',
  `renew_token` VARCHAR(64),
  `out_of_state` TINYINT(1) DEFAULT 0,
  `status` VARCHAR(20) DEFAULT 'active'
);

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(50) NOT NULL,
  `middle_name` VARCHAR(50),
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL
);

CREATE TABLE `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `invoice_date` DATE NOT NULL,
  `status` VARCHAR(20) DEFAULT 'unpaid',
  `cgst_amount` DECIMAL(10,2) DEFAULT 0,
  `sgst_amount` DECIMAL(10,2) DEFAULT 0,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `igst_amount` DECIMAL(10,2) DEFAULT 0,
  `description` TEXT
);

CREATE TABLE `external_customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(100),
  `company_name` VARCHAR(100),
  `company_address` VARCHAR(255),
  `gst_number` VARCHAR(30),
  `out_of_state` TINYINT(1) DEFAULT 0
);

CREATE TABLE `mail_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `expiry_date` DATE NOT NULL,
  `mail_type` VARCHAR(20) NOT NULL,
  `sent_at` DATETIME NOT NULL
);