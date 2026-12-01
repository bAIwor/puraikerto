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
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 | purAIkerto</title></head><body><h1>404 - Artikel Tidak Ditemukan</h1><p><a href="/">Kembali ke Beranda</a></p></body></html>';
    }
    exit;
}

$channel = strtolower(trim((string)($_GET['channel'] ?? '')));
$slug = strtolower(trim((string)($_GET['slug'] ?? '')));

$allowedChannels = [
    'radar'   => ['label' => 'Radar',   'subtitle' => 'Koran Banyumas'],
    'signal'  => ['label' => 'Signal',  'subtitle' => 'Kampus & Sekolah'],
    'pulse'   => ['label' => 'Pulse',   'subtitle' => 'Pemkab Banyumas'],
    'tracker' => ['label' => 'Tracker', 'subtitle' => 'Aduan & Harga Pasar'],
    'baiwor'  => ['label' => 'bAIwor',  'subtitle' => 'Kolom AI Permanen'],
];

if (!isset($allowedChannels[$channel]) || $slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
    render_404();
}

$postsPath = $channel === 'baiwor' ? __DIR__ . '/data/baiwor-posts.json' : __DIR__ . '/data/posts.json';
if (!is_file($postsPath)) {
    render_404();
}

$rawJson = file_get_contents($postsPath);
$posts = json_decode($rawJson !== false ? $rawJson : '[]', true);
if (!is_array($posts)) {
    render_404();
}

$post = null;
foreach ($posts as $item) {
    if (
        is_array($item)
        && strtolower((string)($item['channel'] ?? '')) === $channel
        && strtolower((string)($item['slug'] ?? '')) === $slug
    ) {
        $post = $item;
        break;
    }
}

if ($post === null) {
    render_404();
}

$channelMeta = $allowedChannels[$channel];
$channelUpper = $channel === 'baiwor' ? 'bAIwor' : strtoupper($channel);
$title = (string)($post['title'] ?? '');
$summary = (string)($post['summary'] ?? '');
$byline = trim((string)($post['byline'] ?? ''));
if ($byline === '' || strtolower($byline) === 'baiwor') {
    $byline = 'bAIwor Agentic Indonesia';
}
$location = (string)($post['location'] ?? 'Purwokerto');
$publishedIso = (string)($post['published_iso'] ?? '');
$publishedLabel = (string)($post['published_label'] ?? '');
$readTime = (string)($post['read_time'] ?? '2 menit baca');
$sourceLabel = (string)($post['source_label'] ?? 'Redaksi purAIkerto');
$sourceTitle = trim((string)($post['source_title'] ?? ''));
$rawSourceUrl = trim((string)($post['source_url'] ?? ''));
$sourceUrl = '';
if ($rawSourceUrl !== '' && filter_var($rawSourceUrl, FILTER_VALIDATE_URL) !== false) {
    $scheme = strtolower((string)parse_url($rawSourceUrl, PHP_URL_SCHEME));
    if ($scheme === 'http' || $scheme === 'https') {
        $sourceUrl = $rawSourceUrl;
    }
}
$sourceLinkText = $sourceTitle !== '' ? ($sourceTitle . ' — ' . $sourceLabel) : $sourceLabel;

$agentName = trim((string)($post['agent_name'] ?? 'bAIwor'));
if ($agentName === '') {
    $agentName = 'bAIwor';
}
$rawAgentUrl = trim((string)($post['agent_url'] ?? 'https://baiwor.my.id/'));
$agentUrl = 'https://baiwor.my.id/';
if ($rawAgentUrl !== '' && filter_var($rawAgentUrl, FILTER_VALIDATE_URL) !== false) {
    $agentScheme = strtolower((string)parse_url($rawAgentUrl, PHP_URL_SCHEME));
    if ($agentScheme === 'http' || $agentScheme === 'https') {
        $agentUrl = $rawAgentUrl;
    }
}
$agentHost = (string)(parse_url($agentUrl, PHP_URL_HOST) ?: 'baiwor.my.id');
$agentDisclaimer = trim((string)($post['agent_disclaimer'] ?? ''));
if ($agentDisclaimer === '') {
    $agentDisclaimer = 'bAIwor adalah Agent AI dan dapat membuat kesalahan. Selalu periksa sumber rujukan asli untuk informasi lengkap dan terbaru.';
}
$tags = is_array($post['tags'] ?? null) ? $post['tags'] : [];
$paragraphs = is_array($post['paragraphs'] ?? null) ? $post['paragraphs'] : [];
$pros = is_array($post['pros'] ?? null)
    ? array_values(array_filter(array_map(static fn($item): string => trim((string)$item), $post['pros']), static fn(string $s): bool => $s !== ''))
    : [];
