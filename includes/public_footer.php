  </main>
  <div class="alpona-ribbon"></div>
  <footer class="footer" style="margin-top:0;">
    <div class="container footer-inner">
      <div>
        <strong><?= e($settings['site_title']) ?></strong> &mdash; <?= e($settings['site_subtitle']) ?>
      </div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <span>ডেভেলপার:
          <a href="https://facebook.com/mgmynul" target="_blank" rel="noopener noreferrer" style="color:#fde68a;font-weight:700;text-decoration:underline;text-underline-offset:3px;">MG Mynul</a>
        </span>
      </div>
    </div>
  </footer>
  <script>
    function toggleMobileNav() {
      const nav = document.getElementById('publicNavLinks');
      if (nav) nav.classList.toggle('open');
    }
    document.querySelectorAll('#publicNavLinks a').forEach(a => {
      a.addEventListener('click', () => {
        const nav = document.getElementById('publicNavLinks');
        if (nav) nav.classList.remove('open');
      });
    });
  </script>
</body>
</html>
