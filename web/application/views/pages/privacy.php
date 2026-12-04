<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<main class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold tracking-tight text-slate-950">Kebijakan Privasi / Privacy Policy</h1>
    <p class="mt-2 text-sm text-slate-500">Versi 2026-12-04 · Berlaku sejak 4 Desember 2026</p>

    <section class="prose prose-slate mt-8 max-w-none">
        <h2 class="text-xl font-semibold text-slate-900">1. Data yang kami kumpulkan</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-700">
            <li><strong>Akun:</strong> email, nama tampilan, username, foto profil, akun bisnis, dan perangkat yang dipakai.</li>
            <li><strong>Verifikasi identitas (opsional):</strong> jenis dokumen (kartu identitas/e-KTP atau SIM), nomor dokumen, nama, tanggal lahir, foto dokumen, dan selfie memegang dokumen.</li>
            <li><strong>Verifikasi bisnis driver/kurir:</strong> STNK, foto kendaraan dengan plat nomor terlihat, selfie bersama kendaraan, dan plat nomor.</li>
            <li><strong>Layanan:</strong> pesan, media, kontak, order, ulasan, panggilan (termasuk diagnostik teknis), dan notifikasi.</li>
            <li><strong>Lokasi:</strong> hanya jika Anda mengaktifkan berbagi lokasi. Kami juga memeriksa indikasi lokasi palsu (mock GPS) untuk keamanan order.</li>
        </ul>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">2. Tujuan pemrosesan</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-700">
            <li>Menyediakan chat, panggilan, peta, posting, dan order.</li>
            <li>Memverifikasi identitas dan akun bisnis agar satu orang tidak memiliki banyak akun.</li>
            <li>Mencegah penipuan: jarak order dihitung di server, manipulasi jarak dicatat, lokasi palsu dapat memblokir driver sementara, dan driver dapat melaporkan tujuan yang tidak sesuai.</li>
            <li>Menampilkan badge terverifikasi dan menjaga kepercayaan antar pengguna.</li>
        </ul>
        <p class="mt-2 text-slate-700">Dokumen identitas dan kendaraan <strong>tidak</strong> digunakan untuk pemasaran, pelatihan model wajah, atau dibagikan ke pengguna lain.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">3. Dasar pemrosesan</h2>
        <p class="mt-2 text-slate-700">Verifikasi bersifat opsional dan diproses berdasarkan <strong>persetujuan eksplisit</strong> Anda saat mengirim pengajuan. Layanan lain diproses untuk melaksanakan perjanjian, memenuhi kewajiban hukum, dan kepentingan keamanan yang sah. Anda dapat menarik persetujuan kapan saja.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">4. Pemeriksaan oleh AI</h2>
        <p class="mt-2 text-slate-700">Untuk mempercepat pemeriksaan, dokumen dapat dikirim ke penyedia layanan AI yang dikonfigurasi operator (misalnya penyedia model visi melalui API). AI hanya memberi <strong>prasaran</strong>: hasil yang tidak jelas tetap ditinjau admin, dan keputusan akhir dapat diubah admin. Dokumen tidak kami gunakan untuk melatih model. Penyedia dapat memproses data di luar Indonesia sesuai kebijakan mereka; kirim permintaan ke kontak di bawah jika Anda ingin informasi penyedia yang sedang aktif.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">5. Masa simpan</h2>
        <ul class="mt-2 list-disc pl-6 text-slate-700">
            <li><strong>Dokumen identitas:</strong> dihapus otomatis maksimal <strong>90 hari</strong> setelah disetujui, <strong>30 hari</strong> setelah ditolak, atau <strong>180 hari</strong> jika masih menunggu.</li>
            <li><strong>Dokumen verifikasi bisnis (STNK, foto kendaraan, selfie):</strong> aturan yang sama, <strong>90/30/180 hari</strong>, lalu file dihapus dan hanya status verifikasi yang tersimpan.</li>
            <li>NIK/nomor dokumen lengkap dihapus setelah peninjauan; yang tersimpan hanya hash dan nomor tersamar.</li>
            <li>Status verifikasi, catatan audit (termasuk siapa admin yang membuka dokumen), dan riwayat keputusan disimpan selama akun aktif.</li>
            <li>Diagnostik panggilan bersifat teknis dan dihapus berkala (default 7 hari, maksimal 90 hari).</li>
        </ul>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">6. Siapa yang dapat melihat</h2>
        <p class="mt-2 text-slate-700">Dokumen hanya dapat dilihat oleh Anda dan admin yang berwenang. Setiap pembukaan dokumen dicatat dalam audit log. Dokumen tidak pernah tersedia di URL publik dan tautannya memerlukan sesi admin.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">7. Lokasi &amp; keamanan order</h2>
        <p class="mt-2 text-slate-700">Lokasi dipakai untuk menampilkan sekitar dan menjalankan order. Aplikasi mengirim tanda lokasi palsu, akurasi, kecepatan, dan arah. Sistem dapat menandai lokasi yang tidak wajar dan memblokir akun driver/kurir dari menerima order selama <strong>24 jam</strong>. Jarak dan durasi order dihitung di server, bukan dari aplikasi. Lokasi tidak dijual atau dibagikan untuk iklan.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">8. Keamanan</h2>
        <p class="mt-2 text-slate-700">Kami memakai penyimpanan privat, enkripsi nomor identitas, pembatasan akses admin, pencatatan audit, dan penghapusan dokumen otomatis. Meskipun demikian, tidak ada sistem yang 100% aman.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">9. Hak Anda</h2>
        <p class="mt-2 text-slate-700">Anda berhak mengakses, mengoreksi, menghapus data, menarik persetujuan, dan mengajukan keluhan. Gunakan tombol <strong>Tarik persetujuan &amp; hapus data</strong> di layar Verifikasi Identitas untuk identitas, atau hubungi kami untuk dokumen verifikasi bisnis. Penarikan persetujuan menghapus dokumen dan badge terkait.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">10. Kebocoran data</h2>
        <p class="mt-2 text-slate-700">Jika terjadi kebocoran data pribadi, kami akan memberitahukan Anda dan otoritas terkait dalam waktu maksimal 3×24 jam sesuai UU PDP.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">11. Anak</h2>
        <p class="mt-2 text-slate-700">Layanan ini tidak ditujukan untuk anak di bawah usia yang diizinkan hukum setempat tanpa persetujuan orang tua/wali.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">12. Perubahan</h2>
        <p class="mt-2 text-slate-700">Perubahan kebijakan akan diumumkan di halaman ini dan, jika material, melalui aplikasi. Jika versi berubah, persetujuan baru akan diminta saat Anda mengirim verifikasi berikutnya.</p>

        <h2 class="mt-6 text-xl font-semibold text-slate-900">13. Kontak &amp; perjanjian</h2>
        <p class="mt-2 text-slate-700">Pertanyaan atau permintaan hak subjek data: <a class="text-emerald-700 underline" href="mailto:privacy@ckamal.com">privacy@ckamal.com</a>. Penggunaan layanan juga tunduk pada <a class="text-emerald-700 underline" href="/terms">Syarat &amp; Ketentuan</a>, <a class="text-emerald-700 underline" href="/refund">Kebijakan Pengembalian Dana</a>, dan <a class="text-emerald-700 underline" href="/product-policy">Kebijakan Produk</a>.</p>

        <hr class="my-8 border-slate-200">
        <h2 class="text-xl font-semibold text-slate-900">English summary</h2>
        <p class="mt-2 text-sm text-slate-700">We process your identity document (ID card or driver’s license) and selfie only to verify your identity, and your vehicle registration (STNK), vehicle photo with plate, and selfie with the vehicle to verify a driver/courier business account. Processing is based on your explicit consent and is optional. An AI provider configured by the operator may pre-screen the documents; unclear results go to a human admin and the AI never trains models on your data. Identity and business documents are deleted within 90 days after approval, 30 days after rejection, or 180 days while pending. Only you and authorised admins can view documents, and every view is audited. We also detect mock GPS locations, may block a driver from accepting orders for 24 hours, and compute order distance on the server. You may access, correct, delete or withdraw consent at any time. Contact privacy@ckamal.com. The Indonesian text above governs.</p>
    </section>
</main>