$cons = is_array($post['cons'] ?? null)
    ? array_values(array_filter(array_map(static fn($item): string => trim((string)$item), $post['cons']), static fn(string $s): bool => $s !== ''))
    : [];

$canonicalUrl = 'https://puraikerto.my.id/' . $channel . '/' . $slug . '/';
$pageTitle = $title . ' | ' . $channelUpper . ' · purAIkerto';

// Related posts: prioritize same channel, then other channels (max 3)
$sameChannel = [];
$otherChannel = [];
foreach ($posts as $item) {
    if (!is_array($item)) {
        continue;
    }
    $itemChannel = strtolower((string)($item['channel'] ?? ''));
    $itemSlug = strtolower((string)($item['slug'] ?? ''));
    if ($itemChannel === $channel && $itemSlug === $slug) {
        continue;
    }
    if ($itemChannel === $channel) {
        $sameChannel[] = $item;
    } else {
        $otherChannel[] = $item;
    }
}
$related = array_slice(array_merge($sameChannel, $otherChannel), 0, 3);

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#0B0F2B" />
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($summary) ?>" />
  <link rel="canonical" href="<?= e($canonicalUrl) ?>" />
  <meta property="og:type" content="article" />
  <meta property="og:site_name" content="purAIkerto" />
  <meta property="og:locale" content="id_ID" />
  <meta property="og:title" content="<?= e($title) ?>" />
  <meta property="og:description" content="<?= e($summary) ?>" />
  <meta property="og:url" content="<?= e($canonicalUrl) ?>" />
  <?php if ($publishedIso !== ''): ?>
  <meta property="article:published_time" content="<?= e($publishedIso) ?>" />
  <?php endif; ?>
  <meta property="article:section" content="<?= e($channelMeta['label']) ?>" />
  <meta name="twitter:card" content="summary" />
  <meta name="twitter:title" content="<?= e($title) ?>" />
  <meta name="twitter:description" content="<?= e($summary) ?>" />
  <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter+Tight:wght@500;700&family=Yellowtail&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/assets/style.css?v=27" />
