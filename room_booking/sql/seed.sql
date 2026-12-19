-- Demo data. All demo accounts use the password: password123
INSERT INTO users (name, email, password_hash, role) VALUES
 ('Demo CR',            'cr@demo.edu',      '$2y$10$wEiM/CEg9.VDCMMkJS0wWuvZvOc3lDEN4cyUeuwfoF5wtrYty6qqG', 'cr'),
 ('Dr. Demo Professor', 'prof@demo.edu',    '$2y$10$wEiM/CEg9.VDCMMkJS0wWuvZvOc3lDEN4cyUeuwfoF5wtrYty6qqG', 'professor'),
 ('Dr. Second Professor','prof2@demo.edu',  '$2y$10$wEiM/CEg9.VDCMMkJS0wWuvZvOc3lDEN4cyUeuwfoF5wtrYty6qqG', 'professor'),
 ('Coordination Office','office@demo.edu',  '$2y$10$wEiM/CEg9.VDCMMkJS0wWuvZvOc3lDEN4cyUeuwfoF5wtrYty6qqG', 'office');

INSERT INTO rooms (name, capacity, location) VALUES
 ('LH-1', 80, 'CE Block, Ground floor'),
 ('LH-2', 60, 'CE Block, First floor'),
 ('LH-3', 40, 'CE Block, First floor'),
 ('Seminar Hall', 120, 'Main building');
