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
  <button type="button" class="floating-share-btn" id="floatingShareBtn" onclick="openShareModal()" aria-label="পেজটি শেয়ার করুন">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="18" cy="5" r="3"/>
      <circle cx="6" cy="12" r="3"/>
      <circle cx="18" cy="19" r="3"/>
      <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
      <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
    </svg>
    <span>শেয়ার করুন</span>
  </button>

  <div class="share-modal-backdrop" id="shareModalBackdrop" onclick="if (event.target === this) closeShareModal()">
    <div class="share-modal" role="dialog" aria-modal="true" aria-labelledby="shareModalTitle">
      <div class="share-modal-head">
        <h3 id="shareModalTitle">উন্নয়ন তহবিল শেয়ার করুন</h3>
        <button type="button" class="share-modal-close" onclick="closeShareModal()" aria-label="বন্ধ করুন">✕</button>
      </div>
      <div class="share-modal-body">
        <div class="share-preview-wrap" style="background:linear-gradient(135deg,#064e3b,#0f766e,#0369a1);">
          <img id="sharePreviewImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="তহবিলের সর্বশেষ অবস্থা">
        </div>
        <div style="font-size:0.86rem;color:#475569;line-height:1.5;" id="shareInviteText">
          সর্বশেষ তহবিল ও অংশগ্রহণের তথ্যসহ এই কার্ডটি Facebook বা WhatsApp-এ শেয়ার করে এলাকার সবাইকে উন্নয়ন কাজে যুক্ত হতে অনুপ্রাণিত করুন।
        </div>
        <div class="share-actions-grid">
          <a id="shareFbLink" href="#" target="_blank" rel="noopener noreferrer" onclick="return openFbShare(event)" class="share-action-btn share-btn-fb">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12.07C22 6.48 17.52 2 11.93 2S2 6.48 2 12.07c0 4.99 3.66 9.13 8.44 9.93v-7.03H7.9v-2.9h2.54V9.85c0-2.51 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.77l-.44 2.9h-2.33V22c4.78-.8 8.43-4.94 8.43-9.93z"/></svg>
            <span>Facebook-এ শেয়ার</span>
          </a>
          <a id="shareWaLink" href="#" target="_blank" rel="noopener noreferrer" class="share-action-btn share-btn-wa">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .16 5.33.16 11.9c0 2.1.55 4.15 1.59 5.96L0 24l6.31-1.65a11.86 11.86 0 0 0 5.75 1.47h.01c6.57 0 11.9-5.33 11.9-11.9 0-3.18-1.24-6.17-3.45-8.44zm-8.46 18.33h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.23-.37a9.86 9.86 0 0 1-1.52-5.28c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.9 7c0 5.46-4.44 9.91-9.89 9.91zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/></svg>
            <span>WhatsApp-এ শেয়ার</span>
          </a>
          <button type="button" id="shareDownloadBtn" class="share-action-btn share-btn-dl" onclick="downloadShareCard()">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>ছবি ডাউনলোড</span>
          </button>
          <button type="button" id="shareCopyBtn" class="share-action-btn share-btn-copy" onclick="copyShareLink()">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
            <span id="shareCopyLabel">লিংক কপি করুন</span>
          </button>
          <button type="button" id="shareNativeBtn" class="share-action-btn share-btn-native" style="display:none;" onclick="triggerNativeShare()">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            <span>ছবিসহ অন্যান্য অ্যাপে শেয়ার করুন</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function toggleMobileNav(forceState) {
      const nav = document.getElementById('publicNavLinks');
      const backdrop = document.getElementById('publicNavBackdrop');
      if (!nav) return;
      const open = typeof forceState === 'boolean' ? forceState : !nav.classList.contains('open');
      nav.classList.toggle('open', open);
      if (backdrop) backdrop.classList.toggle('open', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }
    document.querySelectorAll('#publicNavLinks a').forEach(a => {
      a.addEventListener('click', () => toggleMobileNav(false));
    });

    let _shareCardBlob = null;
    let _shareCardDataUrl = '';
    let _sharePayload = {
      url: <?= json_encode(absolute_url()) ?>,
      text: 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল — এলাকার সার্বিক উন্নয়ন ও স্বচ্ছ হিসাব দেখতে ও অংশগ্রহণ করতে ভিজিট করুন।'
    };

    function roundRectPath(ctx, x, y, w, h, r) {
      ctx.beginPath();
      ctx.moveTo(x + r, y);
      ctx.lineTo(x + w - r, y);
      ctx.quadraticCurveTo(x + w, y, x + w, y + r);
      ctx.lineTo(x + w, y + h - r);
      ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
      ctx.lineTo(x + r, y + h);
      ctx.quadraticCurveTo(x, y + h, x, y + h - r);
      ctx.lineTo(x, y + r);
      ctx.quadraticCurveTo(x, y, x + r, y);
      ctx.closePath();
    }

    async function buildLiveShareCard(data) {
      const s = (data && data.summary) ? data.summary : {};
      const p0 = (data && Array.isArray(data.projects) && data.projects[0]) ? data.projects[0] : {};
      const projTitle = p0.title || 'রাস্তায় সিসি ক্যামেরা স্থাপন';
      const totalPledged = s.total_pledged_fmt || '০ ৳';
      const totalPaid = s.total_paid_fmt || '০ ৳';
      const totalDue = s.total_due_fmt || '০ ৳';
      const totalCount = s.total_count_bn || '০';
      const paidCount = s.paid_count_bn || '০';
      const dueCount = s.due_count_bn || '০';
      const pctLabel = s.hero_pct_label || p0.pct_label || '০';
      const targetFmt = p0.target_fmt || '২৫০,০০০ ৳';

      const shareUrl = <?= json_encode(absolute_url()) ?>;
      const shareText =
        '🌟 মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল\n' +
        '📌 চলমান উদ্যোগ: ' + projTitle + ' (এলাকার সার্বিক নিরাপত্তা ও উন্নয়ন)\n\n' +
        '👥 সর্বমোট অংশগ্রহণকারী: ' + totalCount + ' জন\n' +
        '💰 সর্বমোট তালিকাভুক্ত তহবিল: ' + totalPledged + ' (জমা: ' + totalPaid + ')\n' +
        '🎯 আমাদের লক্ষ্যমাত্রা: ' + targetFmt + ' (' + pctLabel + '% অর্জিত)\n\n' +
        'আমাদের গ্রামের নিরাপত্তা ও উন্নয়নের এই মহৎ উদ্যোগে আপনার সামান্য সহযোগিতাও অনেক বড় পরিবর্তন আনতে পারে। আসুন, স্বচ্ছ হিসাব দেখি এবং নিজ এলাকার উন্নয়নে অংশগ্রহণ করি! 👇\n' + shareUrl;

      _sharePayload = { url: shareUrl, text: shareText };

      const fbLink = document.getElementById('shareFbLink');
      const waLink = document.getElementById('shareWaLink');
      const fbUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(shareUrl) + '&quote=' + encodeURIComponent(shareText);
      const waUrl = 'https://wa.me/?text=' + encodeURIComponent(shareText);
      if (fbLink) fbLink.href = fbUrl;
      if (waLink) waLink.href = waUrl;
      _sharePayload.fbUrl = fbUrl;

      if (document.fonts) {
        try {
          await Promise.all([
            document.fonts.load('700 44px "SolaimanLipi"'),
            document.fonts.load('400 22px "SolaimanLipi"'),
            document.fonts.ready
          ]);
        } catch (e) {}
      }

      const canvas = document.createElement('canvas');
      canvas.width = 1200;
      canvas.height = 630;
      const ctx = canvas.getContext('2d');
      if (!ctx) return;

      // Rich Royal Gradient Background
      const bg = ctx.createLinearGradient(0, 0, 1200, 630);
      bg.addColorStop(0, '#053b2c');
      bg.addColorStop(0.38, '#0f766e');
      bg.addColorStop(0.75, '#0369a1');
      bg.addColorStop(1, '#312e81');
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, 1200, 630);

      // Soft Top Center Glow
      const glow = ctx.createRadialGradient(600, 90, 20, 600, 90, 480);
      glow.addColorStop(0, 'rgba(16, 185, 129, 0.28)');
      glow.addColorStop(1, 'rgba(16, 185, 129, 0)');
      ctx.fillStyle = glow;
      ctx.fillRect(0, 0, 1200, 320);

      // Top Alpona Ribbon
      const rib = ctx.createLinearGradient(0, 0, 1200, 0);
      rib.addColorStop(0, '#10b981');
      rib.addColorStop(0.35, '#0ea5e9');
      rib.addColorStop(0.7, '#6366f1');
      rib.addColorStop(1, '#f59e0b');
      ctx.fillStyle = rib;
      ctx.fillRect(0, 0, 1200, 9);

      // Subtle dot texture
      ctx.fillStyle = 'rgba(255,255,255,0.07)';
      for (let gx = 42; gx < 1200; gx += 48) {
        for (let gy = 42; gy < 630; gy += 48) {
          ctx.beginPath();
          ctx.arc(gx, gy, 1.7, 0, Math.PI * 2);
          ctx.fill();
        }
      }

      // Centered Top Logo + Large Title ("মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল")
      ctx.textAlign = 'center';
      ctx.font = '700 44px "SolaimanLipi", sans-serif';
      const mainTitle = 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল';
      const titleW = ctx.measureText(mainTitle).width;
      const logoSize = 58;
      const totalHeadW = logoSize + 16 + titleW;
      const headStartX = (1200 - totalHeadW) / 2;

      try {
        const logoImg = new Image();
        logoImg.crossOrigin = 'anonymous';
        await new Promise((res) => {
          logoImg.onload = res;
          logoImg.onerror = res;
          logoImg.src = <?= json_encode(base_url('assets/img/logo.png')) ?>;
        });
        if (logoImg.naturalWidth > 0) {
          ctx.save();
          ctx.beginPath();
          ctx.arc(headStartX + logoSize / 2, 56, logoSize / 2, 0, Math.PI * 2);
          ctx.clip();
          ctx.drawImage(logoImg, headStartX, 27, logoSize, logoSize);
          ctx.restore();
        }
      } catch (e) {}

      ctx.textAlign = 'left';
      ctx.save();
      ctx.shadowColor = 'rgba(0,0,0,0.35)';
      ctx.shadowBlur = 12;
      ctx.fillStyle = '#ffffff';
      ctx.font = '700 44px "SolaimanLipi", sans-serif';
      ctx.fillText(mainTitle, headStartX + logoSize + 16, 70);
      ctx.restore();

      // Centered Project Pill below Main Title
      ctx.textAlign = 'center';
      const projPillText = 'চলমান প্রজেক্ট: ' + projTitle;
      ctx.font = '700 22px "SolaimanLipi", sans-serif';
      const pillW = Math.min(820, ctx.measureText(projPillText).width + 56);
      const pillX = (1200 - pillW) / 2;
      ctx.fillStyle = 'rgba(255,255,255,0.16)';
      roundRectPath(ctx, pillX, 94, pillW, 40, 20);
      ctx.fill();
      ctx.strokeStyle = 'rgba(253, 230, 138, 0.55)';
      ctx.lineWidth = 1.4;
      ctx.stroke();

      ctx.fillStyle = '#fef3c7';
      ctx.fillText(projPillText, 600, 121, pillW - 24);
      ctx.textAlign = 'left';

      // 3 Stat Cards in Exact Requested Order:
      // 1. সর্বমোট অংশগ্রহণকারী, 2. সর্বমোট তালিকাভুক্ত তহবিল, 3. আমাদের লক্ষ্যমাত্রা
      const pctNum = Math.max(0, Math.min(100, Number(p0.pct || 0)));
      const cards = [
        {
          x: 52,
          accent: '#0ea5e9',
          valColor: '#0369a1',
          bgTint: '#e0f2fe',
          lbl: 'সর্বমোট অংশগ্রহণকারী',
          val: totalCount + ' জন',
          sub: 'জমা: ' + paidCount + ' জন  •  বকেয়া: ' + dueCount + ' জন'
        },
        {
          x: 428,
          accent: '#10b981',
          valColor: '#047857',
          bgTint: '#d1fae5',
          lbl: 'সর্বমোট তালিকাভুক্ত তহবিল',
          val: totalPledged,
          sub: 'মোট জমা হয়েছে: ' + totalPaid
        },
        {
          x: 804,
          accent: '#6366f1',
          valColor: '#4338ca',
          bgTint: '#e0e7ff',
          lbl: 'আমাদের লক্ষ্যমাত্রা',
          val: targetFmt,
          sub: pctLabel + '% অর্জিত  •  বকেয়া: ' + totalDue,
          showBar: true
        }
      ];

      cards.forEach(c => {
        ctx.save();
        ctx.shadowColor = 'rgba(2, 6, 23, 0.28)';
        ctx.shadowBlur = 26;
        ctx.shadowOffsetY = 10;
        ctx.fillStyle = 'rgba(255,255,255,0.98)';
        roundRectPath(ctx, c.x, 156, 344, 304, 24);
        ctx.fill();
        ctx.restore();

        ctx.fillStyle = c.accent;
        roundRectPath(ctx, c.x, 156, 344, 10, 8);
        ctx.fill();

        ctx.fillStyle = c.bgTint;
        roundRectPath(ctx, c.x + 20, 182, 304, 44, 12);
        ctx.fill();

        ctx.textAlign = 'center';
        ctx.fillStyle = '#1e293b';
        ctx.font = '700 21px "SolaimanLipi", sans-serif';
        ctx.fillText(c.lbl, c.x + 172, 211, 286);

        ctx.fillStyle = c.valColor;
        ctx.font = '700 46px "SolaimanLipi", sans-serif';
        ctx.fillText(c.val, c.x + 172, 302, 304);

        if (c.showBar) {
          ctx.fillStyle = '#e2e8f0';
          roundRectPath(ctx, c.x + 32, 332, 280, 10, 5);
          ctx.fill();
          const barW = Math.max(14, (280 * pctNum) / 100);
          const barGrad = ctx.createLinearGradient(c.x + 32, 0, c.x + 312, 0);
          barGrad.addColorStop(0, '#10b981');
          barGrad.addColorStop(1, '#6366f1');
          ctx.fillStyle = barGrad;
          roundRectPath(ctx, c.x + 32, 332, barW, 10, 5);
          ctx.fill();
        } else {
          ctx.strokeStyle = '#e2e8f0';
          ctx.lineWidth = 1.4;
          ctx.beginPath();
          ctx.moveTo(c.x + 32, 342);
          ctx.lineTo(c.x + 312, 342);
          ctx.stroke();
        }

        ctx.fillStyle = '#475569';
        ctx.font = '700 20px "SolaimanLipi", sans-serif';
        ctx.fillText(c.sub, c.x + 172, 398, 300);
        ctx.textAlign = 'left';
      });

      // Bottom Motivating CTA & Domain
      ctx.fillStyle = 'rgba(255,255,255,0.13)';
      roundRectPath(ctx, 52, 484, 1096, 104, 20);
      ctx.fill();
      ctx.strokeStyle = 'rgba(255,255,255,0.26)';
      ctx.lineWidth = 1.4;
      ctx.stroke();

      ctx.fillStyle = '#ffffff';
      ctx.font = '700 27px "SolaimanLipi", sans-serif';
      ctx.fillText('আপনার সামান্য অংশগ্রহণও এলাকাকে আরও নিরাপদ ও সুন্দর করে তুলবে!', 76, 528, 760);

      ctx.fillStyle = '#a7f3d0';
      ctx.font = '400 21px "SolaimanLipi", sans-serif';
      ctx.fillText('আসুন, আজই যুক্ত হই — স্বচ্ছ হিসাব দেখুন ও অন্যদেরও অনুপ্রাণিত করুন', 76, 565, 760);

      ctx.textAlign = 'right';
      ctx.fillStyle = '#fde68a';
      ctx.font = '700 24px "SolaimanLipi", sans-serif';
      ctx.fillText('modhupur.mgmynul.com', 1122, 546);
      ctx.textAlign = 'left';

      _shareCardDataUrl = canvas.toDataURL('image/png');
      const imgEl = document.getElementById('sharePreviewImg');
      if (imgEl && _shareCardDataUrl) {
        imgEl.src = _shareCardDataUrl;
      }
      _shareCardBlob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
    }

    async function openShareModal() {
      const backdrop = document.getElementById('shareModalBackdrop');
      const nativeBtn = document.getElementById('shareNativeBtn');
      const fbLink = document.getElementById('shareFbLink');
      const waLink = document.getElementById('shareWaLink');
      if (!backdrop) return;
      const defaultFbUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(_sharePayload.url) + '&quote=' + encodeURIComponent(_sharePayload.text);
      const defaultWaUrl = 'https://wa.me/?text=' + encodeURIComponent(_sharePayload.text + '\n' + _sharePayload.url);
      if (fbLink) fbLink.href = _sharePayload.fbUrl || defaultFbUrl;
      if (waLink) waLink.href = defaultWaUrl;
      backdrop.classList.add('open');
      document.body.style.overflow = 'hidden';
      if (nativeBtn) nativeBtn.style.display = navigator.share ? 'inline-flex' : 'none';

      try {
        const res = await fetch(<?= json_encode(base_url('api/live.php')) ?> + '?_=' + Date.now(), { cache: 'no-store' });
        const data = await res.json();
        await buildLiveShareCard(data);
      } catch (e) {}
    }

    function openFbShare(e) {
      if (e) e.preventDefault();
      const targetUrl = _sharePayload.fbUrl || ('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(_sharePayload.url) + '&quote=' + encodeURIComponent(_sharePayload.text));
      window.open(targetUrl, 'fbShareDialog', 'width=620,height=480,noopener,noreferrer');
      return false;
    }

    function closeShareModal() {
      const backdrop = document.getElementById('shareModalBackdrop');
      if (!backdrop) return;
      backdrop.classList.remove('open');
      document.body.style.overflow = '';
    }

    function downloadShareCard() {
      if (!_shareCardDataUrl) return;
      const a = document.createElement('a');
      a.href = _shareCardDataUrl;
      a.download = 'modhupur-fund-update.png';
      document.body.appendChild(a);
      a.click();
      a.remove();
    }

    async function copyShareLink() {
      const label = document.getElementById('shareCopyLabel');
      try {
        await navigator.clipboard.writeText(_sharePayload.text);
        if (label) {
          label.textContent = 'কপি হয়েছে ✓';
          setTimeout(() => { label.textContent = 'লিংক কপি করুন'; }, 2000);
        }
      } catch (e) {
        prompt('শেয়ার লিংক কপি করুন:', _sharePayload.url);
      }
    }

    async function triggerNativeShare() {
      if (!navigator.share) return;
      try {
        const shareData = {
          title: 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল',
          text: _sharePayload.text,
          url: _sharePayload.url
        };
        if (_shareCardBlob && navigator.canShare) {
          const file = new File([_shareCardBlob], 'modhupur-fund-update.png', { type: 'image/png' });
          if (navigator.canShare({ files: [file] })) {
            shareData.files = [file];
          }
        }
        await navigator.share(shareData);
      } catch (e) {}
    }
  </script>
</body>
</html>