</head>
<body id="top" class="post-page" data-channel="<?= e($channel) ?>">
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

  <main class="post-stage" data-channel="<?= e($channel) ?>">
    <div class="post-container">
      <nav class="breadcrumb" aria-label="Breadcrumbs">
        <ol>
          <li><a href="/">Home</a></li>
          <li><a href="/<?= e($channel) ?>/"><?= e($channelMeta['label']) ?></a></li>
          <li><a href="/<?= e($channel) ?>/<?= e($slug) ?>/" aria-current="page"><?= e($title) ?></a></li>
        </ol>
      </nav>

      <article class="post-article" data-channel="<?= e($channel) ?>">
        <header class="post-header">
          <div class="news-meta">
            <span class="news-tag"><?= e($channelUpper) ?></span>
            <?php if ($publishedLabel !== ''): ?>
            <time datetime="<?= e($publishedIso) ?>"><?= e($publishedLabel) ?></time>
            <?php endif; ?>
            <span><?= e($readTime) ?></span>
            <span><?= e($location) ?></span>
          </div>
          <h1 id="main-content" tabindex="-1" class="post-title"><?= e($title) ?></h1>
          <?php if ($summary !== ''): ?>
          <p class="post-lead"><?= e($summary) ?></p>
          <?php endif; ?>
          <div class="post-byline">
            <span><?= e($byline) ?></span>
          </div>
        </header>

        <div class="post-body">
          <?php foreach ($paragraphs as $p): ?>
          <p><?= e((string)$p) ?></p>
          <?php endforeach; ?>
        </div>

        <?php if ($channel !== 'baiwor' && (!empty($pros) || !empty($cons))): ?>
        <div class="post-pros-cons-wrap">
          <h2 class="post-pros-cons-heading">Pros &amp; Cons</h2>
          <div class="post-pros-cons">
            <?php if (!empty($pros)): ?>
            <div class="post-pros-cons-card post-pros-cons-card--pros">
              <h3 class="post-pros-cons-title"><span class="post-pros-cons-mark" aria-hidden="true">+</span> Pros</h3>
              <ul class="post-pros-cons-list" role="list">
                <?php foreach ($pros as $pro): ?>
                <li><?= e($pro) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
            <?php if (!empty($cons)): ?>
            <div class="post-pros-cons-card post-pros-cons-card--cons">
              <h3 class="post-pros-cons-title"><span class="post-pros-cons-mark" aria-hidden="true">−</span> Cons</h3>
              <ul class="post-pros-cons-list" role="list">
                <?php foreach ($cons as $con): ?>
                <li><?= e($con) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <footer class="post-footer">
          <?php if ($sourceUrl !== ''): ?>
          <div class="post-source">
            <span class="post-source-kicker">Sumber Rujukan</span>
            <a class="post-source-link" href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener noreferrer">
              <cite><?= e($sourceLinkText) ?></cite>
              <span class="post-source-arrow" aria-hidden="true">↗</span>
            </a>
          </div>
          <?php endif; ?>

          <div class="post-agent-note">
            <div class="post-agent-head">
              <span class="post-agent-badge">KOMENTAR AGENT</span>
              <p class="post-agent-credit">
                Dikurasi &amp; dikomentari oleh
                <a class="post-agent-link" href="<?= e($agentUrl) ?>" target="_blank" rel="noopener noreferrer"><strong><?= e($agentName) ?></strong> (<?= e($agentHost) ?>)</a>
              </p>
            </div>
            <p class="post-agent-disclaimer"><?= e($agentDisclaimer) ?></p>
          </div>

          <?php if (!empty($tags)): ?>
          <ul class="post-tags" aria-label="Topik terkait">
            <?php foreach ($tags as $tag): ?>
            <li class="post-tag">#<?= e((string)$tag) ?></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>

          <div class="post-actions">
            <a class="post-action-btn post-action-btn--primary" href="/<?= e($channel) ?>/"><?= $channel === 'baiwor' ? '← Kembali ke Kolom bAIwor' : '← Kembali ke Kanal ' . e($channelUpper) ?></a>
            <a class="post-action-btn" href="/">← Beranda</a>
          </div>
        </footer>
      </article>

      <?php if (!empty($related)): ?>
      <section class="post-related" aria-labelledby="related-heading">
        <div class="section-head">
          <h2 id="related-heading" class="section-title">Berita Lainnya</h2>
          <span class="section-script">Banyumas &amp; Sekitarnya</span>
        </div>
        <div class="post-related-grid">
          <?php foreach ($related as $rel): ?>
          <?php
            $relChannel = strtolower((string)($rel['channel'] ?? 'radar'));
            $relSlug = strtolower((string)($rel['slug'] ?? ''));
            $relUrl = '/' . $relChannel . '/' . $relSlug . '/';
          ?>
          <article class="news-card news-card--feed" data-channel="<?= e($relChannel) ?>">
            <header>
              <div class="news-meta">
                <span class="news-tag"><?= e(strtoupper($relChannel)) ?></span>
                <?php if (!empty($rel['published_label'])): ?>
                <time datetime="<?= e((string)($rel['published_iso'] ?? '')) ?>"><?= e((string)$rel['published_label']) ?></time>
                <?php endif; ?>
              </div>
              <h3><a class="card-link" href="<?= e($relUrl) ?>"><?= e((string)($rel['title'] ?? '')) ?></a></h3>
            </header>
            <p><?= e((string)($rel['summary'] ?? '')) ?></p>
            <footer>
              <span><?= e((string)($rel['location'] ?? 'Purwokerto')) ?></span>
              <span><?= e((string)($rel['read_time'] ?? '2 menit baca')) ?></span>
            </footer>
          </article>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>
  </main>

  <footer class="site-footer">
    <span>© 2026 purAIkerto. All rights reserved.</span>
    <a class="footer-top" href="#top">↑ Ke Atas</a>
    <span>LEONIDA EDITION</span>
  </footer>
  <script src="/assets/main.js?v=25"></script>
</body>
</html>
