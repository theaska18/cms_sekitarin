<?php defined('BASEPATH') OR exit('No direct script access allowed');
$sent = !empty($contact_sent);
$error = isset($contact_error) ? $contact_error : NULL;
$old = isset($contact_old) && is_array($contact_old) ? $contact_old : array('name' => '', 'email' => '', 'subject' => '', 'message' => '');
$turnstile_key = isset($turnstile_site_key) ? (string) $turnstile_site_key : '';
?>
<main>
    <section class="relative overflow-hidden border-b border-white/10">
        <div class="absolute -right-24 top-0 h-96 w-96 rounded-full bg-blue-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-6 py-16 sm:py-20 lg:px-8">
            <p class="mb-4 text-sm font-semibold uppercase tracking-[.22em] text-sky-300">Kontak</p>
            <h1 class="max-w-3xl text-4xl font-semibold tracking-tight sm:text-5xl">Ada pertanyaan? Hubungi kami.</h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-300">
                Kirim pertanyaan, masukan, atau kendala akun lewat formulir di bawah. Tim Byderr membalas pada hari kerja.
            </p>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-10 px-6 py-14 sm:py-16 lg:grid-cols-[.9fr_1.1fr] lg:gap-16 lg:px-8">
        <div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-slate-400">Email</p>
                <a href="mailto:aska.development@gmail.com" class="mt-2 inline-block text-lg font-semibold text-sky-300 hover:text-white">aska.development@gmail.com</a>
                <p class="mt-3 text-xs leading-5 text-slate-400">Balasan biasanya dalam 1–2 hari kerja. Untuk masalah keamanan akun, tulis “Keamanan” pada subjek.</p>
            </div>

            <div class="mt-6 rounded-2xl border border-white/10 bg-white/5 p-5 text-xs leading-5 text-slate-400">
                Dengan mengirim pesan, Anda setuju kami menyimpan nama, email, dan isi pesan untuk menindaklanjuti permintaan ini sesuai
                <a class="font-semibold text-sky-300 hover:text-white" href="/privacy">Kebijakan Privasi</a>.
            </div>
        </div>

        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl sm:p-8">
            <?php if ($sent): ?>
                <div role="status" class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-5 text-sm leading-6 text-emerald-200">
                    <p class="font-semibold text-white">Pesan terkirim.</p>
                    <p class="mt-1">Terima kasih. Kami akan membalas ke email yang Anda isi.</p>
                </div>
            <?php endif; ?>

            <?php if ($error !== NULL): ?>
                <div role="alert" class="mb-5 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4 text-sm leading-6 text-rose-200">
                    <?php echo html_escape($error); ?>
                </div>
            <?php endif; ?>

            <?php echo form_open('contact', array('class' => 'space-y-4', 'novalidate' => 'novalidate')); ?>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-medium text-slate-200">Nama</span>
                        <input type="text" name="name" maxlength="120" required autocomplete="name"
                               value="<?php echo html_escape($old['name']); ?>"
                               class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none">
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-200">Email</span>
                        <input type="email" name="email" maxlength="190" required autocomplete="email"
                               value="<?php echo html_escape($old['email']); ?>"
                               class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none">
                    </label>
                </div>
                <label class="block">
                    <span class="text-sm font-medium text-slate-200">Subjek</span>
                    <input type="text" name="subject" maxlength="190" required
                           value="<?php echo html_escape($old['subject']); ?>"
                           placeholder="Misalnya: kendala verifikasi akun"
                           class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-200">Pesan</span>
                    <textarea name="message" rows="6" minlength="10" maxlength="5000" required
                              placeholder="Tuliskan detail pertanyaan atau kendala Anda…"
                              class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none"><?php echo html_escape($old['message']); ?></textarea>
                </label>

                <div class="hidden" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <?php if ($turnstile_key !== ''): ?>
                    <div class="cf-turnstile" data-sitekey="<?php echo html_escape($turnstile_key); ?>" data-theme="dark"></div>
                <?php elseif (!empty($contact_captcha_question)): ?>
                    <div class="rounded-xl border border-white/15 bg-white/5 p-4">
                        <label class="block" for="contact-captcha">
                            <span class="text-sm font-medium text-slate-200">Verifikasi manusia</span>
                            <span class="mt-1 block text-xs text-slate-400">Berapa hasil dari <strong class="text-white"><?php echo html_escape($contact_captcha_question); ?></strong>?</span>
                        </label>
                        <input id="contact-captcha" type="text" name="captcha" inputmode="numeric" autocomplete="off" required
                               class="mt-2 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none"
                               placeholder="Jawaban">
                    </div>
                <?php endif; ?>

                <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-300">
                    Kirim pesan
                </button>
                <p class="text-xs leading-5 text-slate-500">
                    Formulir dilindungi captcha dan pengiriman otomatis. Kirim satu pesan saja; duplikat akan diabaikan.
                </p>
            <?php echo form_close(); ?>
        </div>
    </section>
</main>
<?php if ($turnstile_key !== ''): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
