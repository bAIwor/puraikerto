<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_id_date(int $ts): string
{
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tz = new DateTimeZone('Asia/Jakarta');
    $dt = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    $dayName = $days[(int)$dt->format('w')] ?? '';
    $monthName = $months[(int)$dt->format('n')] ?? $dt->format('M');
    return $dayName . ', ' . (int)$dt->format('j') . ' ' . $monthName . ' ' . $dt->format('Y');
}

function format_short_date(string $iso, string $fallbackLabel): string
{
    $ts = $iso !== '' ? strtotime($iso) : false;
    if ($ts === false) {
        return $fallbackLabel !== '' ? $fallbackLabel : 'Hari ini';
    }
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tz = new DateTimeZone('Asia/Jakarta');
    $dt = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    $monthName = $months[(int)$dt->format('n')] ?? $dt->format('M');
    return (int)$dt->format('j') . ' ' . $monthName . ' ' . $dt->format('Y');
}

$postsPath = __DIR__ . '/data/posts.json';
$rawPosts = [];
if (is_file($postsPath)) {
    $rawJson = file_get_contents($postsPath);
    $decoded = json_decode($rawJson !== false ? $rawJson : '[]', true);
    if (is_array($decoded)) {
        $rawPosts = $decoded;
    }
}

$channelOrder = ['radar', 'signal', 'pulse', 'tracker'];
$posts = [];
foreach ($rawPosts as $idx => $item) {
    if (!is_array($item)) {
        continue;
    }
    $ch = strtolower(trim((string)($item['channel'] ?? '')));
    $slug = strtolower(trim((string)($item['slug'] ?? '')));
    if (!in_array($ch, $channelOrder, true) || $slug === '') {
        continue;
    }
    $id = trim((string)($item['id'] ?? ($ch . '-' . $idx)));
    $byline = trim((string)($item['byline'] ?? ''));
    if ($byline === '' || strtolower($byline) === 'baiwor') {
        $byline = 'bAIwor Agentic Indonesia';
    }
    $pubIso = trim((string)($item['published_iso'] ?? ''));
    $ts = $pubIso !== '' ? strtotime($pubIso) : false;
    $posts[] = [
        'id'              => $id,
        'vt_name'         => preg_replace('/[^a-zA-Z0-9_-]/', '-', $id) ?: ('post-' . $idx),
        'channel'         => $ch,
        'channel_upper'   => strtoupper($ch),
        'slug'            => $slug,
        'url'             => '/' . $ch . '/' . $slug . '/',
        'title'           => (string)($item['title'] ?? ''),
        'summary'         => (string)($item['summary'] ?? ''),
        'byline'          => $byline,
        'location'        => (string)($item['location'] ?? 'Purwokerto'),
        'published_iso'   => $pubIso,
        'published_label' => (string)($item['published_label'] ?? ''),
        'read_time'       => (string)($item['read_time'] ?? '2 menit baca'),
        'paragraphs'      => is_array($item['paragraphs'] ?? null) ? array_values($item['paragraphs']) : [],
        'ts'              => $ts !== false ? $ts : 0,
        'idx'             => $idx,
    ];
}

usort($posts, static function (array $a, array $b): int {
    if ($a['ts'] !== $b['ts']) {
        return $b['ts'] <=> $a['ts'];
    }
    return $a['idx'] <=> $b['idx'];
});

$byChannel = [];
foreach ($channelOrder as $ch) {
    foreach ($posts as $p) {
        if ($p['channel'] === $ch) {
            $byChannel[$ch] = $p;
            break;
        }
    }
}

$latestTs = 0;
foreach ($posts as $p) {
    if ($p['ts'] > $latestTs) {
        $latestTs = $p['ts'];
    }
}
if ($latestTs <= 0) {
    $latestTs = time();
}

$tz = new DateTimeZone('Asia/Jakarta');
$latestDt = (new DateTimeImmutable('@' . $latestTs))->setTimezone($tz);
$briefTimeIso = $latestDt->format('c');
$briefTimeLabel = 'Diperbarui ' . $latestDt->format('H:i') . ' WIB';
$sectionDateIso = $latestDt->format('Y-m-d');
$sectionDateLabel = format_id_date($latestTs);

$leadPost = $byChannel['radar'] ?? ($posts[0] ?? null);
$railPosts = [];
foreach ($channelOrder as $ch) {
    if (!isset($byChannel[$ch])) {
        continue;
    }
    if ($leadPost !== null && $byChannel[$ch]['id'] === $leadPost['id']) {
        continue;
    }
    $railPosts[] = $byChannel[$ch];
}

