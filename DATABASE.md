# Penyimpanan MySQL dan JSON

Aplikasi menyimpan tipe barang, unit, master komponen, pemecahan, dan pengembalian ke MySQL serta mencadangkannya ke JSON setiap kali data berubah. Snapshot lengkap, file JSON per modul, berkas akun lokal, dan penanda sinkronisasi tersimpan terpisah di `data/json/`. Berkas lama yang masih berada di root aplikasi tetap dapat dibaca untuk memudahkan pembaruan.

## Menjalankan di XAMPP

1. Nyalakan **MySQL** dari XAMPP Control Panel untuk memakai penyimpanan utama.
2. Buka aplikasi seperti biasa. Aplikasi membuat database `service` dan tabel yang diperlukan secara otomatis. Akun MySQL harus memiliki izin membuat database.
3. Jika MySQL tidak dapat dihubungi, aplikasi memakai salinan JSON melalui SQLite sementara. Perubahan tetap disimpan ke JSON dan diberi penanda untuk disinkronkan kembali ke MySQL pada koneksi berikutnya. Ekstensi PHP `PDO`, `pdo_mysql`, dan `pdo_sqlite` harus aktif.
4. Folder aplikasi harus dapat ditulisi oleh PHP agar penyimpanan JSON dan penanda sinkronisasi dapat diperbarui.

Secara bawaan, koneksi memakai `127.0.0.1`, database `service`, pengguna `root`, dan kata sandi kosong. Konfigurasi dapat diubah dengan environment variable `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.

Pada penggunaan pertama, data JSON lama mengisi database hanya jika tabel database masih kosong. Jika sebelumnya aplikasi sempat menyimpan perubahan saat MySQL mati, data JSON yang ditandai untuk sinkronisasi akan menjadi sumber pemulihan saat MySQL tersedia kembali.

## Pemulihan dan backup database

Jika database MySQL hilang setelah XAMPP diperbaiki, nyalakan kembali MySQL lalu buka aplikasi dan klik **Pulihkan / Backup Data**. Aplikasi otomatis membuat database dan tabel, mengisi database yang masih kosong dari snapshot JSON, lalu mengunduh backup `.sql`. Database yang sudah berisi data tidak ditimpa. Saat MySQL masih mati, tombol tersebut mengunduh snapshot `.json`; klik lagi setelah MySQL menyala untuk membuat/memulihkan MySQL dan mengunduh `.sql`. Admin dan karyawan dapat mengunduh backup; menu admin tetap berlabel **Pulihkan / Backup Data**, sedangkan menu karyawan hanya berlabel **Backup Data**.

File `.sql` adalah ekspor untuk pemulihan manual, bukan salinan langsung yang diperbarui setiap perubahan. Simpan file backup di lokasi yang aman.

## Login dan role pengguna

Saat pertama membuka `auth/login.php`, buat akun admin pertama. Halaman autentikasi ada di `auth/`, konfigurasi serta helper aplikasi ada di `config/`, halaman operasional ada di `dashboard/`, komponen tampilan bersama ada di `includes/`, dan endpoint dipisahkan di `api/`. Admin dapat membuka menu **Kelola User** untuk menambah, mengubah role, mengganti username/kata sandi, atau menghapus akun. Role yang tersedia adalah **admin** dan **karyawan**; keduanya dapat menggunakan halaman operasional dan mengunduh backup database, sedangkan pengelolaan akun tetap hanya tersedia untuk admin. Karyawan dapat mengubah username dan kata sandi akunnya sendiri melalui menu **Akun Saya**. Kata sandi disimpan sebagai hash, bukan teks biasa.

Akun disimpan di MySQL dan tetap tersedia pada mode cadangan lokal. Berikan username dan kata sandi kepada karyawan secara terpisah, lalu minta mereka mengganti kata sandi melalui admin bila diperlukan.

## Asisten SERA

SERA (Sahabat Elektronik & Reparasi Aset) tersedia sebagai panel chat di semua halaman. Panel tertutup saat halaman dibuka atau menu berpindah, dan dapat dibuka melalui tombol ikon SERA. Asisten dapat menjawab ringkasan jumlah tipe barang, unit, komponen, pengembalian, serta kondisi komponen dari database lokal, menyebutkan daftar nomor unit yang tercatat (atau pada tanggal tertentu jika tanggal ditanyakan), mencari nomor unit berdasarkan komponen dan tipe barang (misalnya, "nomor unit tipe laptop X yang ada pemecahan LCD"), dan memberi ringkasan harian jumlah unit masuk, komponen, dan pengembalian sesuai tanggal data di masing-masing modul. Pertanyaan dinormalisasi secara lokal untuk mengenali typo umum, bahasa sehari-hari, dan beberapa cara berbeda untuk menanyakan maksud yang sama; pemahaman tetap dibatasi pada topik dan data yang didukung aplikasi. Browser yang mendukung fitur suara akan membacakan sapaan dan jawaban SERA; tombol speaker di panel dapat digunakan untuk menyalakan atau mematikan suara. Jawaban dibuat oleh aplikasi sendiri dan data tidak dikirim ke layanan AI pihak ketiga.
