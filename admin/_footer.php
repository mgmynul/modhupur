      </main>
      <div class="alpona-ribbon"></div>
      <footer class="footer" style="margin-top:auto;">
        <div class="container footer-inner">
          <span><?= e($settings['site_title']) ?> — অ্যাডমিন প্যানেল</span>
          <span>ডেভেলপার: <a href="https://facebook.com/mgmynul" target="_blank" rel="noopener noreferrer" style="color:#fde68a;font-weight:700;">MG Mynul</a></span>
        </div>
      </footer>
    </div>
  </div>

  <script>
    function toggleAdminSidebar(open) {
      const sb = document.getElementById('adminSidebar');
      const bd = document.getElementById('adminBackdrop');
      if (sb) sb.classList.toggle('open', open);
      if (bd) bd.classList.toggle('open', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') toggleAdminSidebar(false);
    });
  </script>
</body>
</html>
