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
            <p class="mb-4 text-sm font-semibold uppercase tracking-[.22em] text-emerald-300">Contact</p>
            <h1 class="max-w-3xl text-4xl font-semibold tracking-tight sm:text-5xl">Have a question? Contact us.</h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-300">
                Send questions, feedback, or account issues through the form below. The ByDerr team replies on business days.
            </p>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-10 px-6 py-14 sm:py-16 lg:grid-cols-[.9fr_1.1fr] lg:gap-16 lg:px-8">
        <div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-slate-400">Email</p>
                <a href="mailto:aska.development@gmail.com" class="mt-2 inline-block text-lg font-semibold text-emerald-300 hover:text-white">aska.development@gmail.com</a>
                <p class="mt-3 text-xs leading-5 text-slate-400">Replies usually arrive within 1–2 business days. For account security issues, put “Security” in the subject.</p>
            </div>

            <div class="mt-6 rounded-2xl border border-white/10 bg-white/5 p-5 text-xs leading-5 text-slate-400">
                By sending a message, you agree that we store your name, email, and message to follow up on this request according to the
                <a class="font-semibold text-emerald-300 hover:text-white" href="/privacy">Privacy Policy</a>.
            </div>
        </div>

        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl sm:p-8">
            <?php if ($sent): ?>
                <div role="status" class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-5 text-sm leading-6 text-emerald-200">
                    <p class="font-semibold text-white">Message sent.</p>
                    <p class="mt-1">Thank you. We will reply to the email you provided.</p>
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
                        <span class="text-sm font-medium text-slate-200">Name</span>
                        <input type="text" name="name" maxlength="120" required autocomplete="name"
                               value="<?php echo html_escape($old['name']); ?>"
                               class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-emerald-400 focus:outline-none">
                    </label>
                    <label class="block">
                        <span class="text-sm font-medium text-slate-200">Email</span>
                        <input type="email" name="email" maxlength="190" required autocomplete="email"
                               value="<?php echo html_escape($old['email']); ?>"
                               class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-emerald-400 focus:outline-none">
                    </label>
                </div>
                <label class="block">
                    <span class="text-sm font-medium text-slate-200">Subject</span>
                    <input type="text" name="subject" maxlength="190" required
                           value="<?php echo html_escape($old['subject']); ?>"
                           placeholder="e.g. account verification issue"
                           class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-emerald-400 focus:outline-none">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-slate-200">Message</span>
                    <textarea name="message" rows="6" minlength="10" maxlength="5000" required
                              placeholder="Describe your question or issue in detail…"
                              class="mt-1 w-full rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-emerald-400 focus:outline-none"><?php echo html_escape($old['message']); ?></textarea>
                </label>

                <div class="hidden" aria-hidden="true">
                    <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <?php $captcha = isset($contact_captcha_question) && is_array($contact_captcha_question) ? $contact_captcha_question : NULL; ?>
                <?php if ($captcha !== NULL): ?>
                    <?php $cw = max(1, (int) $captcha['width']); $ch = max(1, (int) $captcha['height']); ?>
                    <div class="rounded-xl border border-white/15 bg-white/5 p-4" id="slide-captcha">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-medium text-slate-200">Human verification</span>
                            <span class="text-[11px] text-slate-400">Slide the piece into the hole</span>
                        </div>
                        <div id="captcha-stage" class="relative mx-auto mt-2 overflow-hidden rounded-lg bg-slate-900 select-none"
                             style="width:100%;max-width:<?php echo $cw; ?>px;aspect-ratio:<?php echo $cw . '/' . $ch; ?>;">
                            <img src="<?php echo html_escape($captcha['background']); ?>" alt="" draggable="false" class="pointer-events-none block h-full w-full">
                            <img id="captcha-piece" src="<?php echo html_escape($captcha['piece']); ?>" alt="Captcha piece" draggable="false"
                                 tabindex="0" role="slider" aria-label="Slide the captcha piece"
                                 style="position:absolute;left:0;top:<?php echo round(($captcha['piece_y'] / $ch) * 100, 4); ?>%;width:<?php echo round(($captcha['piece_width'] / $cw) * 100, 4); ?>%;height:<?php echo round(($captcha['piece_height'] / $ch) * 100, 4); ?>%;touch-action:none;cursor:grab;">
                        </div>
                        <input type="hidden" name="captcha_x" id="captcha_x" value="">
                        <p id="captcha-hint" class="mt-2 text-xs text-slate-400">Drag the piece to the right until it fits the hole.</p>
                    </div>
                <?php elseif ($turnstile_key !== ''): ?>
                    <div class="cf-turnstile" data-sitekey="<?php echo html_escape($turnstile_key); ?>" data-theme="dark"></div>
                <?php endif; ?>

                <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                    Send message
                </button>
                <p class="text-xs leading-5 text-slate-500">
                    This form is protected by captcha and automatic submission checks. Send one message only; duplicates are ignored.
                </p>
            <?php echo form_close(); ?>
        </div>
    </section>
</main>
<?php if ($captcha !== NULL): ?>
<script>
    (function () {
        var stage = document.getElementById('captcha-stage');
        var piece = document.getElementById('captcha-piece');
        var hidden = document.getElementById('captcha_x');
        var hint = document.getElementById('captcha-hint');
        var form = piece && piece.closest('form');
        if (!stage || !piece || !hidden || !form) return;
        var logicalWidth = <?php echo (int) $cw; ?>;
        var pieceWidth = <?php echo (int) $captcha['piece_width']; ?>;
        var maxX = logicalWidth - pieceWidth;
        var x = 0;
        var dragging = false;
        var startPointer = 0;
        var startX = 0;

        function apply() {
            x = Math.max(0, Math.min(maxX, x));
            piece.style.left = (x / logicalWidth * 100) + '%';
        }

        function start(event) {
            dragging = true;
            startPointer = event.clientX;
            startX = x;
            piece.style.cursor = 'grabbing';
            piece.setPointerCapture(event.pointerId);
            event.preventDefault();
        }

        function move(event) {
            if (!dragging) return;
            var rect = stage.getBoundingClientRect();
            var scale = rect.width / logicalWidth;
            x = startX + (event.clientX - startPointer) / Math.max(scale, 0.01);
            apply();
        }

        function end() {
            if (!dragging) return;
            dragging = false;
            piece.style.cursor = 'grab';
            hidden.value = String(Math.round(x));
            hint.textContent = 'Piece ready. Press Send message.';
            hint.className = 'mt-2 text-xs text-emerald-300';
        }

        piece.addEventListener('pointerdown', start);
        piece.addEventListener('pointermove', move);
        piece.addEventListener('pointerup', end);
        piece.addEventListener('pointercancel', end);
        piece.addEventListener('keydown', function (event) {
            var step = event.shiftKey ? 10 : 2;
            if (event.key === 'ArrowRight') { x += step; apply(); hidden.value = String(Math.round(x)); event.preventDefault(); }
            if (event.key === 'ArrowLeft') { x -= step; apply(); hidden.value = String(Math.round(x)); event.preventDefault(); }
        });

        form.addEventListener('submit', function (event) {
            if (hidden.value === '') {
                event.preventDefault();
                hint.textContent = 'Slide the piece into the hole first.';
                hint.className = 'mt-2 text-xs text-rose-300';
                piece.focus();
            }
        });
    })();
</script>
<?php endif; ?>
<?php if ($turnstile_key !== ''): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
