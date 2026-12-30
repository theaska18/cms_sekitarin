<footer class="border-t border-white/10">
    <div class="mx-auto flex max-w-6xl flex-col gap-5 px-5 py-7 text-sm text-slate-400 sm:px-8 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2"><img src="/assets/brand_app_icon.png?v=2" alt="" class="h-7 w-7 rounded-lg"><span class="brand-wordmark font-semibold text-white"><?php echo html_escape($web_name); ?></span></div>
        <nav aria-label="Footer"><ul class="flex flex-wrap gap-x-6 gap-y-2">
            <?php $is_en = (isset($lang) && $lang === 'en'); ?>
            <li><a class="transition hover:text-white" href="/"><?php echo $is_en ? 'Home' : 'Beranda'; ?></a></li>
            <li><a class="transition hover:text-white" href="/features"><?php echo $is_en ? 'Features' : 'Fitur'; ?></a></li>
            <li><a class="transition hover:text-white" href="/about"><?php echo $is_en ? 'About' : 'Tentang'; ?></a></li>
            <li><a class="transition hover:text-white" href="/contact"><?php echo $is_en ? 'Contact' : 'Kontak'; ?></a></li>
            <li><a class="transition hover:text-white" href="/developers"><?php echo $is_en ? 'Developers' : 'Developer'; ?></a></li>
            <li><a class="transition hover:text-white" href="/safety"><?php echo $is_en ? 'Safety' : 'Keselamatan'; ?></a></li>
            <li><a class="transition hover:text-white" href="/privacy"><?php echo $is_en ? 'Privacy Policy' : 'Kebijakan privasi'; ?></a></li>
            <li><a class="transition hover:text-white" href="/cookies"><?php echo $is_en ? 'Cookie Policy' : 'Kebijakan cookie'; ?></a></li>
            <li><a class="transition hover:text-white" href="/linux">Linux</a></li>
            <li><a class="transition hover:text-white" href="/terms"><?php echo $is_en ? 'Terms &amp; Conditions' : 'Syarat &amp; Ketentuan'; ?></a></li>
            <li><a class="transition hover:text-white" href="/refund"><?php echo $is_en ? 'Refund Policy' : 'Pengembalian dana'; ?></a></li>
            <li><a class="transition hover:text-white" href="/product-policy"><?php echo $is_en ? 'Product Policy' : 'Kebijakan produk'; ?></a></li>
        </ul></nav>
        <div class="md:text-right"><p>© <?php echo date('Y'); ?> <strong class="font-semibold text-white">PT. Dreamcaster Technology</strong>.</p><p class="mt-1 text-xs text-slate-500"><?php echo html_escape($web_name); ?> <?php echo $is_en ? 'is a product of PT. Dreamcaster Technology.' : 'adalah produk PT. Dreamcaster Technology.'; ?></p></div>
    </div>
</footer>
<script>
    (function () {
        var toggle = document.getElementById('menu-toggle');
        var navigation = document.getElementById('primary-navigation');
        if (!toggle || !navigation) return;
        toggle.addEventListener('click', function () {
            var expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            navigation.classList.toggle('hidden', expanded);
        });
        navigation.addEventListener('click', function (event) {
            if (event.target.closest('a') && window.matchMedia('(max-width: 767px)').matches) {
                toggle.setAttribute('aria-expanded', 'false');
                navigation.classList.add('hidden');
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                toggle.setAttribute('aria-expanded', 'false');
                navigation.classList.add('hidden');
                toggle.focus();
            }
        });
    }());
</script>
</body>
</html>
