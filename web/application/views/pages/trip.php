<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_en = isset($lang) && $lang === 'en';
$token = isset($trip_token) ? (string) $trip_token : '';
?>
<main class="mx-auto max-w-lg px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-white/10 bg-[#071a16] p-6 shadow-2xl">
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-300"><?php echo $is_en ? 'Live trip status' : 'Status perjalanan'; ?></p>
        <h1 class="mt-2 text-2xl font-bold text-white"><?php echo $is_en ? 'Trip Tracker' : 'Lacak Perjalanan'; ?></h1>
        <div id="trip-card" class="mt-5 space-y-3 text-sm text-slate-300">
            <p><?php echo $is_en ? 'Loading trip status…' : 'Memuat status perjalanan…'; ?></p>
        </div>
        <a href="/" class="mt-6 inline-flex items-center justify-center rounded-full bg-emerald-500 px-5 py-2.5 text-sm font-bold text-emerald-950">ByDerr</a>
    </div>
</main>
<script>
(function () {
    var token = <?php echo json_encode($token); ?>;
    var isEn = <?php echo $is_en ? 'true' : 'false'; ?>;
    var card = document.getElementById('trip-card');
    var labels = {
        menunggu: isEn ? 'Waiting for driver' : 'Menunggu driver',
        ditugaskan: isEn ? 'Driver assigned' : 'Driver ditugaskan',
        menuju_pickup: isEn ? 'Driver heading to pickup' : 'Driver menuju titik jemput',
        diambil: isEn ? 'Passenger/item picked up' : 'Sudah dijemput/diambil',
        picked: isEn ? 'On the way' : 'Dalam perjalanan',
        mengantar: isEn ? 'On the way' : 'Sedang diantar',
        delivering: isEn ? 'On the way' : 'Sedang diantar',
        selesai: isEn ? 'Completed' : 'Selesai',
        completed: isEn ? 'Completed' : 'Selesai',
        dibatalkan: isEn ? 'Cancelled' : 'Dibatalkan',
        cancelled: isEn ? 'Cancelled' : 'Dibatalkan',
        ditolak: isEn ? 'Declined' : 'Ditolak'
    };
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function load() {
        fetch('/api/v1/safety/trip/' + encodeURIComponent(token), {cache: 'no-store'})
            .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, body: j}; }); })
            .then(function (res) {
                if (!res.ok || !res.body || !res.body.order_code) {
                    card.innerHTML = '<p class="text-rose-300">' + (isEn ? 'This trip link is invalid or has expired.' : 'Tautan perjalanan tidak valid atau sudah kedaluwarsa.') + '</p>';
                    return;
                }
                var d = res.body;
                var status = labels[d.order_status] || d.order_status || (isEn ? 'Active' : 'Aktif');
                var rows = [
                    [isEn ? 'Order' : 'Order', d.order_code],
                    [isEn ? 'Status' : 'Status', status],
                    [isEn ? 'Destination' : 'Tujuan', d.destination || '-'],
                    [isEn ? 'Shared by' : 'Dibagikan oleh', d.owner_name || '-'],
                    [isEn ? 'Last update' : 'Terakhir diperbarui', (d.updated_at || '').replace('T', ' ').replace('Z', ' UTC')]
                ];
                if (d.last_lat != null && d.last_lng != null) {
                    rows.push([isEn ? 'Last seen' : 'Lokasi terakhir', d.last_seen_at ? d.last_seen_at.replace('T', ' ') : '']);
                }
                var html = rows.map(function (r) {
                    return '<div class="flex items-start justify-between gap-4 border-b border-white/5 pb-2"><span class="text-slate-400">' + esc(r[0]) + '</span><span class="text-right font-semibold text-white">' + esc(r[1]) + '</span></div>';
                }).join('');
                if (d.last_lat != null && d.last_lng != null) {
                    html += '<a class="mt-2 inline-flex rounded-full bg-emerald-500 px-4 py-2 text-xs font-bold text-emerald-950" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + encodeURIComponent(d.last_lat + ',' + d.last_lng) + '">' + (isEn ? 'Open last location' : 'Buka lokasi terakhir') + '</a>';
                }
                html += '<p class="pt-2 text-xs text-slate-500">' + (isEn ? 'Updates automatically. Link expires in 12 hours.' : 'Diperbarui otomatis. Tautan berlaku 12 jam.') + '</p>';
                card.innerHTML = html;
            })
            .catch(function () {
                card.innerHTML = '<p class="text-rose-300">' + (isEn ? 'Network error. Retrying…' : 'Gangguan jaringan. Mencoba lagi…') + '</p>';
            });
    }
    load();
    setInterval(load, 15000);
}());
</script>
