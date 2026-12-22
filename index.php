<?php
require_once __DIR__.'/includes/core.php';

$siteName       = setting('site_name','CineHub');
$pageTitle      = $siteName.' - Anime Hub';
$apiKey         = setting('tmdb_api_key','');
$showHeroSlider = setting('show_hero_slider', '1') !== '0';
$perPage        = max(8, intval(setting('homepage_count','20')));
$page           = max(1, intval($_GET['page'] ?? 1));
$topTab         = $_GET['top'] ?? 'weekly'; // weekly | monthly | all

if (!$apiKey) {
    include __DIR__.'/includes/header.php'; ?>
    <div style="padding-top:var(--header-h);min-height:100vh;display:flex;align-items:center;justify-content:center">
      <div style="text-align:center;padding:40px 20px;max-width:500px">
        <div style="font-size:3rem;margin-bottom:16px">🎌</div>
        <h1 style="font-size:2rem;font-weight:900;color:var(--text);margin-bottom:12px">Welcome to <?php echo e($siteName); ?></h1>
        <p style="color:var(--text3);margin-bottom:28px">Add your TMDB API key to start loading anime content automatically.</p>
        <a href="/admin/api-settings.php" class="btn btn-primary btn-lg">Configure API Key</a>
      </div>
    </div>
    <?php include __DIR__.'/includes/footer.php'; exit;
}

// ── HERO ─────────────────────────────────────────────────────────
$heroData  = tmdbRequest('/discover/tv', [
    'with_keywords'  => '210024',
    'sort_by'        => 'popularity.desc',
    'vote_count.gte' => 100,
    'page'           => 1,
]);
$heroItems = array_slice($heroData['results'] ?? [], 0, 6);

// ── SECTION 1: LATEST NOW (All TV + Movies + Anime grid, vertical scroll) ──
$animeTV = tmdbRequest('/discover/tv', [
    'sort_by'        => 'popularity.desc',
    'vote_count.gte' => 20,
    'page'           => $page,
]);
$animeMovie = tmdbRequest('/discover/movie', [
    'sort_by'        => 'popularity.desc',
    'vote_count.gte' => 20,
    'page'           => $page,
]);
$tvItems    = array_map(function($m){ $m['_type']='tv';    return $m; }, $animeTV['results']    ?? []);
$movieItems = array_map(function($m){ $m['_type']='movie'; return $m; }, $animeMovie['results'] ?? []);
$combined   = [];
$ti=0; $mi=0; $tc=count($tvItems); $mc=count($movieItems);
while ($ti < $tc || $mi < $mc) {
    if ($ti < $tc) $combined[] = $tvItems[$ti++];
    if ($mi < $mc) $combined[] = $movieItems[$mi++];
}
$items      = array_slice($combined, 0, $perPage);
$totalPages = min(max((int)($animeTV['total_pages']??1),(int)($animeMovie['total_pages']??1)), 20);

// ── SECTION 2: COMPLETED FILMS (all types, grid, vertical scroll) ───────────
$completedTV = tmdbRequest('/discover/tv', [
    'sort_by'        => 'vote_average.desc',
    'vote_count.gte' => 200,
    'with_status'    => '3',
    'page'           => 1,
]);
$completedMovie = tmdbRequest('/discover/movie', [
    'sort_by'                 => 'vote_average.desc',
    'vote_count.gte'          => 200,
    'primary_release_date.lte'=> date('Y-m-d', strtotime('-6 months')),
    'page'                    => 1,
]);
$compTVItems  = array_map(function($m){ $m['_type']='tv';    return $m; }, array_slice($completedTV['results']    ?? [], 0, 10));
$compMovItems = array_map(function($m){ $m['_type']='movie'; return $m; }, array_slice($completedMovie['results'] ?? [], 0, 10));
$completedItems = array_slice(array_merge($compTVItems, $compMovItems), 0, 18);

// ── SECTION 3: TOP ANIME LIST (tab: weekly / monthly / all) ──────
$topSortMap = [
    'weekly'  => ['sort_by'=>'popularity.desc',   'vote_count.gte'=>50,  'page'=>1],
    'monthly' => ['sort_by'=>'vote_average.desc',  'vote_count.gte'=>100, 'page'=>1],
    'all'     => ['sort_by'=>'vote_average.desc',  'vote_count.gte'=>500, 'page'=>1],
];
$topParams = array_merge(['with_keywords'=>'210024'], $topSortMap[$topTab] ?? $topSortMap['weekly']);
$topData   = tmdbRequest('/discover/tv', $topParams);
$topItems  = array_slice($topData['results'] ?? [], 0, 10);

