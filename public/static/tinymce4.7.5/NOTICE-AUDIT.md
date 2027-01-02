# TinyMCE vendored 4.7.5 — catatan audit (#16)

Versi 4.7.5 (2018) vendored dari upstream Laravue, dimuat
`resources/views/laravue.blade.php` + `spa.blade.php`. Di luar
pengelolaan dependensi: tidak terpantau Dependabot/CVE.

Status audit g3: avatar/placeholder eksternal sudah dicabut, tetapi
penggantian TinyMCE ke package manager versi terawat (atau
penghapusan demo editor) adalah perubahan besar yang mengubah
perilaku editor Vue 2 — menunggu keputusan Megan. Jangan menambah
fitur di atas versi ini; perlakukan konten editor sebagai tidak
tepercaya dan sanitasi di server.
