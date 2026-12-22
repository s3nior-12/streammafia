<?php
function renderCard($m, $rank=0, $showCompleted=false) {
    $type   = $m['type'] ?? 'movie';
    $slug   = $m['slug'] ?? '';
    $title  = $m['title'] ?? '';
    $year   = $m['year'] ?? '';
    $rating = isset($m['vote_average']) ? number_format(floatval($m['vote_average']),1) : '';
    $poster = isset($m['poster_path']) && $m['poster_path'] ? tmdbImg($m['poster_path'],'w342') : '/assets/images/no-poster.jpg';
    $tags   = jd($m['tags'] ?? '[]');

    // Sub/Dub detection from tags or explicit field
    $subDub = '';
    if (!empty($m['audio_type'])) {
        $subDub = strtoupper($m['audio_type']);
    } else {
        $allTags = array_map('strtolower', $tags);
        if (in_array('dub', $allTags) || in_array('dubbed', $allTags)) {
            $subDub = 'DUB';
        } elseif ($type === 'tv') {
            $subDub = 'SUB';
        }
    }

    // Episode count from TMDB or local DB field
    $epCount = '';
    if (!empty($m['number_of_episodes'])) {
        $epCount = intval($m['number_of_episodes']);
    } elseif (!empty($m['episodes_count'])) {
        $epCount = intval($m['episodes_count']);
    } elseif (!empty($m['episode_count'])) {
        $epCount = intval($m['episode_count']);
    }

    if ($slug) $url = ($type==='tv') ? '/series/'.$slug : '/movie/'.$slug;
    elseif (isset($m['tmdb_id'])) $url = ($type==='tv') ? '/series.php?id='.$m['tmdb_id'] : '/movie.php?id='.$m['tmdb_id'];
    else $url = '#';
    ob_start(); ?>
    <div class="card">
      <?php if($rank > 0): ?><div class="rank-num"><?php echo $rank; ?></div><?php endif; ?>
      <div class="card-poster-wrap">
        <a href="<?php echo e($url); ?>"><img src="<?php echo e($poster); ?>" class="card-poster" alt="<?php echo e($title); ?>" loading="lazy"></a>

        <?php /* TOP-LEFT: TV badge */ ?>
        <?php if($type === 'tv'): ?><div class="card-tv-badge">TV</div><?php endif; ?>

        <?php /* TOP-RIGHT: quality tags */ ?>
        <?php if(!empty($tags)): ?>
        <div class="card-tags"><?php foreach(array_slice($tags,0,3) as $tag): ?><span class="tag <?php echo tagClass($tag); ?>"><?php echo e(strtoupper($tag)); ?></span><?php endforeach; ?></div>
        <?php endif; ?>

        <?php /* BOTTOM-LEFT: episode count */ ?>
        <?php if($epCount): ?>
        <div class="card-ep-badge"><i class="fas fa-play-circle"></i> <?php echo $epCount; ?> EP</div>
        <?php endif; ?>

        <?php /* BOTTOM-RIGHT: Sub / Dub */ ?>
        <?php if($subDub): ?>
        <div class="card-subdub-badge card-subdub-<?php echo strtolower($subDub); ?>"><?php echo $subDub; ?></div>
        <?php endif; ?>

        <?php /* COMPLETED diagonal ribbon */ ?>
        <?php if($showCompleted): ?>
        <div class="card-completed-ribbon"><span>COMPLETED</span></div>
        <?php endif; ?>

        <div class="card-overlay"><a href="<?php echo e($url); ?>" class="card-play"><i class="fas fa-play"></i></a></div>
      </div>
      <a href="<?php echo e($url); ?>" class="card-info">
        <div class="card-title"><?php echo e($title); ?></div>
        <div class="card-meta">
          <span><?php echo e($year); ?><?php echo ($type==='tv')?' &middot; TV':''; ?></span>
          <?php if($rating): ?><span class="card-rating"><i class="fas fa-star" style="font-size:.65rem"></i> <?php echo e($rating); ?></span><?php endif; ?>
        </div>
      </a>
    </div>
    <?php return ob_get_clean();
}

function tagClass($tag) {
    $map = ['4k'=>'tag-4k','hdr'=>'tag-hdr','hdr10'=>'tag-hdr','dv'=>'tag-dv','dolby vision'=>'tag-dv','1080p'=>'tag-fhd','fhd'=>'tag-fhd','720p'=>'tag-hd','hd'=>'tag-hd','bluray'=>'tag-bd','blu-ray'=>'tag-bd','web-dl'=>'tag-webl','webl'=>'tag-webl','cam'=>'tag-cam'];
    return $map[strtolower(trim($tag))] ?? 'tag-default';
}

function renderSection($title, $icon, $items, $seeAllUrl='', $ranked=false, $completed=false) {
    if(empty($items)) return;
    echo '<section class="section"><div class="section-head"><div class="section-title"><i class="'.$icon.' icon"></i> '.e($title).'</div>';
    if($seeAllUrl) echo '<a href="'.e($seeAllUrl).'" class="section-link">See All &rarr;</a>';
    echo '</div><div class="cards-row">';
    $i=1; foreach($items as $m) echo renderCard($m, $ranked ? $i++ : 0, $completed);
    echo '</div></section>';
}
