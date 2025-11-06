-- ya.sql
CREATE DATABASE IF NOT EXISTS hollow_threads CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE hollow_threads;

DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  firstname VARCHAR(50) NOT NULL,
  lastname VARCHAR(50) NOT NULL,
  age TINYINT NOT NULL,
  sex ENUM('male','female') NOT NULL,
  country VARCHAR(80) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index utile si tu veux rechercher par pays plus tard
CREATE INDEX idx_country ON users(country);