// Fetch genre map for Top section
$genreMap = [];
$genreData = tmdbRequest('/genre/tv/list');
foreach ($genreData['genres'] ?? [] as $g) $genreMap[$g['id']] = $g['name'];

// ── Local tags map for Latest section ────────────────────────────
$localTagsMap = [];
try {
    $allIds = array_map(fn($m) => $m['id'], $items);
    if (!empty($allIds)) {
        $ph = implode(',', array_fill(0, count($allIds), '?'));
        $lm = DB::rows("SELECT tmdb_id,tags FROM media WHERE tmdb_id IN ($ph) AND tags IS NOT NULL AND tags!=''", $allIds);
        foreach ($lm as $r) {
            $rt = trim((string)($r['tags']??''));
            $dt = json_decode($rt, true);
            $tg = (json_last_error()===JSON_ERROR_NONE && is_array($dt))
                ? array_values(array_filter(array_map('trim',$dt)))
                : array_values(array_filter(array_map('trim',explode(',',$rt))));
            if (!empty($tg)) $localTagsMap[$r['tmdb_id']] = $tg;
        }
    }
} catch(Exception $e) {}

// ── Episode count fetch for TV in Latest section ──────────────────
$epCountMap = [];
foreach ($items as $itm) {
    if (($itm['_type']??'') === 'tv' && !empty($itm['id'])) {
        $d = tmdbRequest('/tv/'.$itm['id']);
        if (!empty($d['number_of_episodes'])) $epCountMap[$itm['id']] = intval($d['number_of_episodes']);
    }
}

// Helper: tagClass
function localTagClass($tag) {
    $map = ['4k'=>'tag-4k','hdr'=>'tag-hdr','hdr10'=>'tag-hdr','hdr10+'=>'tag-hdr','dv'=>'tag-dv','1080p'=>'tag-fhd','fhd'=>'tag-fhd','720p'=>'tag-hd','hd'=>'tag-hd','web-dl'=>'tag-webl','webl'=>'tag-webl','bluray'=>'tag-bd','blu-ray'=>'tag-bd'];
    return $map[strtolower(trim($tag))] ?? 'tag-default';
}

include __DIR__.'/includes/header.php';
?>

