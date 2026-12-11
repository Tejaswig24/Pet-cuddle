CREATE TABLE IF NOT EXISTS pets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(50) NOT NULL,
  age VARCHAR(30),
  description TEXT,
  image VARCHAR(255),
  status ENUM('available','adopted') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  breed VARCHAR(80) NOT NULL DEFAULT '',
  gender VARCHAR(10) NOT NULL DEFAULT '',
  size VARCHAR(10) NOT NULL DEFAULT '',
  color VARCHAR(50) NOT NULL DEFAULT '',
  city VARCHAR(100) NOT NULL DEFAULT '',
  vaccinated TINYINT(1) NOT NULL DEFAULT 0,
  neutered TINYINT(1) NOT NULL DEFAULT 0,
  good_with_kids TINYINT(1) NOT NULL DEFAULT 0,
  health_notes TEXT NULL,
  contact_name VARCHAR(100) NOT NULL DEFAULT '',
  contact_phone VARCHAR(30) NOT NULL DEFAULT '',
  contact_email VARCHAR(150) NOT NULL DEFAULT '',
  owner_id INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS adoption_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pet_id INT,
  pet_name VARCHAR(100),
  adopter_ip VARCHAR(45),
  adopter_name VARCHAR(255),
  adopter_feedback TEXT,
  adopted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) UNIQUE NOT NULL,
  pwdhash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  pwdhash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS adoption_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pet_id INT NOT NULL,
  pet_name VARCHAR(100),
  requester_id INT NOT NULL,
  requester_name VARCHAR(100),
  requester_email VARCHAR(150),
  requester_phone VARCHAR(30),
  message TEXT,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decided_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_req_pet (pet_id),
  INDEX idx_req_user (requester_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reset_token (token_hash),
  INDEX idx_reset_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample pets (only inserted if the pets table is empty, so re-importing never duplicates them)
-- Replace the placeholder contact details with real ones.
INSERT INTO pets (name,species,breed,gender,age,size,color,city,description,vaccinated,neutered,good_with_kids,health_notes,contact_name,contact_phone,contact_email,image)
SELECT * FROM (
  SELECT 'Bella' AS name,'Dog' AS species,'Beagle' AS breed,'Female' AS gender,'2 years' AS age,'Medium' AS size,'Brown, black and white' AS color,'Bengaluru' AS city,
         'Playful beagle who loves fetch and long sniff-walks. Bella is friendly, curious and great with people. She needs a daily walk and plenty of attention.' AS description,
         1 AS vaccinated,1 AS neutered,1 AS good_with_kids,'Fully vaccinated and dewormed. No known health issues.' AS health_notes,
         'Pet Cuddle Rescue Team' AS contact_name,'+91 90000 00000' AS contact_phone,'rescue@petcuddle.example' AS contact_email,'Bella.jpg' AS image
  UNION ALL SELECT 'Milo','Cat','Tabby','Male','1 year','Small','Grey tabby','Bengaluru','Curious tabby who loves naps in sunny spots and chasing toy mice. Quiet, gentle and easy to care for.',1,0,1,'Vaccinated. Needs to be neutered.','Pet Cuddle Rescue Team','+91 90000 00000','rescue@petcuddle.example','milo.jpg'
  UNION ALL SELECT 'Luna','Dog','Indian Pariah','Female','3 years','Medium','Golden','Bengaluru','Friendly companion who is good with kids and other dogs. Loyal, alert and very easy to train.',1,1,1,'Vaccinated and spayed.','Pet Cuddle Rescue Team','+91 90000 00000','rescue@petcuddle.example','luna.jpg'
  UNION ALL SELECT 'Oliver','Cat','Domestic Shorthair','Male','6 months','Small','Orange','Bengaluru','Tiny, very affectionate kitten who loves cuddles and playing with string. Perfect for a loving home.',0,0,1,'First vaccine due soon.','Pet Cuddle Rescue Team','+91 90000 00000','rescue@petcuddle.example','oliver.jpg'
) AS sample
WHERE NOT EXISTS (SELECT 1 FROM pets);

-- Admin user (username: admin, password: admin123)
-- CHANGE THIS PASSWORD after first login. The hash is upgraded to bcrypt automatically on login.
INSERT IGNORE INTO admin_users (username, pwdhash) VALUES ('admin', '29704b5f6e19ccea$b70f11a00017e097f96b39b837f740a9941f9df40db37a0097704d332f9e8958');