$storiesMap = [];
foreach ($posts as $p) {
    $storiesMap[$p['id']] = [
        'byline'     => $p['byline'],
        'readTime'   => $p['read_time'],
        'url'        => $p['url'],
        'paragraphs' => array_slice(array_map('strval', $p['paragraphs']), 0, 2),
    ];
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#0B0F2B" />
  <title>purAIkerto | Portal Berita Banyumas &amp; Purwokerto</title>
  <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter+Tight:wght@500;700&family=Yellowtail&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/assets/style.css?v=27" />
</head>
<body id="top">
  <div class="scroll-progress" id="scroll-progress"></div>
  <header class="site-header">
    <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>
    <div class="header-inner">
      <a class="site-logo" href="/" aria-current="page">
        <span class="logo-badge" aria-hidden="true">P</span>
        <span>purAIkerto</span>
      </a>

      <div class="header-actions">
        <button type="button" id="search-trigger" class="search-trigger" aria-label="Cari berita dan kanal">
          <span>Cari</span>
          <kbd aria-hidden="true">Ctrl K</kbd>
        </button>

        <nav class="site-nav" aria-label="Primary">
          <button
            class="menu-button"
            type="button"
            popovertarget="site-menu"
            popovertargetaction="toggle"
            aria-controls="site-menu"
          >
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square">
              <line x1="3" y1="6" x2="21" y2="6" />
              <line x1="3" y1="12" x2="21" y2="12" />
              <line x1="3" y1="18" x2="21" y2="18" />
            </svg>
            <span>Menu</span>
          </button>

          <ul id="site-menu" class="site-menu" popover="auto">
            <li><a href="/radar/">Radar</a></li>
            <li><a href="/signal/">Signal</a></li>
            <li><a href="/pulse/">Pulse</a></li>
            <li><a href="/tracker/">Tracker</a></li>
            <li><a href="/baiwor/">bAIwor</a></li>
          </ul>
        </nav>
      </div>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="sunset-sun" aria-hidden="true"></div>
      <svg class="slamet" aria-hidden="true" viewBox="0 0 1200 260" preserveAspectRatio="none" fill="currentColor">
        <path d="M0 260 L0 218 L150 198 L310 158 L440 172 L555 78 L605 38 L652 74 L760 154 L910 132 L1065 186 L1200 176 L1200 260 Z"/>
      </svg>
      <div class="sunset-ocean" aria-hidden="true"></div>
      <svg class="teratai" aria-hidden="true" viewBox="0 0 120 300" fill="currentColor">
        <path d="M55 295 L51 112 L69 112 L65 295 Z"/>
        <path d="M44 128 L76 128 L72 114 L48 114 Z"/>
        <path d="M36 106 C36 82 52 62 60 44 C68 62 84 82 84 106 L74 114 L46 114 Z"/>
        <path d="M26 104 C28 84 40 72 50 68 C44 82 44 96 46 110 Z"/>
        <path d="M94 104 C92 84 80 72 70 68 C76 82 76 96 74 110 Z"/>
        <rect x="58" y="18" width="4" height="28"/>
      </svg>

      <svg class="palm palm--left" aria-hidden="true" viewBox="0 0 220 340" fill="currentColor">
        <path d="M58 340 C66 250 80 175 110 105 L122 108 C96 178 86 252 80 340 Z"/>
        <path d="M114 108 C84 88 44 92 14 116 C42 106 78 106 108 118 Z"/>
        <path d="M114 106 C76 68 38 60 6 72 C42 74 78 86 108 112 Z"/>
        <path d="M116 105 C98 54 64 28 28 24 C64 42 92 70 112 108 Z"/>
        <path d="M118 105 C132 54 166 32 204 34 C166 46 138 72 120 108 Z"/>
        <path d="M118 108 C154 76 190 78 218 104 C184 92 152 94 120 116 Z"/>
        <path d="M116 112 C146 112 178 130 198 162 C172 138 144 126 116 120 Z"/>
      </svg>

      <svg class="palm palm--mid" aria-hidden="true" viewBox="0 0 200 320" fill="currentColor">
        <path d="M126 320 C122 238 112 172 90 106 L100 104 C124 170 136 238 144 320 Z"/>
        <path d="M94 106 C64 88 32 94 6 118 C34 108 64 108 92 116 Z"/>
        <path d="M95 104 C66 64 34 54 8 64 C38 68 68 84 92 108 Z"/>
        <path d="M98 104 C112 58 144 36 180 38 C146 50 120 74 100 108 Z"/>
        <path d="M98 108 C134 80 168 84 194 112 C164 98 134 98 100 116 Z"/>
      </svg>

      <svg class="palm palm--right" aria-hidden="true" viewBox="0 0 240 360" fill="currentColor">
        <path d="M178 360 C170 264 152 182 122 104 L110 108 C136 184 150 266 156 360 Z"/>
        <path d="M116 106 C148 84 190 88 224 114 C192 102 154 102 122 116 Z"/>
        <path d="M116 104 C156 62 198 54 232 68 C194 70 154 84 122 110 Z"/>
        <path d="M114 103 C132 48 168 20 206 16 C168 36 138 66 118 106 Z"/>
        <path d="M112 103 C96 50 58 26 18 28 C58 42 88 70 110 106 Z"/>
        <path d="M112 106 C74 72 34 74 4 102 C40 88 74 90 110 114 Z"/>
        <path d="M114 110 C82 112 48 132 26 166 C54 140 84 126 114 118 Z"/>
      </svg>

      <div class="hero-content">
        <div class="hero-lockup">
          <span class="hero-script">Welcome to</span>
          <h1 id="main-content" tabindex="-1" class="hero-title hero-title--brand">
            <span class="hero-word hero-word--brand" data-text="purAIkerto"><span class="brand-part brand-part--pur">pur</span><span class="brand-part brand-part--ai">AI</span><span class="brand-part brand-part--kerto">kerto</span></span>
          </h1>
        </div>
        <p class="hero-caption">PORTAL BERITA · BANYUMAS · PURWOKERTO</p>
      </div>
    </section>

    <section class="ticker-bar" aria-label="Berita Terkini">
      <span class="on-air"><span class="on-air-dot" aria-hidden="true"></span>ON AIR</span>
      <span class="ticker-label">BREAKING</span>
      <div class="ticker-viewport">
        <ul class="ticker-track">
          <?php foreach ($byChannel as $ch => $item): ?>
          <li><a href="<?= e($item['url']) ?>"><span class="ticker-tag" data-channel="<?= e($ch) ?>"><?= e($item['channel_upper']) ?></span> <?= e($item['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <ul class="ticker-track" aria-hidden="true">
          <?php foreach ($byChannel as $ch => $item): ?>
          <li><a href="<?= e($item['url']) ?>" tabindex="-1"><span class="ticker-tag" data-channel="<?= e($ch) ?>"><?= e($item['channel_upper']) ?></span> <?= e($item['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <time id="live-clock" class="live-clock" aria-label="Waktu Purwokerto">--:-- WIB</time>
      <button type="button" class="ticker-toggle">Pause</button>
    </section>

    <section class="ai-brief-section" aria-labelledby="brief-heading">
      <div class="ai-brief">
        <div class="brief-head">
          <span class="brief-badge">AI BRIEF · 30 DETIK</span>
          <h2 id="brief-heading" class="brief-title">Intisari Hari Ini</h2>
          <time datetime="<?= e($briefTimeIso) ?>" class="brief-time"><?= e($briefTimeLabel) ?></time>
        </div>
        <ol class="brief-list">
          <?php $num = 1; foreach ($byChannel as $item): ?>
          <li><span class="brief-num" aria-hidden="true"><?= e(str_pad((string)$num, 2, '0', STR_PAD_LEFT)) ?></span><span><?= e($item['summary']) ?></span></li>
          <?php $num += 1; endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="news-section" aria-labelledby="news-heading">
      <div class="section-head">
        <h2 id="news-heading" class="section-title">Headline Hari Ini</h2>
        <span class="section-script">Banyumas &amp; Sekitarnya</span>
        <time datetime="<?= e($sectionDateIso) ?>" class="section-date"><?= e($sectionDateLabel) ?></time>
      </div>

      <div class="news-magazine">
        <?php if ($leadPost !== null): ?>
        <article class="news-card news-card--lead" data-channel="<?= e($leadPost['channel']) ?>" data-story-id="<?= e($leadPost['id']) ?>">
          <div class="media news-lead-art" aria-hidden="true">
            <svg viewBox="0 0 640 360" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="leadSky" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#0B0F2B"/>
                  <stop offset="38%" stop-color="#BC6CFF" stop-opacity="0.45"/>
                  <stop offset="72%" stop-color="#FF5CA8"/>
                  <stop offset="100%" stop-color="#FFB86B"/>
                </linearGradient>
                <linearGradient id="leadSun" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#FFB86B"/>
                  <stop offset="100%" stop-color="#FF5CA8"/>
                </linearGradient>
                <pattern id="leadDots" width="8" height="8" patternUnits="userSpaceOnUse">
                  <circle cx="2" cy="2" r="1" fill="#05060F" fill-opacity="0.18"/>
                </pattern>
              </defs>
              <rect width="640" height="360" fill="url(#leadSky)"/>
              <circle cx="465" cy="195" r="78" fill="url(#leadSun)"/>
              <rect x="380" y="195" width="170" height="5" fill="#0B0F2B" fill-opacity="0.55"/>
              <rect x="380" y="210" width="170" height="7" fill="#0B0F2B" fill-opacity="0.65"/>
              <rect x="380" y="227" width="170" height="9" fill="#0B0F2B" fill-opacity="0.8"/>
              <path d="M0 245 L140 212 L255 170 L320 132 L385 168 L510 198 L640 220 L640 245 Z" fill="#0B0F2B"/>
              <path d="M96 245 L93 145 L103 145 L100 245 Z" fill="#05060F"/>
              <path d="M84 148 C86 132 95 120 98 110 C101 120 110 132 112 148 Z" fill="#05060F"/>
              <circle cx="98" cy="102" r="3" fill="#00F0FF"/>
              <path d="M0 245 L55 245 L55 198 L95 198 L95 245 L140 245 L140 175 L195 175 L195 245 L235 245 L235 208 L295 208 L295 245 L345 245 L345 152 L395 152 L395 245 L520 245 L520 185 L575 185 L575 245 L640 245 L640 360 L0 360 Z" fill="#05060F"/>
              <path d="M0 265 H640 M0 288 H640 M0 318 H640 M0 350 H640" stroke="#00F0FF" stroke-opacity="0.34" stroke-width="1.5"/>
              <path d="M320 245 L120 360 M320 245 L230 360 M320 245 L410 360 M320 245 L520 360" stroke="#00F0FF" stroke-opacity="0.24" stroke-width="1.5"/>
              <circle cx="170" cy="242" r="3" fill="#FF5CA8"/>
              <circle cx="265" cy="242" r="3" fill="#FF5CA8"/>
              <circle cx="430" cy="242" r="3" fill="#FF5CA8"/>
              <rect width="640" height="360" fill="url(#leadDots)"/>
            </svg>
            <span class="lead-badge">UTAMA · <?= e($leadPost['channel_upper']) ?></span>
          </div>

          <header>
            <div class="news-meta">
              <span class="news-tag"><?= e($leadPost['channel_upper']) ?></span>
              <time datetime="<?= e($leadPost['published_iso']) ?>"><?= e(format_short_date($leadPost['published_iso'], $leadPost['published_label'])) ?></time>
            </div>
            <h3><a class="card-link" href="<?= e($leadPost['url']) ?>"><?= e($leadPost['title']) ?></a></h3>
          </header>

          <p><?= e($leadPost['summary']) ?></p>

          <footer>
            <span><?= e($leadPost['byline']) ?></span>
            <span><?= e($leadPost['read_time']) ?></span>
          </footer>
        </article>
        <?php endif; ?>

        <div class="news-rail">
          <?php foreach ($railPosts as $item): ?>
          <article class="news-card news-card--brief" data-channel="<?= e($item['channel']) ?>" data-story-id="<?= e($item['id']) ?>">
            <header>
              <div class="news-meta">
                <span class="news-tag"><?= e($item['channel_upper']) ?></span>
                <time datetime="<?= e($item['published_iso']) ?>"><?= e(format_short_date($item['published_iso'], $item['published_label'])) ?></time>
              </div>
              <h3><a class="card-link" href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></h3>
            </header>
            <p><?= e($item['summary']) ?></p>
          </article>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="feed-toolbar">
        <div class="filter-group" role="group" aria-label="Filter kanal berita">
          <button type="button" class="filter-pill" data-filter="all" aria-pressed="true">Semua</button>
          <button type="button" class="filter-pill" data-filter="radar" data-channel="radar" aria-pressed="false">Radar</button>
          <button type="button" class="filter-pill" data-filter="signal" data-channel="signal" aria-pressed="false">Signal</button>
          <button type="button" class="filter-pill" data-filter="pulse" data-channel="pulse" aria-pressed="false">Pulse</button>
          <button type="button" class="filter-pill" data-filter="tracker" data-channel="tracker" aria-pressed="false">Tracker</button>
        </div>
        <span class="feed-count" aria-live="polite"><?= count($posts) ?> berita</span>
      </div>

      <div class="news-feed-grid">
        <?php foreach ($posts as $item): ?>
        <article class="news-card news-card--feed" data-channel="<?= e($item['channel']) ?>" data-story-id="<?= e($item['id']) ?>" style="view-transition-name: <?= e($item['vt_name']) ?>">
          <header>
            <div class="news-meta">
              <span class="news-tag"><?= e($item['channel_upper']) ?></span>
              <time datetime="<?= e($item['published_iso']) ?>"><?= e(format_short_date($item['published_iso'], $item['published_label'])) ?></time>
            </div>
            <h3><a class="card-link" href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></h3>
          </header>
          <p><?= e($item['summary']) ?></p>
          <footer>
            <span><?= e($item['location']) ?></span>
            <span><?= e($item['read_time']) ?></span>
          </footer>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="collage-section" aria-labelledby="channels-heading">
      <div class="section-head">
        <h2 id="channels-heading" class="section-title">Kanal purAIkerto</h2>
        <span class="section-script">Empat sudut pandang</span>
      </div>

      <div class="collage-grid">
        <a class="collage-panel" href="/radar/">
          <div class="panel-art">
            <div class="panel-halftone" aria-hidden="true"></div>
            <span class="panel-num">01</span>
            <div class="panel-footer">
              <h3 class="panel-name">Radar</h3>
              <span class="panel-script">koran banyumas</span>
            </div>
          </div>
        </a>
        <a class="collage-panel" href="/signal/">
          <div class="panel-art">
            <div class="panel-halftone" aria-hidden="true"></div>
            <span class="panel-num">02</span>
            <div class="panel-footer">
              <h3 class="panel-name">Signal</h3>
              <span class="panel-script">kampus &amp; sekolah</span>
            </div>
          </div>
        </a>
        <a class="collage-panel" href="/pulse/">
          <div class="panel-art">
            <div class="panel-halftone" aria-hidden="true"></div>
            <span class="panel-num">03</span>
            <div class="panel-footer">
              <h3 class="panel-name">Pulse</h3>
              <span class="panel-script">pemkab banyumas</span>
            </div>
          </div>
        </a>
        <a class="collage-panel" href="/tracker/">
          <div class="panel-art">
            <div class="panel-halftone" aria-hidden="true"></div>
            <span class="panel-num">04</span>
            <div class="panel-footer">
              <h3 class="panel-name">Tracker</h3>
              <span class="panel-script">aduan &amp; harga pasar</span>
            </div>
          </div>
        </a>
      </div>
    </section>
  </main>

  <dialog id="quick-reader" class="reader-dialog" closedby="any" aria-labelledby="reader-title">
    <div class="reader-head">
      <div class="news-meta">
        <span class="news-tag" id="reader-tag">RADAR</span>
        <time id="reader-time"></time>
        <span id="reader-readtime"></span>
      </div>
      <form method="dialog">
        <button type="submit" class="reader-close" autofocus>← Kembali</button>
      </form>
    </div>
    <div class="reader-shell">
      <h1 id="reader-title" class="reader-title"></h1>
      <div id="reader-body" class="reader-body"></div>
      <div class="reader-foot">
        <span id="reader-byline"></span>
        <a id="reader-channel-link" class="reader-link" href="/radar/">Baca Artikel Lengkap →</a>
      </div>
    </div>
  </dialog>

  <dialog id="search-dialog" class="search-dialog" closedby="any" aria-labelledby="search-title">
    <div class="reader-head">
      <h1 id="search-title" class="search-title">Cari di purAIkerto</h1>
      <form method="dialog">
        <button type="submit" class="reader-close">Tutup</button>
      </form>
    </div>
    <label for="search-input" class="visually-hidden">Kata kunci berita atau kanal</label>
    <input id="search-input" class="search-input" type="search" placeholder="Cari berita Banyumas, pasar, kereta, atau kanal..." autocomplete="off" autofocus />
    <p id="search-status" class="search-status" role="status"></p>
    <ul id="search-results" class="search-results"></ul>
  </dialog>

  <footer class="site-footer">
    <span>© 2026 purAIkerto. All rights reserved.</span>
    <a class="footer-top" href="#top">↑ Ke Atas</a>
    <span>LEONIDA EDITION</span>
  </footer>
  <script id="puraikerto-stories" type="application/json"><?= json_encode($storiesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="/assets/main.js?v=25"></script>
</body>
</html>
