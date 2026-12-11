-- Run this ONCE on your existing pet_adoption_db (instead of re-importing pet_adoption.sql)
ALTER TABLE pets ADD COLUMN status ENUM('available','adopted') NOT NULL DEFAULT 'available' AFTER image;
ALTER TABLE adoption_records ADD COLUMN adopter_ip VARCHAR(45) NULL AFTER pet_name;

-- Optional: fix the Bella sample data (she is a beagle, and the file is Bella.jpg)
UPDATE pets SET image='Bella.jpg', description='Playful beagle who loves fetch and long sniff-walks' WHERE name='Bella' AND species='Dog';
