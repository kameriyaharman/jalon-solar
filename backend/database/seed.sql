-- Master data for Jalon Solar Energy (prices from the website design; edit in Admin → Products)
SET NAMES utf8mb4;

INSERT IGNORE INTO settings (`key`,`value`) VALUES
('company_name','Jalon Solar Energy'),
('company_address','F-102, Alstonia Apartment, Sector P1, Greater Noida, UP-201310'),
('toll_free','1800 570 4555'),
('tech_support','92868 00955'),
('sales_phones','92868 00952 · 92868 00953 · 92868 00954'),
('company_email','jalonsolarenergyindiacompany@gmail.com'),
('company_whatsapp','919286800954'),
('company_gstin',''),
('min_video_seconds','60'),
('max_video_mb','500'),
('wa_provider','none'),
('wa_token',''),
('wa_phone_number_id',''),
('wa_verify_token',''),
('wa_mode','combined'),
('otp_dev_mode','1'),
('test_otp','1234'),
('warranty_prefix_rules','JSEHBD1248:60, JSEHBD6548:60, JSEHBD5524:60, JSEHDD5524:60, JSEHBD4224:60, JSEHBD3324:60, JSEHBD2512:60, JSEHBDIP6048:60, JSEHBDP1248:60, JSEHBDP6548:60, JSEINV1248:24, JSEINV6548:24, JSEINV5524:24, JSEINV4224:24, JSEINV3324:24, JSEINV2512:24, JSEINVP6548:24, JSEINVP1248:24, JSEINVIP6048:24, JSESD10:12, JSESD15:12, JSESD25:12, JSESD30:12, JSESD40:12, JSESD50:12, JSESD100:12'),
('warranty_sn_strict','1'),
('test_numbers','9810004471,9810011001,9810002190,9999900001'),
('otp_provider','none'),
('google_client_id',''),
('razorpay_key_id',''),
('razorpay_key_secret',''),
('delivery_free_above','25000'),
('delivery_charge','350'),
('dealer_discount_pct','18');

INSERT IGNORE INTO categories (id, slug, name_en, name_hi, subtitle_en, subtitle_hi, image, sort) VALUES
(1,'inverters','Hybrid Solar Inverters','हाइब्रिड सोलर इन्वर्टर','1.5 – 12 KW · MPPT','1.5 – 12 KW · MPPT','products/inverter-tall.jpg',1),
(2,'accessories','Solar Accessories','सोलर एक्सेसरीज़','Wires, MC4, earthing, MCCB','वायर, MC4, अर्थिंग, MCCB','products/mc4.jpg',2),
(3,'protection','Safety & Protection','सेफ्टी और प्रोटेक्शन','SPD, PV fuse, voltage protector','SPD, PV फ्यूज़, वोल्टेज प्रोटेक्टर','products/spd.jpg',3),
(4,'vfd','Jalon VFD','Jalon VFD','CHF100A · 2.2 – 22 KW','CHF100A · 2.2 – 22 KW','products/vfd.jpg',4);