<!-- ── HERO SLIDER ──────────────────────────────────────────────── -->
<?php if ($showHeroSlider): ?>
<div class="hero-slider-wrap" style="padding-top:var(--header-h);position:relative;overflow:hidden;padding-bottom:0">
  <div class="hero-slider" style="position:relative">
    <?php foreach($heroItems as $hi => $item):
      $isTV    = isset($item['name']);
      $title   = $isTV ? ($item['name']??'') : ($item['title']??'');
      $overview= $item['overview']??'';
      $bdUrl   = isset($item['backdrop_path'])&&$item['backdrop_path'] ? tmdbImg($item['backdrop_path'],'w1280') : '';
      $year    = substr($isTV?($item['first_air_date']??''):($item['release_date']??''),0,4);
      $rating  = $item['vote_average']??0;
      $tmdbId  = $item['id']??'';
      $watchUrl= $isTV?'/watch.php?id='.$tmdbId.'&type=tv':'/watch.php?id='.$tmdbId.'&type=movie';
      $detailUrl=$isTV?'/series.php?id='.$tmdbId:'/movie.php?id='.$tmdbId;
      $badge   = $isTV?'ANIME':'ANIME MOVIE';
    ?>
    <div class="hero-slide <?php echo $hi===0?'active':''; ?>"
         style="position:<?php echo $hi===0?'relative':'absolute'; ?>;<?php echo $hi>0?'inset:0;opacity:0;transition:opacity .8s ease;':''; ?>min-height:clamp(340px,60vw,560px)">
      <?php if($bdUrl): ?>
      <div style="position:absolute;inset:0;z-index:0">
        <img src="<?php echo e($bdUrl);?>" alt="" style="width:100%;height:100%;object-fit:cover;object-position:center top;filter:brightness(.65)">
        <div style="position:absolute;inset:0;background:linear-gradient(90deg,rgba(13,13,13,.72) 0%,rgba(13,13,13,.32) 55%,rgba(13,13,13,.04) 100%),linear-gradient(0deg,var(--bg) 0%,transparent 40%)"></div>
      </div>
      <?php else: ?><div style="position:absolute;inset:0;background:var(--bg2)"></div><?php endif; ?>
      <div style="position:relative;z-index:1;max-width:1100px;margin:0 auto;padding:clamp(40px,8vw,90px) 20px clamp(50px,9vw,100px)">
        <div style="max-width:580px">
          <h1 style="font-family:var(--font-display);font-size:clamp(2.2rem,6vw,4.8rem);letter-spacing:1px;color:#fff;line-height:.93;margin-bottom:14px;text-shadow:0 2px 20px rgba(0,0,0,.4)"><?php echo e($title);?></h1>
          <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px;font-size:.875rem;color:rgba(255,255,255,.8)">
            <?php if($year): ?><span><?php echo e($year);?></span><?php endif;?>
            <?php if($rating>0): ?><span style="display:flex;align-items:center;gap:4px;color:#fbbf24"><i class="fas fa-star" style="font-size:.75rem"></i><?php echo number_format(floatval($rating),1);?>/10</span><?php endif;?>
            <span style="background:var(--primary);color:#000;padding:2px 10px;border-radius:4px;font-size:.7rem;font-weight:700"><?php echo $badge;?></span>
          </div>
          <?php if($overview): ?>
          <p style="color:rgba(255,255,255,.7);font-size:.9rem;line-height:1.7;margin-bottom:28px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"><?php echo e($overview);?></p>
          <?php endif;?>
          <div style="display:flex;gap:12px;flex-wrap:wrap">
            <a href="<?php echo $watchUrl;?>" class="btn btn-primary btn-lg"><i class="fas fa-play"></i> Watch Now</a>
            <a href="<?php echo $detailUrl;?>" class="btn btn-lg" style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);color:#fff;backdrop-filter:blur(8px)"><i class="fas fa-info-circle"></i> Details</a>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach;?>
  </div>
  <?php if(count($heroItems)>1): ?>
  <div style="position:absolute;bottom:12px;left:0;right:0;z-index:5;display:flex;justify-content:center;gap:6px;pointer-events:none">
    <?php foreach($heroItems as $hi=>$_): ?>
    <div class="hdot <?php echo $hi===0?'active':'';?>" data-idx="<?php echo $hi;?>"
         style="width:<?php echo $hi===0?'24':'8';?>px;height:8px;border-radius:4px;background:<?php echo $hi===0?'var(--primary)':'rgba(255,255,255,.3)';?>;cursor:pointer;transition:all .3s;pointer-events:all"></div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
<?php endif;?>

<?php $tgLink=setting("social_telegram",""); if($tgLink): ?>
<div style="padding:16px 20px 4px">
  <a href="<?php echo e($tgLink);?>" target="_blank" rel="noopener" class="tg-banner">
    <div class="tg-banner-icon"><i class="fab fa-telegram"></i></div>
    <div class="tg-banner-text"><strong>Join Our Telegram Channel</strong><span>Latest movies &amp; shows, downloads &amp; notifications</span></div>
    <i class="fas fa-chevron-right tg-banner-arrow"></i>
  </a>
</div>
<?php endif;?>

