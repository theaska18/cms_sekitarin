<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_en = isset($lang) && $lang === 'en';
$token = isset($order_token) ? (string) $order_token : '';
?>
<style>
.so-wrap{max-width:680px;margin:0 auto;padding:20px 16px 120px}
.so-card{background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:14px}
.so-item{display:flex;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid rgba(255,255,255,.08)}
.so-item:last-child{border-bottom:0}
.so-name{font-weight:700;color:#fff;font-size:14px}
.so-desc{color:#94a3b8;font-size:12px;margin-top:2px}
.so-price{color:#6ee7b7;font-weight:700;font-size:13px;margin-top:4px}
.so-qty{display:flex;align-items:center;gap:8px}
.so-btn{width:32px;height:32px;border-radius:999px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.06);color:#fff;font-size:18px;line-height:1;display:grid;place-items:center}
.so-cartbar{position:fixed;left:0;right:0;bottom:0;background:#071a16;border-top:1px solid rgba(255,255,255,.12);padding:12px 16px;display:flex;gap:10px;align-items:center;z-index:30}
.so-cartbar-inner{max-width:680px;margin:0 auto;width:100%;display:flex;gap:10px;align-items:center}
.so-primary{background:#10b981;color:#04110e;font-weight:800;border:0;border-radius:999px;padding:12px 20px;font-size:14px;cursor:pointer}
.so-primary:disabled{opacity:.4}
.so-input{width:100%;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.16);color:#fff;border-radius:12px;padding:11px 12px;font-size:14px}
.so-input::placeholder{color:#64748b}
.so-hidden{display:none}
</style>
<main class="so-wrap">
    <div id="so-loading" class="so-card text-sm text-slate-300"><?php echo $is_en ? 'Loading menu…' : 'Memuat menu…'; ?></div>
    <div id="so-error" class="so-card text-sm text-rose-300 so-hidden"></div>
    <div id="so-app" class="so-hidden">
        <header class="flex items-center gap-3">
            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-500/15 text-emerald-300 text-xl font-bold" id="so-avatar">B</div>
            <div>
                <h1 class="text-xl font-bold text-white" id="so-name"></h1>
                <p class="text-xs text-slate-400" id="so-handle"></p>
            </div>
        </header>
        <p class="mt-3 text-xs text-slate-400"><?php echo $is_en ? 'Choose your menu, fill in the table number, then submit. Pay at the cashier.' : 'Pilih menu, isi nomor meja, lalu kirim. Bayar di kasir.'; ?></p>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <input id="so-table" class="so-input" maxlength="40" placeholder="<?php echo $is_en ? 'Table no. / name' : 'No. meja / nama'; ?>">
            <input id="so-name-input" class="so-input" maxlength="80" placeholder="<?php echo $is_en ? 'Your name (optional)' : 'Nama Anda (opsional)'; ?>">
        </div>
        <textarea id="so-note" class="so-input mt-2" rows="2" maxlength="300" placeholder="<?php echo $is_en ? 'Order note (optional)' : 'Catatan pesanan (opsional)'; ?>"></textarea>
        <div class="so-card mt-4" id="so-items"></div>
        <div id="so-done" class="so-card mt-4 so-hidden text-sm text-emerald-200"></div>
    </div>
</main>
<div class="so-cartbar so-hidden" id="so-cartbar">
    <div class="so-cartbar-inner">
        <div style="flex:1;min-width:0">
            <div class="text-xs text-slate-400" id="so-count">0</div>
            <div class="text-base font-bold text-white" id="so-total"></div>
        </div>
        <button class="so-primary" id="so-submit" disabled><?php echo $is_en ? 'Send order' : 'Kirim pesanan'; ?></button>
    </div>
</div>
<script>
(function () {
    var token = <?php echo json_encode($token); ?>;
    var isEn = <?php echo $is_en ? 'true' : 'false'; ?>;
    var currency = 'IDR';
    var cart = {};
    var menu = [];
    var fmt = new Intl.NumberFormat('id-ID');
    function money(v) { return currency + ' ' + fmt.format(Number(v) || 0); }
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function show(id, on) { document.getElementById(id).classList.toggle('so-hidden', !on); }
    function error(msg) { var el = document.getElementById('so-error'); el.textContent = msg; show('so-error', true); show('so-loading', false); }
    function render() {
        var box = document.getElementById('so-items');
        if (!menu.length) { box.innerHTML = '<p class="text-sm text-slate-400">' + (isEn ? 'No menu available yet.' : 'Belum ada menu tersedia.') + '</p>'; return; }
        box.innerHTML = menu.map(function (m) {
            var q = cart[m.service_id] || 0;
            return '<div class="so-item"><div style="flex:1;min-width:0">' +
                '<div class="so-name">' + esc(m.name) + '</div>' +
                (m.description ? '<div class="so-desc">' + esc(m.description) + '</div>' : '') +
                '<div class="so-price">' + money(m.price) + (m.price < m.original_price ? ' <span style="color:#64748b;text-decoration:line-through;font-weight:400">' + money(m.original_price) + '</span>' : '') + '</div>' +
                '</div><div class="so-qty">' +
                (q > 0 ? '<button class="so-btn" data-dec="' + m.service_id + '">−</button><span style="min-width:18px;text-align:center;color:#fff;font-weight:700">' + q + '</span>' : '') +
                '<button class="so-btn" data-inc="' + m.service_id + '"' + (m.available === false ? ' disabled' : '') + '>+</button>' +
                '</div></div>';
        }).join('');
        var count = 0, total = 0;
        Object.keys(cart).forEach(function (id) { var m = menu.find(function (x) { return String(x.service_id) === String(id); }); if (m) { count += cart[id]; total += cart[id] * m.price; } });
        document.getElementById('so-count').textContent = (isEn ? count + ' item(s)' : count + ' item');
        document.getElementById('so-total').textContent = money(total);
        document.getElementById('so-submit').disabled = count === 0;
        show('so-cartbar', true);
    }
    document.addEventListener('click', function (e) {
        var inc = e.target.getAttribute && e.target.getAttribute('data-inc');
        var dec = e.target.getAttribute && e.target.getAttribute('data-dec');
        if (inc) { cart[inc] = (cart[inc] || 0) + 1; render(); }
        if (dec) { cart[dec] = (cart[dec] || 0) - 1; if (cart[dec] <= 0) delete cart[dec]; render(); }
    });
    document.getElementById('so-submit').addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        var items = Object.keys(cart).map(function (id) { return {service_id: Number(id), quantity: cart[id]}; });
        fetch('/api/v1/self-order/' + encodeURIComponent(token) + '/orders', {
            method: 'POST', headers: {'Content-Type': 'application/json', 'Accept-Language': isEn ? 'en' : 'id'},
            body: JSON.stringify({
                items: items,
                table_label: document.getElementById('so-table').value.trim(),
                customer_name: document.getElementById('so-name-input').value.trim(),
                note: document.getElementById('so-note').value.trim()
            })
        }).then(function (r) { return r.json().then(function (j) { return {ok: r.ok, body: j}; }); }).then(function (res) {
            if (!res.ok) { btn.disabled = false; error((res.body && res.body.error && res.body.error.message) || (isEn ? 'Order failed.' : 'Pesanan gagal.')); return; }
            cart = {}; render();
            var done = document.getElementById('so-done');
            done.innerHTML = '<strong>' + (isEn ? 'Order sent!' : 'Pesanan terkirim!') + '</strong> ' +
                (isEn ? 'Order code ' : 'Kode pesanan ') + esc(res.body.order.code) + '. ' +
                (isEn ? 'Please pay at the cashier.' : 'Silakan bayar di kasir.');
            show('so-done', true);
            window.scrollTo({top: document.body.scrollHeight, behavior: 'smooth'});
        }).catch(function () { btn.disabled = false; error(isEn ? 'Network error. Try again.' : 'Gangguan jaringan. Coba lagi.'); });
    });
    fetch('/api/v1/self-order/' + encodeURIComponent(token), {cache: 'no-store'})
        .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, body: j}; }); })
        .then(function (res) {
            if (!res.ok || !res.body || !res.body.business) { error((res.body && res.body.error && res.body.error.message) || (isEn ? 'Menu not found.' : 'Menu tidak ditemukan.')); return; }
            currency = res.body.business.currency_code || 'IDR';
            document.getElementById('so-name').textContent = res.body.business.name || '';
            document.getElementById('so-handle').textContent = '@' + (res.body.business.handle || '');
            document.getElementById('so-avatar').textContent = (res.body.business.name || 'B').slice(0, 1).toUpperCase();
            menu = res.body.items || [];
            show('so-loading', false); show('so-app', true); render();
        }).catch(function () { error(isEn ? 'Network error. Try again.' : 'Gangguan jaringan. Coba lagi.'); });
}());
</script>
