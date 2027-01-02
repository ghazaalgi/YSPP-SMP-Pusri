-- Dijalankan oleh MariaDB pada inisialisasi volume baru saja.
UPDATE setting SET setting_value='a:2:{s:5:"theme";s:4:"yspp";s:3:"css";s:34:"template/yspp/assets/css/style.css";}'
WHERE setting_name='template' AND setting_value='a:2:{s:5:"theme";s:7:"default";s:3:"css";s:26:"template/default/style.css";}';
UPDATE setting SET setting_value='s:5:"id_ID";'
WHERE setting_name='default_lang' AND setting_value='s:5:"en_US";';
UPDATE setting SET setting_value='s:22:"Perpustakaan SMP Pusri";'
WHERE setting_name='library_name' AND setting_value='s:7:"Senayan";';
-- Tambahan untuk instalasi baru. Kebijakan tipe lama tetap dipertahankan.
UPDATE mst_location SET location_name='Perpustakaan Utama' WHERE location_id='SL' AND location_name='My Library';
INSERT INTO mst_coll_type (coll_type_name,input_date,last_update)
SELECT 'Sirkulasi',CURRENT_DATE,CURRENT_DATE FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM mst_coll_type WHERE coll_type_name='Sirkulasi');
INSERT INTO mst_member_type
(member_type_name,loan_limit,loan_periode,enable_reserve,reserve_limit,member_periode,reborrow_limit,fine_each_day,grace_periode,input_date,last_update)
SELECT c.nama,
 CASE c.nama WHEN 'Alumni' THEN 0 WHEN 'Guru' THEN 5 ELSE 2 END,
 CASE c.nama WHEN 'Guru' THEN 14 ELSE 7 END,
 IF(c.nama='Alumni',0,s.enable_reserve), IF(c.nama='Alumni',0,s.reserve_limit),
 s.member_periode, IF(c.nama='Alumni',0,s.reborrow_limit),0,s.grace_periode,CURRENT_DATE,CURRENT_DATE
FROM (SELECT 'Kelas 7' nama UNION ALL SELECT 'Kelas 8' UNION ALL SELECT 'Kelas 9' UNION ALL SELECT 'Guru' UNION ALL SELECT 'Alumni') c
JOIN mst_member_type s ON s.member_type_name='Standard'
WHERE NOT EXISTS (SELECT 1 FROM mst_member_type m WHERE m.member_type_name=c.nama);
