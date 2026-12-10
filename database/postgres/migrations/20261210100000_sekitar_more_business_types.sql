-- Additional hyperlocal business types: health, personal care, home services,
-- vehicle care, pets and general goods courier.
INSERT INTO "sek_account_type"
    ("type_code", "label_id", "label_en", "icon", "allows_presence", "allows_services", "sort_order", "is_active")
VALUES
    ('apotek', 'Apotek / Toko Obat', 'Pharmacy', 'local_pharmacy', 0, 0, 15, 1),
    ('petshop', 'Petshop / Grooming', 'Pet shop / Grooming', 'pets', 0, 0, 18, 1),
    ('katering', 'Katering / Kue', 'Catering / Bakery', 'cake', 0, 0, 25, 1),
    ('bengkel', 'Bengkel Motor / Mobil', 'Motor / Car workshop', 'car_repair', 0, 1, 32, 1),
    ('cuci_kendaraan', 'Cuci Mobil / Motor', 'Car / Motorcycle wash', 'local_car_wash', 0, 1, 35, 1),
    ('kurir_barang', 'Kurir Barang', 'Goods courier', 'local_shipping', 1, 1, 62, 1),
    ('klinik', 'Klinik / Dokter', 'Clinic / Doctor', 'medical_services', 1, 1, 65, 1),
    ('laundry', 'Laundry / Cuci Sepatu', 'Laundry / Shoe wash', 'local_laundry_service', 0, 1, 85, 1),
    ('salon', 'Salon / Barbershop', 'Salon / Barbershop', 'content_cut', 0, 1, 90, 1),
    ('teknisi', 'Servis AC / Listrik', 'AC / Electrical service', 'electrical_services', 1, 1, 95, 1)
ON CONFLICT ("type_code") DO NOTHING;
