(() => {
  // Feature-detect native Popover API; load polyfill only when missing
  if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
    import('https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js');
  }

  const header = document.querySelector('.site-header');
  const inner = document.querySelector('.header-inner');
  const menu = document.getElementById('site-menu');

  if (header && inner && menu) {
    let lastCollapsedWidth = 0;

    const syncNavLayout = () => {
      const isCurrentlyWide = header.classList.contains('is-wide');
      const currentWidth = header.getBoundingClientRect().width;

      if (!isCurrentlyWide && currentWidth <= lastCollapsedWidth) {
        return;
      }

      const wasOpen = !isCurrentlyWide && menu.matches(':popover-open, .\\:popover-open');
      header.classList.add('is-measuring');
      header.classList.add('is-wide');
      menu.removeAttribute('popover');

      const fits = inner.scrollWidth <= inner.clientWidth;

      if (fits) {
        lastCollapsedWidth = 0;
      } else {
        header.classList.remove('is-wide');
        menu.setAttribute('popover', 'auto');
        lastCollapsedWidth = currentWidth;
        if (wasOpen && typeof menu.showPopover === 'function') {
          menu.showPopover();
        }
      }

      requestAnimationFrame(() => {
        header.classList.remove('is-measuring');
      });
    };

    if (typeof ResizeObserver === 'function') {
      const ro = new ResizeObserver(syncNavLayout);
      ro.observe(header);
      ro.observe(menu);
    } else {
      window.addEventListener('resize', syncNavLayout);
    }
    syncNavLayout();

    // Fallback for state-aware-sticky-headers when scroll-state queries aren't supported
    if (!CSS.supports('container-type', 'scroll-state')) {
      const sentinel = document.createElement('div');
      sentinel.setAttribute('aria-hidden', 'true');
      sentinel.style.cssText = 'position:absolute;top:0;left:0;width:1px;height:1px;pointer-events:none;';
      document.body.prepend(sentinel);

      const observer = new IntersectionObserver(
        ([entry]) => {
          header.classList.toggle('is-stuck', !entry.isIntersecting);
        },
        { threshold: [0] }
      );
      observer.observe(sentinel);
    }
  }

  // Live WIB Clock (Asia/Jakarta)
  const clockEl = document.getElementById('live-clock');
  if (clockEl) {
    const fmt = new Intl.DateTimeFormat('id-ID', {
      timeZone: 'Asia/Jakarta',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false
    });
    const updateClock = () => {
      clockEl.textContent = `${fmt.format(new Date())} WIB`;
    };
    updateClock();
    setInterval(updateClock, 15000);
  }

  // Breaking news ticker pause/play control (motion guide: label toggles without aria-pressed)
  const tickerBar = document.querySelector('.ticker-bar');
  const tickerToggle = document.querySelector('.ticker-toggle');
  if (tickerBar && tickerToggle) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
      tickerToggle.hidden = true;
    } else {
      tickerToggle.addEventListener('click', () => {
        const paused = tickerBar.classList.toggle('is-paused');
        tickerToggle.textContent = paused ? 'Play' : 'Pause';
      });
    }
  }

  // Channel filter pills for the news feed
  const filterButtons = document.querySelectorAll('.filter-pill');
  const feedCards = document.querySelectorAll('.news-feed-grid .news-card');
  const feedCount = document.querySelector('.feed-count');

  const applyFeedFilter = (filter) => {
    let visible = 0;
    feedCards.forEach((card) => {
      const matches = filter === 'all' || card.dataset.channel === filter;
      card.hidden = !matches;
      if (matches) visible += 1;
    });
    if (feedCount) {
      feedCount.textContent = `${visible} berita`;
    }
  };

  const applyFilterWithTransition = (filter) => {
    const canVT =
      typeof document.startViewTransition === 'function' &&
      !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (canVT) {
      document.startViewTransition(() => applyFeedFilter(filter));
    } else {
      applyFeedFilter(filter);
    }
  };

  if (filterButtons.length && feedCards.length) {
    filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const filter = btn.dataset.filter || 'all';
        filterButtons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        applyFilterWithTransition(filter);
      });
    });
  }

  // Quick Reader native <dialog> modal
  const readerDialog = document.getElementById('quick-reader');
  if (readerDialog) {
    const STORIES = {
      'lead-1': {
        byline: 'Redaksi purAIkerto · Purwokerto',
        readTime: '3 menit baca',
        url: '/radar/revitalisasi-pedestrian-jalan-jenderal-soedirman/',
        paragraphs: [
          'Dinas Pekerjaan Umum Banyumas menargetkan jalur pedestrian dan penerangan tematik di koridor Jalan Jenderal Soedirman rampung sebelum libur akhir tahun. Pekerjaan saat ini berfokus pada perapian batu andesit dan pemasangan lampu taman di sisi utara.',
          'Untuk mengurangi kepadatan sore hari, sejumlah titik parkir badan jalan dialihkan ke kantong parkir baru di sekitar Jalan Masjid dan eks-area pertokoan. Petugas Dishub ditempatkan di tiga simpang utama selama masa penyesuaian.'
        ]
      },
      'brief-1': {
        byline: 'Tim Signal · Stasiun Purwokerto',
        readTime: '2 menit baca',
        url: '/signal/lonjakan-tiket-kereta-daop-5-purwokerto/',
        paragraphs: [
          'Keterisian kursi kereta api Daop 5 Purwokerto untuk relasi Jakarta dan Yogyakarta melonjak 34 persen dalam 24 jam terakhir. Lonjakan tertinggi terjadi pada jadwal keberangkatan Jumat sore dan Minggu malam.',
          'Penumpang disarankan memanfaatkan fitur pemesanan resmi lebih awal karena beberapa rangkaian eksekutif hanya menyisakan kursi parsial.'
        ]
      },
      'brief-2': {
        byline: 'Tim Pulse · Purwokerto Selatan',
        readTime: '2 menit baca',
        url: '/pulse/pasar-malam-kreatif-taman-andhang-pangrenan/',
        paragraphs: [
          'Lebih dari 40 tenant kopi, kuliner malam, dan kriya lokal memadati kawasan Taman Andhang Pangrenan sejak pukul 17.00 WIB. Acara ini digelar kolaboratif oleh komunitas pelaku UMKM Banyumas.',
          'Pengelola menyiapkan panggung akustik ringan di sisi timur taman dan area parkir tambahan untuk menghindari penumpukan di Jalan Gerilya.'
        ]
      },
      'brief-3': {
        byline: 'Tim Tracker · Karangklesem',
        readTime: '2 menit baca',
        url: '/tracker/pengerjaan-drainase-simpang-karangklesem/',
        paragraphs: [
          'Pemasangan box culvert di Simpang Karangklesem dijadwalkan berlangsung pukul 22.00 hingga 04.00 WIB untuk meminimalkan gangguan lalu lintas siang hari.',
          'Selama pengerjaan, kendaraan berat dari arah selatan dialihkan melalui Jalan Gerilya menuju Bundaran Berkoh.'
        ]
      },
      'feed-1': {
        byline: 'Tim Radar · Baturraden',
        readTime: '2 menit baca',
        url: '/radar/imbauan-bmkg-hujan-lebat-lereng-slamet/',
        paragraphs: [
          'BMKG memantau pertumbuhan awan konvektif di lereng selatan Gunung Slamet yang berpotensi memicu hujan lebat disertai hembusan angin hingga pukul 20.00 WIB.',
          'Pengendara di jalur wisata Baturraden diminta mewaspadai jarak pandang terbatas dan potensi ranting patah.'
        ]
      },
      'feed-2': {
        byline: 'Tim Signal · Pasar Wage',
        readTime: '2 menit baca',
        url: '/signal/harga-cabai-bawang-pasar-wage-stabil/',
        paragraphs: [
          'Harga cabai rawit dan bawang merah di Pasar Wage mulai melandai setelah pasokan dari sentra sayur Banjarnegara dan Purbalingga kembali normal.',
          'Pedagang memperkirakan pasokan bertahan stabil hingga awal pekan depan seiring lancarnya distribusi pagi.'
        ]
      },
      'feed-3': {
        byline: 'Tim Pulse · Alun-Alun Purwokerto',
        readTime: '2 menit baca',
        url: '/pulse/usulan-jalur-aman-pesepeda-alun-alun-purwokerto/',
        paragraphs: [
          'Ratusan pesepeda lintas komunitas mengusulkan marka jalur aman pagi hari pada pukul 05.30–07.30 WIB di lingkar Alun-Alun Purwokerto.',
          'Usulan tersebut diharapkan memberi ruang nyaman bagi pesepeda tanpa mengganggu arus kendaraan warga yang berangkat kerja.'
        ]
      },
      'feed-4': {
        byline: 'Tim Tracker · Purwokerto Timur',
        readTime: '3 menit baca',
        url: '/tracker/layanan-akhir-pekan-mpp-banyumas/',
        paragraphs: [
          'Mal Pelayanan Publik (MPP) Banyumas membuka layanan tambahan Sabtu pagi untuk pengecekan pajak daerah dan pembaruan dokumen kependudukan.',
          'Langkah ini ditujukan bagi pekerja dan pelaku usaha yang kesulitan mengurus administrasi pada hari kerja.'
        ]
      },
      'feed-5': {
        byline: 'Tim Radar · Berkoh',
        readTime: '2 menit baca',
        url: '/radar/uji-coba-lampu-penyeberangan-pintar-rs-margono/',
        paragraphs: [
          'Dinas Perhubungan menguji coba lampu penyeberangan pintar di depan RSUD Prof. Dr. Margono Soekarjo dengan sensor suara untuk pejalan kaki.',
          'Evaluasi durasi lampu hijau penyeberangan akan dilakukan selama dua pekan ke depan pada jam besuk.'
        ]
      },
      'feed-6': {
        byline: 'Tim Pulse · Grendeng',
        readTime: '3 menit baca',
        url: '/pulse/klinik-digital-umkm-unsoed-ump-banyumas/',
        paragraphs: [
          'Kolaborasi mahasiswa Unsoed dan UMP membuka klinik digital gratis bagi pelaku UMKM di Purwokerto Selatan dan Grendeng.',
          'Materi pelatihan meliputi foto produk sederhana, pembukuan QRIS, serta pembaruan profil usaha di peta daring.'
        ]
      }
    };

    const tagEl = document.getElementById('reader-tag');
    const timeEl = document.getElementById('reader-time');
    const readTimeEl = document.getElementById('reader-readtime');
    const titleEl = document.getElementById('reader-title');
    const bodyEl = document.getElementById('reader-body');
    const bylineEl = document.getElementById('reader-byline');
    const channelLinkEl = document.getElementById('reader-channel-link');

    const openStoryInReader = (card, link) => {
      const storyId = card?.dataset.storyId;
      const story = storyId ? STORIES[storyId] : null;
      if (!card || !story) return false;

      const channel = card.dataset.channel || 'radar';
      readerDialog.dataset.channel = channel;

      if (tagEl) tagEl.textContent = channel.toUpperCase();
      if (timeEl) {
        const cardTime = card.querySelector('time');
        timeEl.textContent = cardTime ? cardTime.textContent : '';
        if (cardTime?.dateTime) timeEl.dateTime = cardTime.dateTime;
      }
      if (readTimeEl) readTimeEl.textContent = story.readTime;
      const headline = link ? link.textContent || '' : '';
      if (titleEl) titleEl.textContent = headline;
      if (bylineEl) bylineEl.textContent = story.byline;
      if (channelLinkEl) {
        channelLinkEl.href = story.url;
        channelLinkEl.textContent = 'Baca Artikel Lengkap →';
      }
      if (bodyEl) {
        bodyEl.replaceChildren(
          ...story.paragraphs.map((text) => {
            const p = document.createElement('p');
            p.textContent = text;
            return p;
          })
        );
      }

      readerDialog.showModal();
      return true;
    };

    document.querySelectorAll('.news-card a.card-link').forEach((link) => {
      link.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const card = link.closest('.news-card');
        if (openStoryInReader(card, link)) {
          event.preventDefault();
        }
      });
    });

    // Search Command Palette (Ctrl+K / Cari button)
    const searchDialog = document.getElementById('search-dialog');
    const searchTrigger = document.getElementById('search-trigger');
    const searchInput = document.getElementById('search-input');
    const searchStatus = document.getElementById('search-status');
    const searchResults = document.getElementById('search-results');

    if (searchDialog && searchInput && searchResults) {
      const CHANNELS = [
        { type: 'channel', title: 'Kanal Radar — Koran Banyumas', channel: 'radar', url: '/radar/', meta: 'KANAL 01' },
        { type: 'channel', title: 'Kanal Signal — Kampus & Sekolah', channel: 'signal', url: '/signal/', meta: 'KANAL 02' },
        { type: 'channel', title: 'Kanal Pulse — Pemkab Banyumas', channel: 'pulse', url: '/pulse/', meta: 'KANAL 03' },
        { type: 'channel', title: 'Kanal Tracker — Lapak Aduan & SIGAOKMAS', channel: 'tracker', url: '/tracker/', meta: 'KANAL 04' }
      ];

      const storyItems = [...document.querySelectorAll('.news-card[data-story-id]')].map((card) => {
        const link = card.querySelector('a.card-link');
        const p = card.querySelector('p');
        const footer = card.querySelector('footer');
        const channel = card.dataset.channel || 'radar';
        return {
          type: 'story',
          storyId: card.dataset.storyId || '',
          card,
          link,
          title: link?.textContent?.trim() || '',
          summary: p?.textContent?.trim() || '',
          location: footer?.textContent?.trim() || '',
          channel,
          meta: channel.toUpperCase()
        };
      });

      const renderSearch = (query) => {
        const q = query.trim().toLowerCase();
        const matches = [...CHANNELS, ...storyItems].filter((item) => {
          if (!q) return true;
          return (
            item.title.toLowerCase().includes(q) ||
            (item.summary || '').toLowerCase().includes(q) ||
            (item.location || '').toLowerCase().includes(q) ||
            item.channel.toLowerCase().includes(q)
          );
        });

        if (searchStatus) {
          searchStatus.textContent = matches.length ? `${matches.length} hasil ditemukan` : 'Tidak ada hasil yang cocok.';
        }

        searchResults.replaceChildren(
          ...matches.slice(0, 10).map((item) => {
            const li = document.createElement('li');
            if (item.type === 'channel') {
              const a = document.createElement('a');
              a.className = 'search-result-btn';
              a.href = item.url;
              a.dataset.channel = item.channel;
              const badge = document.createElement('span');
              badge.className = 'news-tag';
              badge.textContent = item.meta;
              const label = document.createElement('span');
              label.textContent = item.title;
              a.append(badge, label);
              li.append(a);
            } else {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'search-result-btn';
              btn.dataset.channel = item.channel;
              const badge = document.createElement('span');
              badge.className = 'news-tag';
              badge.textContent = item.meta;
              const label = document.createElement('span');
              label.textContent = item.title;
              btn.append(badge, label);
              btn.addEventListener('click', () => {
                searchDialog.close();
                openStoryInReader(item.card, item.link);
              });
              li.append(btn);
            }
            return li;
          })
        );
      };

      const openSearch = () => {
        searchInput.value = '';
        renderSearch('');
        searchDialog.showModal();
        searchInput.focus();
      };

      if (searchTrigger) {
        searchTrigger.addEventListener('click', openSearch);
      }

      searchInput.addEventListener('input', () => {
        renderSearch(searchInput.value);
      });

      document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
          const active = document.activeElement;
          const isTyping = active && active.matches('input, textarea, [contenteditable]');
          if (isTyping && active !== searchInput) return;
          event.preventDefault();
          if (searchDialog.open) {
            searchDialog.close();
          } else {
            openSearch();
          }
        }
      });
    }

    // Top-layer exit fallback + closedby="any" fallback across all modal dialogs
    let supportsDisplayTransition;
    const canTransitionDisplay = () => {
      if (supportsDisplayTransition !== undefined) return supportsDisplayTransition;
      if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
        return false;
      }
      const probe = document.createElement('div');
      probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
      document.body.appendChild(probe);
      getComputedStyle(probe).display;
      probe.style.display = 'none';
      supportsDisplayTransition = getComputedStyle(probe).display === 'block';
      probe.remove();
      return supportsDisplayTransition;
    };

    const supportsTopLayerExit = () => window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay();

    const closeTopLayer = async (dlg) => {
      if (!dlg.open) return;
      if (!supportsTopLayerExit()) {
        dlg.setAttribute('data-closing', '');
        const animations = dlg.getAnimations({ subtree: true });
        if (animations.length > 0) {
          await Promise.race([
            Promise.allSettled(animations.map((a) => a.finished)),
            new Promise((r) => setTimeout(r, 900))
          ]);
        }
        if (!dlg.hasAttribute('data-closing')) return;
        dlg.removeAttribute('data-closing');
      }
      dlg.close();
    };

    document.querySelectorAll('dialog[closedby="any"]').forEach((dlg) => {
      dlg.addEventListener('close', () => {
        dlg.removeAttribute('data-closing');
        dlg.returnValue = '';
      });

      dlg.addEventListener('cancel', (event) => {
        if (!supportsTopLayerExit()) {
          event.preventDefault();
          closeTopLayer(dlg);
        }
      });

      dlg.querySelectorAll('form[method="dialog"]').forEach((form) => {
        form.addEventListener('submit', (event) => {
          if (!supportsTopLayerExit()) {
            event.preventDefault();
            closeTopLayer(dlg);
          }
        });
      });

      if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e) => {
          const r = dlg.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dlg.addEventListener('pointerdown', (e) => {
          pressedOutside = outside(e);
        });
        dlg.addEventListener('pointerup', (e) => {
          if (pressedOutside && outside(e)) {
            closeTopLayer(dlg);
          }
        });
      }
    });
  }

  // Universal Scroll Reveal & Hero Parallax fallback when CSS scroll-driven animations aren't supported
  if (
    !CSS.supports('(animation-timeline: view()) and (animation-range: entry)') &&
    !window.matchMedia('(prefers-reduced-motion: reduce)').matches
  ) {
    const revealTargets = document.querySelectorAll('.ai-brief, .news-card, .stat-card, .collage-panel');
    if (revealTargets.length && 'IntersectionObserver' in window) {
      revealTargets.forEach((el, idx) => {
        el.classList.add('reveal-pending');
        el.style.transitionDelay = `${(idx % 4) * 55}ms`;
      });

      const revealObs = new IntersectionObserver(
        (entries, obs) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-revealed');
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12 }
      );
      revealTargets.forEach((el) => revealObs.observe(el));
    }

    const hero = document.querySelector('.hero');
    if (hero && 'IntersectionObserver' in window) {
      const sun = hero.querySelector('.sunset-sun');
      const slamet = hero.querySelector('.slamet');
      const teratai = hero.querySelector('.teratai');
      const heroContent = hero.querySelector('.hero-content');
      let heroActive = true;

      const updateParallax = () => {
        if (!heroActive) return;
        const rect = hero.getBoundingClientRect();
        const progress = Math.min(1, Math.max(0, -rect.top / Math.max(1, rect.height)));
        if (sun) sun.style.transform = `translateY(${progress * 80}px)`;
        if (slamet) slamet.style.transform = `translateY(${progress * 38}px)`;
        if (teratai) teratai.style.transform = `translateY(${progress * 18}px)`;
        if (heroContent) heroContent.style.transform = `translateY(${progress * -26}px)`;
      };

      const heroObs = new IntersectionObserver(
        ([entry]) => {
          heroActive = entry.isIntersecting;
          if (heroActive) updateParallax();
        },
        { threshold: 0 }
      );
      heroObs.observe(hero);
      window.addEventListener('scroll', updateParallax, { passive: true });
    }
  }
})();
