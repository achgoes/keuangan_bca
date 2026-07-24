use dbku;
show databases;
show tables;
select * from myuser;
create table myuserv2 (
id int PRIMARY key auto_increment,
user char (10),
pass char (10),
role varchar (20) NOT NULL DEFAULT 'user'
)
ALTER TABLE myuserv2
RENAME COLUMN pass TO password;

-- Tambahkan kolom role jika tabel myuserv2 sudah ada sebelumnya
-- ALTER TABLE myuserv2 ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user';

insert into myuserv2 (user,password,role) values ('arinul','wachid','admin');
select * from myuserv2;
update myuserv2 set password = '1' where id=2;
truncate table myuserv2;
CREATE TABLE keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    uang_masuk BIGINT DEFAULT 0,
    uang_keluar BIGINT DEFAULT 0
);

select * from keuangan;
describe keuangan;

INSERT INTO keuangan (tanggal, keterangan, uang_masuk, uang_keluar) VALUES
('2026-06-01', 'Gaji Bulanan', 5000000, 0),
('2026-06-02', 'Beli BBM', 0, 150000),
('2026-06-03', 'Belanja Bulanan', 0, 750000),
('2026-06-05', 'Bonus Proyek', 1250000, 0),
('2026-06-06', 'Makan Siang', 0, 50000),
('2026-06-08', 'Freelance Website', 2000000, 0),
('2026-06-10', 'Bayar Listrik', 0, 350000),
('2026-06-12', 'Bayar Internet', 0, 300000),
('2026-06-15', 'Penjualan Barang', 450000, 0),
('2026-06-18', 'Beli Pulsa', 0, 100000),
('2026-06-20', 'Dividen Saham', 800000, 0),
('2026-06-22', 'Belanja Kebutuhan', 0, 450000),
('2026-06-25', 'Servis Motor', 0, 275000),
('2026-06-27', 'Hadiah', 1000000, 0),
('2026-06-28', 'Ngopi Bersama Teman', 0, 80000);

INSERT INTO keuangan (tanggal, keterangan, uang_masuk, uang_keluar) VALUES 
('2026-05-28', 'Ngopi Bersama Teman', 0, 80000);
truncate table keuangan;

CREATE TABLE pinjam (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255),
    asal_pinjam VARCHAR(100),
    jumlah BIGINT
);

ALTER TABLE pinjam 
MODIFY asal_pinjam ENUM('Orang', 'Bank Jago', 'Bank BCA', 'Bank SeaBank', 'Bank BRI', 'DANA', 'GoPay') NOT NULL;
describe pinjam;
truncate table pinjam;
select * from pinjam;
update pinjam set keterangan = 'Bayar Paylater 84 Ribu dari sisa saldo 954rb an' where id = 1;

ALTER TABLE keuangan ADD user_id INT(20) NOT NULL AFTER id;
ALTER TABLE pinjam ADD user_id INT(20) NOT NULL AFTER id;

SELECT keuangan.*, myuserv2.user 
FROM keuangan 
JOIN myuserv2 ON keuangan.user_id = myuserv2.id;

select * from pinjam where user_id = '1';