INSERT IGNORE INTO products (slug, category_id, sub_group, name_en, name_hi, model, item_type, capacity, volt, serial_prefix, warranty_months, price, mrp, dealer_price, price_on_request, unit, tagline_en, tagline_hi, battery_type, best_for, specs, features, badge, image, hsn, is_bestseller, sort) VALUES
('jse-1-5kw-12v',1,'12V','JSE 1.5 KW-12V','JSE 1.5 KW-12V','JSE 1.5 KW-12V','Hybrid Solar Inverter','1.5 KW','12V','JSE15',24,13500,13500,11070,0,NULL,'Small home · 12V battery','छोटा घर · 12V बैटरी','Li-ion / lead-acid','Small home','{"Rated power":"1.5 KW","Battery voltage":"12V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","Output":"Pure sine wave"}','["MPPT solar charger","12V battery","Li-ion & lead-acid","Pure sine wave"]',NULL,'products/inverter-tall.jpg','8504',0,1),
('jse-2-5kw-12v',1,'12V','JSE 2.5 KW-12V','JSE 2.5 KW-12V','JSE 2.5 KW-12V','Hybrid Solar Inverter','2.5 KW','12V','JSEHBD2512',24,16500,16500,13530,0,NULL,'1–2 BHK · 12V battery','1–2 BHK · 12V बैटरी','Li-ion / lead-acid','1–2 BHK','{"Rated power":"2.5 KW","Battery voltage":"12V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","Output":"Pure sine wave"}','["MPPT solar charger","12V battery","Li-ion & lead-acid","Pure sine wave"]',NULL,'products/inverter-tall-2.jpg','8504',0,2),
('jse-4-0kw-24v',1,'24V','JSE 4.0 KW-24V','JSE 4.0 KW-24V','JSE 4.0 KW-24V','Hybrid Solar Inverter','4.0 KW','24V','JSEHBD4224',24,21000,21000,17220,0,NULL,'2–3 BHK · 24V battery','2–3 BHK · 24V बैटरी','Li-ion / lead-acid','2–3 BHK','{"Rated power":"4.0 KW","Battery voltage":"24V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","Output":"Pure sine wave"}','["MPPT solar charger","24V battery","Li-ion & lead-acid","Pure sine wave"]',NULL,'products/inverter-tall-3.jpg','8504',1,3),
('jse-5-5kw-24v',1,'24V','JSE 5.5 KW-24V','JSE 5.5 KW-24V','JSE 5.5 KW-24V','Hybrid Solar Inverter','5.5 KW','24V','JSEHBD5524',24,27000,27000,22140,0,NULL,'Home + shop · 24V','घर + दुकान · 24V','Li-ion / lead-acid','Home + shop','{"Model":"JSE 5.5 KW-24V","Rated power":"5.5 KW","Battery voltage":"24V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","PV input, efficiency, IP":"As per datasheet"}','["MPPT solar charger","24V battery","Li-ion & lead-acid","Pure sine wave"]','Bestseller','products/inverter-55.jpg','8504',1,4),
('jse-6-5kw-48v',1,'48V','JSE 6.5 KW-48V','JSE 6.5 KW-48V','JSE 6.5 KW-48V','Hybrid Solar Inverter','6.5 KW','48V','JSEHBD6548',24,31000,31000,25420,0,NULL,'Large home · 48V','बड़ा घर · 48V','Li-ion / lead-acid','Large home','{"Rated power":"6.5 KW","Battery voltage":"48V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","Output":"Pure sine wave"}','["MPPT solar charger","48V battery","Li-ion & lead-acid","Pure sine wave"]',NULL,'products/inverter-tall.jpg','8504',0,5),
('jse-6-5kw-48v-p',1,'48V','JSE 6.5 KW-48V/P','JSE 6.5 KW-48V/P','JSE 6.5 KW-48V/P','Hybrid Solar Inverter','6.5 KW','48V','JSEHBDP6548',24,34000,34000,27880,0,NULL,'Large home · 48V','बड़ा घर · 48V','Li-ion / lead-acid','Large home','{"Rated power":"6.5 KW","Battery voltage":"48V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid","Output":"Pure sine wave"}','["MPPT solar charger","48V battery","Li-ion & lead-acid","Parallel capable"]',NULL,'products/inverter-tall-2.jpg','8504',0,6),
('jse-mega-eco-3kw-24v-ip65',1,'24V','JSE MEGA-ECO 3KW 24V IP65','JSE MEGA-ECO 3KW 24V IP65','JSE MEGA-ECO 3KW 24V','Hybrid Solar Inverter','3 KW','24V','JSEM3',24,36000,36000,29520,0,NULL,'IP65 · 24V','IP65 · 24V','Li-ion / lead-acid','Outdoor / IP65','{"Rated power":"3 KW","Battery voltage":"24V DC","Protection":"IP65","Solar charge controller":"MPPT (inbuilt)"}','["IP65","MPPT solar charger","24V battery","Pure sine wave"]','IP65','products/inverter-wide.jpg','8504',1,7),
('jse-mega-eco-6kw-48v-ip65',1,'48V','JSE MEGA-ECO 6KW 48V IP65','JSE MEGA-ECO 6KW 48V IP65','JSE MEGA-ECO 6KW 48V','Hybrid Solar Inverter','6 KW','48V','JSEHBDIP6048',24,48000,48000,39360,0,NULL,'IP65 · 48V','IP65 · 48V','Li-ion / lead-acid','Outdoor / IP65','{"Rated power":"6 KW","Battery voltage":"48V DC","Protection":"IP65","Solar charge controller":"MPPT (inbuilt)"}','["IP65","MPPT solar charger","48V battery","Pure sine wave"]','IP65','products/inverter-wide.jpg','8504',0,8),
('jse-12kw-48v',1,'48V','JSE 12 KW-48V','JSE 12 KW-48V','JSE 12 KW-48V','Hybrid Solar Inverter','12 KW','48V','JSEHBD1248',24,61500,61500,50430,0,NULL,'Commercial · 48V','कमर्शियल · 48V','Li-ion / lead-acid','Commercial','{"Rated power":"12 KW","Battery voltage":"48V DC","Solar charge controller":"MPPT (inbuilt)","Battery type":"Lithium-ion / lead-acid"}','["MPPT solar charger","48V battery","Commercial","Pure sine wave"]','Commercial','products/inverter-tall-3.jpg','8504',1,9),
('earthing-wire',2,'earthing','Earthing wire','अर्थिंग वायर',NULL,'Earthing wire',NULL,NULL,NULL,0,9,9,7,0,'m',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/earthing-wire.jpg','8544',0,20),
('solar-earthing-kit',2,'earthing','Solar earthing kit','सोलर अर्थिंग किट',NULL,'Solar earthing kit',NULL,NULL,NULL,0,360,360,300,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/earthing-kit.jpg','8538',0,21),
('dc-mccb-160a',2,'dc_protection','DC MCCB 160A 2-pole','DC MCCB 160A 2-पोल',NULL,'DC MCCB',NULL,NULL,NULL,12,5200,5200,4260,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/dc-mccb.jpg','8536',0,22),
('dc-mcb',2,'dc_protection','DC MCB','DC MCB',NULL,'DC MCB',NULL,NULL,NULL,0,65,65,55,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/dc-mcb.jpg','8536',0,23),
('dc-wire',2,'wiring','DC wire (red / black)','DC वायर (लाल / काला)',NULL,'DC wire',NULL,NULL,NULL,0,45,45,37,0,'m',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/dc-wire.jpg','8544',0,24),
('mc4-connector',2,'wiring','MC4 connector (pair)','MC4 कनेक्टर (जोड़ी)',NULL,'MC4 connector',NULL,NULL,NULL,0,NULL,120,100,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/mc4.jpg','8536',0,25),
('acdb-dcdb',2,'distribution','ACDB & DCDB','ACDB और DCDB',NULL,'ACDB / DCDB',NULL,NULL,NULL,12,NULL,4200,3440,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/acdb-dcdb.jpg','8537',0,26),
('spd-ac-dc',3,'dc_protection','SPD AC & DC','SPD AC और DC',NULL,'SPD',NULL,NULL,NULL,0,300,300,250,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/spd.jpg','8535',0,30),
('dc-pv-fuse',3,'dc_protection','DC PV fuse','DC PV फ्यूज़',NULL,'DC PV fuse',NULL,NULL,NULL,0,120,120,100,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'products/pv-fuse.jpg','8536',0,31),
('voltage-protector',3,'protection','Over / under voltage protector','ओवर / अंडर वोल्टेज प्रोटेक्टर','OVP 5 KVA','Over / under voltage protector','5 KVA','230V','OVP',12,730,730,600,0,NULL,'Automatic over / under voltage and over load','ऑटोमैटिक ओवर / अंडर वोल्टेज और ओवर लोड',NULL,NULL,NULL,NULL,NULL,'products/voltage-protector.jpg','8536',0,32),
('jse-chf100a-2r2g-4',4,'up_to_5hp','JSE CHF100A-2R2G-4','JSE CHF100A-2R2G-4','CHF100A-2R2G-4','Jalon VFD','2.2 KW · 3 HP','415V','VFD',12,7000,7000,5740,0,NULL,'2.2 KW · 3 HP (G / P)','2.2 KW · 3 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"2.2 KW","Motor power":"3 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd.jpg','8504',0,40),
('jse-chf100a-3r7g-5r5p-4',4,'up_to_5hp','JSE CHF100A-3R7G/5R5P-4','JSE CHF100A-3R7G/5R5P-4','CHF100A-3R7G/5R5P-4','Jalon VFD','3.7 / 5.5 KW · 5 / 7.5 HP','415V','VFD',12,8500,8500,6970,0,NULL,'3.7 / 5.5 KW · 5 / 7.5 HP (G / P)','3.7 / 5.5 KW · 5 / 7.5 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"3.7 KW / 5.5 KW","Motor power":"5 HP / 7.5 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd-2.jpg','8504',0,41),
('jse-chf100a-5r5g-7r5p-4',4,'7_15hp','JSE CHF100A-5R5G/7R5P-4','JSE CHF100A-5R5G/7R5P-4','CHF100A-5R5G/7R5P-4','Jalon VFD','5.5 / 7.5 KW · 7.5 / 10 HP','415V','VFD',12,9500,9500,7790,0,NULL,'5.5 / 7.5 KW · 7.5 / 10 HP (G / P)','5.5 / 7.5 KW · 7.5 / 10 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"5.5 KW / 7.5 KW","Motor power":"7.5 HP / 10 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd.jpg','8504',0,42),
('jse-chf100a-7r5g-011p-4',4,'7_15hp','JSE CHF100A-7R5G/011P-4','JSE CHF100A-7R5G/011P-4','CHF100A-7R5G/011P-4','Jalon VFD','7.5 / 11 KW · 10 / 15 HP','415V','VFD',12,13500,13500,11070,0,NULL,'7.5 / 11 KW · 10 / 15 HP (G / P)','7.5 / 11 KW · 10 / 15 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"7.5 KW / 11 KW","Motor power":"10 HP / 15 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd-2.jpg','8504',0,43),
('jse-chf100a-011g-015p-4',4,'7_15hp','JSE CHF100A-011G/015P-4','JSE CHF100A-011G/015P-4','CHF100A-011G/015P-4','Jalon VFD','11 / 15 KW · 15 / 20 HP','415V','VFD',12,15500,15500,12710,0,NULL,'11 / 15 KW · 15 / 20 HP (G / P)','11 / 15 KW · 15 / 20 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"11 KW / 15 KW","Motor power":"15 HP / 20 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,'Popular','products/vfd.jpg','8504',0,44),
('jse-chf100a-015g-18-5p-4',4,'20_25hp','JSE CHF100A-015G/18.5P-4','JSE CHF100A-015G/18.5P-4','CHF100A-015G/18.5P-4','Jalon VFD','15 / 18.5 KW · 20 / 25 HP','415V','VFD',12,16500,16500,13530,0,NULL,'15 / 18.5 KW · 20 / 25 HP (G / P)','15 / 18.5 KW · 20 / 25 HP (G / P)',NULL,NULL,'{"Model":"CHF100A-015G/18.5P-4G/P","Series":"JSE CHF100A","Power capacity":"15 KW / 18.5 KW","Motor power":"20 HP / 25 HP","Output current":"30 A / 37 A","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Cooling":"Intelligent cooling design","Protection":"Overload, over voltage, over current & short circuit"}','["15 KW / 18.5 KW","20 HP / 25 HP","3-phase 415V","Vector / V-F control"]',NULL,'products/vfd-2.jpg','8504',0,45),
('jse-chf100a-18-5g-022p-4',4,'20_25hp','JSE CHF100A-18.5G/022P-4','JSE CHF100A-18.5G/022P-4','CHF100A-18.5G/022P-4','Jalon VFD','18.5 / 22 KW · 25 / 30 HP','415V','VFD',12,30000,30000,24600,0,NULL,'18.5 / 22 KW · 25 / 30 HP (G / P)','18.5 / 22 KW · 25 / 30 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"18.5 KW / 22 KW","Motor power":"25 HP / 30 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd.jpg','8504',0,46),
('jse-chf100a-22g-30p-4',4,'30hp_plus','JSE CHF100A-22G/30P-4','JSE CHF100A-22G/30P-4','CHF100A-22G/30P-4','Jalon VFD','22 / 30 KW · 30 / 40 HP','415V','VFD',12,33000,33000,27060,0,NULL,'22 / 30 KW · 30 / 40 HP (G / P)','22 / 30 KW · 30 / 40 HP (G / P)',NULL,NULL,'{"Series":"JSE CHF100A","Power capacity":"22 KW / 30 KW","Motor power":"30 HP / 40 HP","Input voltage":"3 Phase 415V AC","Control mode":"Vector control / V-F control","Frequency range":"0 – 400 Hz","Protection":"Overload, over voltage, over current & short circuit"}',NULL,NULL,'products/vfd-2.jpg','8504',0,47);

INSERT IGNORE INTO invalid_reasons (code,label_en,label_hi,sort) VALUES
('earthing_not_visible','Earthing kit not visible in installation video','इंस्टॉलेशन वीडियो में अर्थिंग किट नहीं दिखी',1),
('sn_mismatch','S.N. in video does not match the form','S.N. वीडियो और फॉर्म में अलग है',2),
('acdb_dcdb_missing','ACDB / DCDB box missing','ACDB / DCDB बॉक्स नहीं लगा',3),
('video_unclear','Video unclear / incomplete','वीडियो साफ़ नहीं / अधूरा है',4),
('duplicate_sn','Duplicate S.N. / already registered','डुप्लिकेट S.N. / पहले से रजिस्टर',5),
('other','Other','अन्य',99);

INSERT IGNORE INTO whatsapp_templates (tkey,lang,meta_template_name,body) VALUES
('verified','hi','warranty_verified_hi','✅ वारंटी वेरिफाई हो गई\nनमस्ते {{name}} जी,\nआपका {{item}} {{capacity}} · {{volt}}\nS.N. {{sn}}\nवारंटी: {{months}} महीने — {{till}} तक\nडीलर: {{dealer}}\nवारंटी कार्ड: {{card_url}}'),
('verified','en','warranty_verified_en','✅ Warranty verified\nDear {{name}},\nYour {{item}} {{capacity}} · {{volt}}\nS.N. {{sn}}\nWarranty: {{months}} months — valid till {{till}}\nDealer: {{dealer}}\nWarranty card: {{card_url}}'),
('invalid','hi','warranty_invalid_hi','❌ वारंटी इनवैलिड\nनमस्ते {{name}} जी,\nआपके {{item}} (S.N. {{sn}}) की वारंटी अभी मान्य नहीं हुई।\nकारण: {{reason}}\nकृपया अपने डीलर {{dealer}} से संपर्क करें।\nहेल्पलाइन: {{helpline}}'),
('invalid','en','warranty_invalid_en','❌ Warranty invalid\nDear {{name}},\nWarranty for your {{item}} (S.N. {{sn}}) is not valid yet.\nReason: {{reason}}\nPlease contact your dealer {{dealer}}.\nHelpline: {{helpline}}'),
('dealer_verified','hi','dealer_copy_verified','📋 Dealer copy\n{{wr_no}} वेरिफाई ✅\n{{name}} · {{capacity}} · {{volt}}\nS.N. {{sn}}\nWarranty till {{till}}'),
('dealer_verified','en','dealer_copy_verified','📋 Dealer copy\n{{wr_no}} verified ✅\n{{name}} · {{capacity}} · {{volt}}\nS.N. {{sn}}\nWarranty till {{till}}'),
('dealer_invalid','hi','dealer_copy_invalid','📋 Dealer copy\n{{wr_no}} इनवैलिड ❌\nकारण: {{reason}}\nApp में वीडियो दोबारा भेजें 👉 {{app_link}}'),
('dealer_invalid','en','dealer_copy_invalid','📋 Dealer copy\n{{wr_no}} invalid ❌\nReason: {{reason}}\nResend the video from the app 👉 {{app_link}}'),
('app_link','hi','partner_app_link','नमस्ते {{name}} जी, Jalon Solar Energy में आपका स्वागत है। ऐप डाउनलोड करें और अपने मोबाइल नंबर {{mobile}} से लॉगिन करें: {{app_link}}'),
('app_link','en','partner_app_link','Hello {{name}}, welcome to Jalon Solar Energy. Download the app and log in with your mobile number {{mobile}}: {{app_link}}');

INSERT IGNORE INTO stores (id,name,address,pincode,phone,lat,lng) VALUES
(1,'Jalon Solar Energy — Greater Noida','F-102, Alstonia Apartment, Sector P1, Greater Noida, UP','201310','1800 570 4555',28.4744,77.5040);

INSERT IGNORE INTO downloads (id,title_en,title_hi,subtitle,file,dealer_only,sort) VALUES
(1,'Product catalogue 2026','प्रोडक्ट कैटलॉग 2026','All inverters & accessories',NULL,0,1),
(2,'JSE 5.5 KW user manual','JSE 5.5 KW यूज़र मैनुअल','Installation & settings',NULL,0,2),
(3,'Error code guide','एरर कोड गाइड','E-01 to E-20',NULL,0,3),
(4,'Warranty policy','वारंटी पॉलिसी','Terms & process',NULL,0,4),
(5,'Dealer price list','डीलर प्राइस लिस्ट','Dealers only',NULL,1,5);

INSERT IGNORE INTO schemes (id,title,description,target_amount,bonus_pct,starts_on,ends_on) VALUES
(1,'Monthly purchase scheme','5 lakh purchase → extra 2%',500000,2,'2026-01-01','2027-12-31');
