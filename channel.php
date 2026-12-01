<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_404(): void
{
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    $notFoundPath = __DIR__ . '/404.html';
    if (is_file($notFoundPath)) {
        readfile($notFoundPath);
    } else {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 | purAIkerto</title></head><body><h1>404 - Kanal Tidak Ditemukan</h1><p><a href="/">Kembali ke Beranda</a></p></body></html>';
    }
    exit;
}

$channel = strtolower(trim((string)($_GET['channel'] ?? '')));

$channels = [
    'radar' => [
        'label'  => 'Radar',
        'upper'  => 'RADAR',
        'script' => 'koran banyumas',
        'num'    => '01 / 04',
        'desc'   => 'Berita harian dari 4 koran lokal Banyumas: Radar Banyumas, SerayuNews, RRI Purwokerto, dan Suara Banyumas.',
    ],
    'signal' => [
        'label'  => 'Signal',
        'upper'  => 'SIGNAL',
        'script' => 'kampus & sekolah',
        'num'    => '02 / 04',
        'desc'   => 'Kabar 6 kampus Purwokerto (UNSOED, UMP, UNWIKU, Tel-U, UIN Saizu, Amikom) serta berita sekolah Dinas Pendidikan Banyumas.',
    ],
    'pulse' => [
        'label'  => 'Pulse',
        'upper'  => 'PULSE',
        'script' => 'pemkab banyumas',
        'num'    => '03 / 04',
        'desc'   => 'Berita resmi Pemkab Banyumas, layanan publik, agenda event, wisata, dan kuliner Banyumas.',
    ],
    'tracker' => [
        'label'  => 'Tracker',
        'upper'  => 'TRACKER',
        'script' => 'aduan & harga pasar',
        'num'    => '04 / 04',
        'desc'   => 'Pantauan aduan warga Lapak Aduan Banyumas dan harga bahan pokok harian SIGAOKMAS 24 pasar.',
    ],
    'baiwor' => [
        'label'  => 'bAIwor',
        'upper'  => 'bAIwor',
        'script' => 'kolom ai permanen',
        'num'    => 'ARSIP PERMANEN · AI',
        'desc'   => 'Tulisan, analisis tren, model, coding agent, dan perkembangan AI berbahasa Indonesia yang ditulis permanen oleh bAIwor.',
    ],
];

if (!isset($channels[$channel])) {
    render_404();
}

$meta = $channels[$channel];
$postsPath = $channel === 'baiwor' ? __DIR__ . '/data/baiwor-posts.json' : __DIR__ . '/data/posts.json';
$allPosts = [];
if (is_file($postsPath)) {
    $rawJson = file_get_contents($postsPath);
    $decoded = json_decode($rawJson !== false ? $rawJson : '[]', true);
    if (is_array($decoded)) {
        $allPosts = $decoded;
    }
}

$channelPosts = array_values(array_filter(
    $allPosts,
    static fn($item): bool => is_array($item) && strtolower((string)($item['channel'] ?? '')) === $channel
));

