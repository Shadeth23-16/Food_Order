-- Clear old menu items and orders
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM menu_items;
DELETE FROM categories;

-- Reset auto increment for categories table
ALTER TABLE categories AUTO_INCREMENT = 1;

-- Insert categories
INSERT INTO categories (`name`, `description`) VALUES
('Main Dishes', 'Grilled and hearty main courses'),
('Rice Dishes', 'Traditional rice preparations'),
('Appetizers & Sides', 'Small bites and side dishes'),
('Burgers', 'Beef and veggie burgers'),
('Pizza', 'Classic and specialty pizzas'),
('Salads', 'Fresh salads and vegetables');

-- Insert 13 new menu items with proper category associations
INSERT INTO menu_items (category_id, name, description, price, image, is_available) VALUES
(1, 'Ugali Nyama Choma', 'Ugali cornmeal with grilled meat', 15000, 'images/ugali-nyama-choma.png', 1),
(1, 'Mishikaki', 'Grilled marinated meat skewers', 12000, 'images/mishikaki.png', 1),
(1, 'Mshikaki Kuku', 'Tender chicken skewers with spices', 14000, 'images/mshikaki-kuku.png', 1),
(2, 'Zanzibar Biryani', 'Aromatic spiced rice with meat - Island specialty', 16000, 'images/zanzibar-biryani.png', 1),
(2, 'Pilau', 'Fragrant rice cooked with spices and meat', 10000, 'images/pilau.png', 1),
(2, 'Wali wa Nazi', 'Creamy coconut rice', 9000, 'images/wali-wa-nazi.png', 1),
(2, 'Wali Maharage', 'Rice and beans - comfort food classic', 8000, 'images/wali-maharage.png', 1),
(2, 'Chapati Maharage', 'Chapati bread with beans - Traditional favorite', 8000, 'images/chapati-maharage.png', 1),
(3, 'Chipsi Mayai', 'Crispy chips with fried eggs and sauce', 7000, 'images/chipsi-mayai.png', 1),
(3, 'Mandazi', 'Golden fried dough pastries - sweet and savory', 3000, 'images/mandazi.png', 1),
(4, 'Veggie Burger', 'Delicious vegetable patty sandwich', 9000, 'images/veggie_burger.png', 1),
(5, 'Margherita Pizza', 'Fresh mozzarella, tomato, and basil pizza', 18000, 'images/margherita.png', 1),
(6, 'Fresh Salad', 'Crisp vegetables with tangy dressing', 6000, 'images/salad.png', 1);
