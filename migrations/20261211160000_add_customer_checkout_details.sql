ALTER TABLE customer ADD COLUMN email TEXT NULL;
ALTER TABLE customer ADD COLUMN user_id INTEGER NULL REFERENCES user(id) ON DELETE SET NULL;

CREATE UNIQUE INDEX idx_customer_user_id ON customer(user_id);