$postCount = count($channelPosts);
$canonicalUrl = 'https://puraikerto.my.id/' . $channel . '/';
$pageTitle = $meta['label'] . ' | purAIkerto';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#0B0F2B" />
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($meta['desc']) ?>" />
  <link rel="canonical" href="<?= e($canonicalUrl) ?>" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="purAIkerto" />
  <meta property="og:locale" content="id_ID" />
  <meta property="og:title" content="<?= e($pageTitle) ?>" />
  <meta property="og:description" content="<?= e($meta['desc']) ?>" />
  <meta property="og:url" content="<?= e($canonicalUrl) ?>" />
  <meta name="twitter:card" content="summary" />
  <meta name="twitter:title" content="<?= e($pageTitle) ?>" />
  <meta name="twitter:description" content="<?= e($meta['desc']) ?>" />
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
      <a class="site-logo" href="/">
        <span class="logo-badge" aria-hidden="true">P</span>
        <span>purAIkerto</span>
      </a>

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
          <li><a href="/radar/"<?= $channel === 'radar' ? ' aria-current="page"' : '' ?>>Radar</a></li>
          <li><a href="/signal/"<?= $channel === 'signal' ? ' aria-current="page"' : '' ?>>Signal</a></li>
          <li><a href="/pulse/"<?= $channel === 'pulse' ? ' aria-current="page"' : '' ?>>Pulse</a></li>
          <li><a href="/tracker/"<?= $channel === 'tracker' ? ' aria-current="page"' : '' ?>>Tracker</a></li>
          <li><a href="/baiwor/"<?= $channel === 'baiwor' ? ' aria-current="page"' : '' ?>>bAIwor</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main>
    <section class="hero hero--postcard hero--<?= e($channel) ?>">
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
      </svg>

      <svg class="palm palm--right" aria-hidden="true" viewBox="0 0 240 360" fill="currentColor">
        <path d="M178 360 C170 264 152 182 122 104 L110 108 C136 184 150 266 156 360 Z"/>
        <path d="M116 106 C148 84 190 88 224 114 C192 102 154 102 122 116 Z"/>
        <path d="M116 104 C156 62 198 54 232 68 C194 70 154 84 122 110 Z"/>
        <path d="M114 103 C132 48 168 20 206 16 C168 36 138 66 118 106 Z"/>
        <path d="M112 103 C96 50 58 26 18 28 C58 42 88 70 110 106 Z"/>
        <path d="M112 106 C74 72 34 74 4 102 C40 88 74 90 110 114 Z"/>
      </svg>

      <div class="hero-content">
        <div class="hero-lockup">
          <span class="hero-script">Greetings from</span>
          <h1 id="main-content" tabindex="-1" class="hero-title">
            <span class="hero-word" data-text="<?= e($meta['upper']) ?>"><?= e($meta['upper']) ?></span>
          </h1>
        </div>
        <p class="hero-num"><?= e($meta['num']) ?></p>
      </div>
    </section>

    <section class="channel-feed" data-channel="<?= e($channel) ?>" aria-labelledby="channel-feed-heading">
      <div class="channel-feed-inner">
        <nav class="breadcrumb" aria-label="Breadcrumbs">
          <ol>
            <li><a href="/">Home</a></li>
            <li><a href="/<?= e($channel) ?>/" aria-current="page"><?= e($meta['label']) ?></a></li>
          </ol>
        </nav>

        <div class="section-head">
          <h2 id="channel-feed-heading" class="section-title"><?= $channel === 'baiwor' ? 'Kolom bAIwor' : 'Artikel ' . e($meta['label']) ?></h2>
          <span class="section-script"><?= e($meta['script']) ?></span>
          <span class="feed-count"><?= $postCount ?> <?= $channel === 'baiwor' ? 'artikel' : 'berita' ?></span>
        </div>

        <?php if ($postCount > 0): ?>
        <div class="news-feed-grid">
          <?php foreach ($channelPosts as $item): ?>
          <?php
            $itemSlug = strtolower((string)($item['slug'] ?? ''));
            $itemUrl = '/' . $channel . '/' . $itemSlug . '/';
          ?>
          <article class="news-card news-card--feed" data-channel="<?= e($channel) ?>">
            <header>
              <div class="news-meta">
                <span class="news-tag"><?= e($meta['upper']) ?></span>
                <?php if (!empty($item['published_label'])): ?>
                <time datetime="<?= e((string)($item['published_iso'] ?? '')) ?>"><?= e((string)$item['published_label']) ?></time>
                <?php endif; ?>
              </div>
              <h3><a class="card-link" href="<?= e($itemUrl) ?>"><?= e((string)($item['title'] ?? '')) ?></a></h3>
            </header>
            <p><?= e((string)($item['summary'] ?? '')) ?></p>
            <footer>
              <span><?= e((string)($item['location'] ?? 'Purwokerto')) ?></span>
              <span><?= e((string)($item['read_time'] ?? '2 menit baca')) ?></span>
            </footer>
          </article>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="channel-empty">Belum ada artikel di kanal ini.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <span>© 2026 purAIkerto. All rights reserved.</span>
    <a class="footer-top" href="#top">↑ Ke Atas</a>
    <span>LEONIDA EDITION</span>
  </footer>
  <script src="/assets/main.js?v=25"></script>
</body>
</html>
