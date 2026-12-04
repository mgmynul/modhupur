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

  <?php if (!empty($flash)): ?>
    <div id="adminFlashModal" class="admin-toast-wrap open" role="status" aria-live="polite" onclick="closeAdminFlashModal()">
      <div class="admin-toast-card">
        <span class="admin-toast-icon <?= $flash['type'] === 'error' ? 'is-error' : 'is-success' ?>">
          <?php if ($flash['type'] === 'error'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
          <?php else: ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline class="success-check-path" points="20 6 9 17 4 12"/></svg>
          <?php endif; ?>
        </span>
        <div style="min-width:0;text-align:left;">
          <div style="font-weight:700;font-size:.94rem;color:var(--text);">
            <?= $flash['type'] === 'error' ? 'ত্রুটি হয়েছে' : 'সম্পন্ন হয়েছে' ?>
          </div>
          <div style="font-size:.8rem;color:var(--muted);line-height:1.35;">
            <?= e($flash['message']) ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script>
    function closeAdminFlashModal() {
      const m = document.getElementById('adminFlashModal');
      if (m) {
        m.classList.add('hiding');
        setTimeout(() => m.classList.remove('open', 'hiding'), 260);
      }
    }
    if (document.getElementById('adminFlashModal')) {
      setTimeout(closeAdminFlashModal, 2000);
    }
    function toggleAdminSidebar(open) {
      const sb = document.getElementById('adminSidebar');
      const bd = document.getElementById('adminBackdrop');
      if (sb) sb.classList.toggle('open', open);
      if (bd) bd.classList.toggle('open', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        toggleAdminSidebar(false);
        closeAdminFlashModal();
      }
    });
  </script>
</body>
</html>
