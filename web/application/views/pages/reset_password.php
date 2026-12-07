<?php defined('BASEPATH') OR exit('No direct script access allowed');
$lang = isset($lang) && $lang === 'id' ? 'id' : 'en';
$t = $lang === 'id' ? array(
    'title' => 'Atur ulang password',
    'subtitle' => 'Masukkan password baru untuk akun ByDerr Anda.',
    'label_new' => 'Password baru',
    'label_confirm' => 'Ulangi password baru',
    'submit' => 'Simpan password baru',
    'after' => 'Setelah berhasil, kembali ke aplikasi <strong class="text-slate-300">ByDerr</strong> dan masuk dengan password baru.',
    'e_invalid' => 'Tautan tidak valid. Minta tautan baru dari aplikasi.',
    'e_short' => 'Password minimal 8 karakter.',
    'e_match' => 'Konfirmasi password tidak sama.',
    'e_server' => 'Tautan tidak valid atau sudah kedaluwarsa.',
    'e_network' => 'Tidak bisa terhubung ke server. Coba lagi.',
    'ok' => 'Password berhasil diubah. Silakan masuk kembali di aplikasi.',
) : array(
    'title' => 'Reset password',
    'subtitle' => 'Enter a new password for your ByDerr account.',
    'label_new' => 'New password',
    'label_confirm' => 'Repeat new password',
    'submit' => 'Save new password',
    'after' => 'When it succeeds, return to the <strong class="text-slate-300">ByDerr</strong> app and sign in with your new password.',
    'e_invalid' => 'Invalid link. Request a new link from the app.',
    'e_short' => 'Password must be at least 8 characters.',
    'e_match' => 'Passwords do not match.',
    'e_server' => 'The link is invalid or has expired.',
    'e_network' => 'Cannot reach the server. Try again.',
    'ok' => 'Password changed. Sign in again in the app.',
);
?>
<main class="mx-auto flex min-h-[70vh] max-w-xl items-center px-5 py-14 sm:px-8">
    <div class="w-full rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl sm:p-10">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-500/15 text-blue-400">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="4" y="10" width="16" height="10" rx="2"/>
                <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>
            </svg>
        </div>
        <h1 class="mt-5 text-center text-2xl font-bold tracking-tight text-white sm:text-3xl"><?php echo $t['title']; ?></h1>
        <p class="mt-2 text-center text-sm text-slate-300"><?php echo $t['subtitle']; ?></p>

        <form id="reset-form" class="mt-6 space-y-4">
            <input type="hidden" id="reset-token" value="<?php echo html_escape($reset_token); ?>">
            <div>
                <label for="reset-password" class="text-sm font-medium text-slate-200"><?php echo $t['label_new']; ?></label>
                <input id="reset-password" type="password" minlength="8" required autocomplete="new-password"
                       class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-blue-400 focus:outline-none">
            </div>
            <div>
                <label for="reset-confirm" class="text-sm font-medium text-slate-200"><?php echo $t['label_confirm']; ?></label>
                <input id="reset-confirm" type="password" minlength="8" required autocomplete="new-password"
                       class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-blue-400 focus:outline-none">
            </div>
            <p id="reset-error" class="hidden rounded-xl bg-red-500/10 px-4 py-3 text-sm text-red-300"></p>
            <p id="reset-success" class="hidden rounded-xl bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"></p>
            <button id="reset-submit" type="submit"
                    class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-500 disabled:opacity-60">
                <?php echo $t['submit']; ?>
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-500"><?php echo $t['after']; ?></p>
    </div>
</main>
<script>
    (function () {
        var messages = <?php echo json_encode(array(
            'invalid' => $t['e_invalid'],
            'short' => $t['e_short'],
            'match' => $t['e_match'],
            'server' => $t['e_server'],
            'network' => $t['e_network'],
            'ok' => $t['ok'],
        ), JSON_UNESCAPED_UNICODE); ?>;
        var form = document.getElementById('reset-form');
        var token = document.getElementById('reset-token').value;
        var password = document.getElementById('reset-password');
        var confirm = document.getElementById('reset-confirm');
        var error = document.getElementById('reset-error');
        var success = document.getElementById('reset-success');
        var submit = document.getElementById('reset-submit');

        function show(el, message) {
            error.classList.add('hidden');
            success.classList.add('hidden');
            el.textContent = message;
            el.classList.remove('hidden');
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!token) {
                show(error, messages.invalid);
                return;
            }
            if (password.value.length < 8) {
                show(error, messages.short);
                return;
            }
            if (password.value !== confirm.value) {
                show(error, messages.match);
                return;
            }
            submit.disabled = true;
            fetch('/api/v1/auth/password/reset', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({token: token, password: password.value})
            }).then(function (response) {
                return response.json().then(function (body) {
                    return {ok: response.ok, body: body};
                });
            }).then(function (result) {
                if (!result.ok) {
                    var message = result.body && result.body.error && result.body.error.message
                        ? result.body.error.message
                        : messages.server;
                    show(error, message);
                    submit.disabled = false;
                    return;
                }
                form.reset();
                show(success, messages.ok);
            }).catch(function () {
                show(error, messages.network);
                submit.disabled = false;
            });
        });
    })();
</script>