<?php
// ─────────────────────────────────────────────────────────────────
// SHARED CARD RENDERER (inline, with all badges)
// $m          = item array
// $isCompleted = show COMPLETED ribbon
// ─────────────────────────────────────────────────────────────────
function renderAnimeCard($m, $localTagsMap=[], $epCountMap=[], $isCompleted=false) {
    $isTV  = ($m['_type']??($m['type']??'')) === 'tv';
    $t     = $isTV ? ($m['name']??'') : ($m['title']??'');
    $p     = isset($m['poster_path'])&&$m['poster_path'] ? tmdbImg($m['poster_path'],'w342') : '/assets/images/no-poster.jpg';
    $y     = substr($isTV?($m['first_air_date']??''):($m['release_date']??''),0,4);
    $r     = number_format(floatval($m['vote_average']??0),1);
    $u     = $isTV ? '/series.php?id='.$m['id'] : '/movie.php?id='.$m['id'];
    $epCount   = $isTV ? ($epCountMap[$m['id']]??'') : '';
    $localTags = $localTagsMap[$m['id']] ?? [];
    $allTagsL  = array_map('strtolower', $localTags);
    $isDub     = in_array('dub',$allTagsL)||in_array('dubbed',$allTagsL);
    ob_start();
?>
    <div class="card" style="flex:none">
      <div class="card-poster-wrap">
        <a href="<?php echo htmlspecialchars($u,ENT_QUOTES,'UTF-8');?>">
          <img src="<?php echo htmlspecialchars($p,ENT_QUOTES,'UTF-8');?>" class="card-poster" alt="<?php echo htmlspecialchars($t,ENT_QUOTES,'UTF-8');?>" loading="lazy">
        </a>

        <?php /* TOP-LEFT: TV or nothing (Movie badge is top-right) */ ?>
        <?php if($isTV): ?><div class="card-tv-badge">TV</div><?php endif;?>

        <?php /* TOP-RIGHT: Movie badge (purple) for movies */ ?>
        <?php if(!$isTV): ?><div class="card-movie-badge">Movie</div><?php endif;?>

        <?php /* TOP-RIGHT (below movie badge): quality tags */ ?>
        <?php if(!empty($localTags)): ?>
        <div class="card-tags" style="<?php echo !$isTV ? 'top:24px;' : ''; ?>">
          <?php foreach(array_slice($localTags,0,2) as $ltag): ?>
          <span class="tag <?php echo localTagClass($ltag);?>"><?php echo htmlspecialchars(strtoupper($ltag),ENT_QUOTES,'UTF-8');?></span>
          <?php endforeach;?>
        </div>
        <?php endif;?>

        <?php /* BOTTOM-LEFT: episode count for TV */ ?>
        <?php if($epCount): ?>
        <div class="card-ep-badge"><i class="fas fa-play-circle"></i> <?php echo $epCount;?> EP</div>
        <?php endif;?>

        <?php /* BOTTOM-RIGHT: BOTH Sub + Dub badges always */ ?>
        <div class="card-subdub-wrap">
          <div class="card-subdub-badge card-subdub-sub">SUB</div>
          <div class="card-subdub-badge card-subdub-dub">DUB</div>
        </div>

        <?php /* COMPLETED ribbon */ ?>
        <?php if($isCompleted): ?>
        <div class="card-completed-ribbon"><span>COMPLETED</span></div>
        <?php endif;?>

        <div class="card-overlay">
          <a href="<?php echo htmlspecialchars($u,ENT_QUOTES,'UTF-8');?>" class="card-play"><i class="fas fa-play"></i></a>
        </div>
      </div>
      <a href="<?php echo htmlspecialchars($u,ENT_QUOTES,'UTF-8');?>" class="card-info">
        <div class="card-title"><?php echo htmlspecialchars($t,ENT_QUOTES,'UTF-8');?></div>
        <div class="card-meta">
          <span><?php echo htmlspecialchars($y,ENT_QUOTES,'UTF-8');?><?php echo $isTV?' &middot; TV':'';?></span>
          <span class="card-rating"><i class="fas fa-star" style="font-size:.65rem"></i> <?php echo $r;?></span>
        </div>
      </a>
    </div>
<?php return ob_get_clean();
}
?>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- SECTION 1 ▸ LATEST NOW  (vertical grid)                        -->
<!-- ══════════════════════════════════════════════════════════════ -->
<section class="section" style="<?php echo $showHeroSlider?'':'padding-top:calc(var(--header-h) + 20px);';?>">
  <div class="section-head">
    <div class="section-title"><i class="fas fa-fire icon"></i> Latest Now</div>
    <span style="font-size:.8rem;color:var(--text3)">Page <?php echo $page;?> / <?php echo $totalPages;?></span>
  </div>

  <?php if(empty($items)): ?>
  <div class="no-results"><i class="fas fa-film"></i><h3>No content found</h3>
    <p>Check your TMDB API key in <a href="/admin/api-settings.php" style="color:var(--primary)">settings</a>.</p></div>
  <?php else: ?>
  <div class="cards-grid-lg">
    <?php foreach($items as $m) echo renderAnimeCard($m, $localTagsMap, $epCountMap); ?>
  </div>

  <?php if($totalPages>1): ?>
  <div class="pagination">
    <?php if($page>1): ?><a href="/?page=<?php echo $page-1;?>" class="ppage"><i class="fas fa-chevron-left"></i></a><?php endif;?>
    <?php for($pg=max(1,$page-2);$pg<=min($totalPages,$page+2);$pg++): ?>
    <a href="/?page=<?php echo $pg;?>" class="ppage <?php echo $pg===$page?'active':'';?>"><?php echo $pg;?></a>
    <?php endfor;?>
    <?php if($page<$totalPages): ?><a href="/?page=<?php echo $page+1;?>" class="ppage"><i class="fas fa-chevron-right"></i></a><?php endif;?>
  </div>
  <?php endif;?>
  <?php endif;?>
