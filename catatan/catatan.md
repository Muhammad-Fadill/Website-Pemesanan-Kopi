<!-- Untuk verivikasi masuk -->
git config --global user.name "nama_github_user"

<!-- untuk verivikasi email -->
git config --global user.email "email_kamu@gmail.com"

<!-- Buat branch baru -->
git checkout -b fadil

<!-- untuk tandai perubahan -->
git add . 

<!-- untuk membuat massage perubahan -->
git commit -m "Menambahkan catatan perintah git"

<!-- untuk mengupload ke branch yang di tentukan -->
git push -u origin fadil

<!-- cara upload dari branch mu ke main -->
git push origin fadil:main

<!-- untuk mengambil kode yang sudah di update oleh tim mu -->
git pull origin main