</section>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- SECTION 2 ▸ COMPLETED FILMS  (vertical grid)                   -->
<!-- ══════════════════════════════════════════════════════════════ -->
<?php if(!empty($completedItems)): ?>
<section class="section">
  <div class="section-head">
    <div class="section-title"><i class="fas fa-check-circle icon"></i> Completed Films</div>
    <a href="/anime.php" class="section-link">See All &rarr;</a>
  </div>
  <div class="cards-grid-lg">
    <?php foreach($completedItems as $m) echo renderAnimeCard($m, [], [], true); ?>
  </div>
</section>
<?php endif;?>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- SECTION 3 ▸ TOP ANIME  (numbered list like 9anime)             -->
<!-- ══════════════════════════════════════════════════════════════ -->
<?php if(!empty($topItems)): ?>
<section class="section">
  <div class="section-head">
    <div class="section-title"><i class="fas fa-trophy icon"></i> Top Anime</div>
  </div>

  <!-- Weekly / Monthly / All tabs -->
  <div class="top-anime-tabs">
    <button class="top-anime-tab <?php echo $topTab==='weekly'?'active':'';?>"
            onclick="window.location='/?top=weekly<?php echo $page>1?'&page='.$page:'';?>'">Weekly</button>
    <button class="top-anime-tab <?php echo $topTab==='monthly'?'active':'';?>"
            onclick="window.location='/?top=monthly<?php echo $page>1?'&page='.$page:'';?>'">Monthly</button>
    <button class="top-anime-tab <?php echo $topTab==='all'?'active':'';?>"
            onclick="window.location='/?top=all<?php echo $page>1?'&page='.$page:'';?>'">All</button>
  </div>

  <div class="top-anime-list">
    <?php foreach($topItems as $rank => $item):
      $title   = $item['name'] ?? '';
      $poster  = isset($item['poster_path'])&&$item['poster_path'] ? tmdbImg($item['poster_path'],'w92') : '/assets/images/no-poster.jpg';
      $rating  = number_format(floatval($item['vote_average']??0),2);
      $tmdbId  = $item['id']??'';
      $url     = '/series.php?id='.$tmdbId;
      $gids    = $item['genre_ids'] ?? [];
      $genres  = implode(', ', array_filter(array_map(fn($gid)=>$genreMap[$gid]??'', array_slice($gids,0,4))));
      $rankNum = $rank + 1;
    ?>
    <a href="<?php echo htmlspecialchars($url,ENT_QUOTES,'UTF-8');?>" class="top-anime-item">
      <div class="top-anime-rank <?php echo $rankNum>3?'rank-muted':'';?>"><?php echo $rankNum;?></div>
      <img src="<?php echo htmlspecialchars($poster,ENT_QUOTES,'UTF-8');?>" class="top-anime-thumb" alt="<?php echo htmlspecialchars($title,ENT_QUOTES,'UTF-8');?>" loading="lazy">
      <div class="top-anime-info">
        <div class="top-anime-title"><?php echo htmlspecialchars($title,ENT_QUOTES,'UTF-8');?></div>
        <?php if($genres): ?><div class="top-anime-genres">Genres: <?php echo htmlspecialchars($genres,ENT_QUOTES,'UTF-8');?></div><?php endif;?>
        <div class="top-anime-meta">
          <span class="top-anime-rating">
            <?php
              $stars = round(floatval($item['vote_average']??0)/2);
              for($s=1;$s<=5;$s++) echo '<i class="fas fa-star" style="font-size:.72rem;color:'.($s<=$stars?'#fbbf24':'rgba(255,255,255,.2)').'"></i>';
            ?>
            &nbsp;<?php echo $rating;?>
          </span>
        </div>
      </div>
    </a>
    <?php endforeach;?>
  </div>
</section>
<?php endif;?>

<script>
(function(){
  var slides=document.querySelectorAll('.hero-slide'),dots=document.querySelectorAll('.hdot'),cur=0,total=slides.length;
  if(total<=1) return;
  function show(n){
    slides[cur].style.opacity='0';slides[cur].style.position='absolute';slides[cur].classList.remove('active');
    dots[cur].style.width='8px';dots[cur].style.background='rgba(255,255,255,.25)';
    cur=(n+total)%total;
    slides[cur].style.opacity='1';slides[cur].style.position='relative';slides[cur].classList.add('active');
    dots[cur].style.width='24px';dots[cur].style.background='var(--primary)';
  }
  dots.forEach(function(d,i){d.addEventListener('click',function(){show(i);clearInterval(t);t=setInterval(function(){show(cur+1);},6000);});});
  var t=setInterval(function(){show(cur+1);},6000);
})();
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
