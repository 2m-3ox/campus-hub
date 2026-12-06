<?php
/**
 * Admin analytics panel: most-booked rooms, busiest hours, booking status, report status.
 * Pure HTML/CSS bars (no external chart library), so it works on any host.
 * Expects $conn (mysqli) from includes/db.php.
 */
$ranges = ['30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All time'];
$range = is_string($_GET['range'] ?? null) ? $_GET['range'] : '90';
if (!isset($ranges[$range])) { $range = '90'; }
$days_back = $range === 'all' ? 36500 : (int) $range;
$since = date('Y-m-d', strtotime("-$days_back day"));

$by_room = db_all($conn,
    "SELECT r.name, COUNT(b.id) AS n
     FROM rooms r
     LEFT JOIN bookings b ON b.room_id = r.id AND b.status IN ('approved','pending') AND b.date >= ?
     GROUP BY r.id, r.name ORDER BY n DESC, r.name LIMIT 9", 's', $since);

$hour_rows = db_all($conn,
    "SELECT HOUR(start_time) AS h, COUNT(*) AS n FROM bookings
     WHERE status IN ('approved','pending') AND date >= ? GROUP BY HOUR(start_time)", 's', $since);
$by_hour = array_fill(8, 12, 0); // 08:00 - 19:00
foreach ($hour_rows as $r) { if (isset($by_hour[(int) $r['h']])) { $by_hour[(int) $r['h']] = (int) $r['n']; } }

$status_rows = db_all($conn, "SELECT status, COUNT(*) AS n FROM bookings WHERE date >= ? GROUP BY status", 's', $since);
$b_status = ['approved' => 0, 'pending' => 0, 'rejected' => 0];
foreach ($status_rows as $r) { $b_status[$r['status']] = (int) $r['n']; }

$rep_rows = db_all($conn, "SELECT status, COUNT(*) AS n FROM reports WHERE created_at >= ? GROUP BY status", 's', $since);
$r_status = ['open' => 0, 'pending' => 0, 'resolved' => 0];
foreach ($rep_rows as $r) { $r_status[$r['status']] = (int) $r['n']; }

$room_max = max(1, ...array_map(fn($r) => (int) $r['n'], $by_room ?: [['n' => 0]]));
$hour_max = max(1, ...array_values($by_hour));
$b_total = array_sum($b_status);
$r_total = array_sum($r_status);
$busiest = array_search(max($by_hour), $by_hour);

if (!function_exists('an_pct')) { function an_pct($n, $total) { return $total > 0 ? round($n * 100 / $total) : 0; } }
?>
<style>
.an-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.an-head h3{font-size:16px;font-weight:700;color:var(--text)}
.an-range{display:flex;gap:4px;background:#eeedfe;padding:4px;border-radius:10px}
.an-range a{padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;color:var(--gray-700);text-decoration:none}
.an-range a.on{background:#fff;color:var(--primary);box-shadow:0 2px 6px rgba(74,63,181,.12)}
.an-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-bottom:24px}
.an-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--card-shadow);padding:20px 22px}
.an-card h4{font-size:14px;font-weight:600;color:var(--text);margin-bottom:2px}
.an-card .an-sub{font-size:12px;color:var(--gray-500);margin-bottom:14px}
.an-hbar{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(0,1.4fr) 24px;align-items:center;gap:10px;font-size:12px;color:var(--gray-700);padding:3px 0;border-radius:6px}
.an-hbar:hover{background:var(--gray-100)}
.an-hbar .lbl{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.an-track{height:12px;background:transparent;border-left:1px solid var(--gray-200)}
.an-fill{height:100%;background:var(--primary);border-radius:0 4px 4px 0;min-width:2px}
.an-hbar .val{text-align:right;font-weight:600;color:var(--text)}
.an-cols{display:flex;align-items:flex-end;gap:4px;height:160px;border-bottom:1px solid var(--gray-200)}
.an-col{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;position:relative;cursor:default}
.an-col .bar{width:100%;max-width:28px;background:var(--primary);border-radius:4px 4px 0 0;min-height:2px}
.an-col.peak .bar{background:var(--primary-dark)}
.an-col .tip{display:block;margin-bottom:3px;font-size:11px;font-weight:600;line-height:1;color:var(--text);opacity:0;transition:opacity .15s;pointer-events:none;white-space:nowrap}
.an-col:hover .tip,.an-col.peak .tip{opacity:1}
.an-col:hover .bar{filter:brightness(1.2)}
.an-xlabels{display:flex;gap:4px;margin-top:6px}
.an-xlabels span{flex:1;text-align:center;font-size:10px;color:var(--gray-500)}
.an-stack{display:flex;height:18px;gap:2px;border-radius:4px;overflow:hidden;margin:6px 0 14px;background:var(--gray-200)}
.an-stack div{height:100%}
.an-legend{display:flex;flex-direction:column;gap:8px}
.an-legend div{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--gray-700)}
.an-legend i{width:12px;height:12px;border-radius:3px;display:inline-block;flex-shrink:0}
.an-legend b{margin-left:auto;color:var(--text)}
.an-legend small{color:var(--gray-500);width:38px;text-align:right}
.s-approved,.s-resolved{background:#1D9E75}.s-pending{background:#E0A526}.s-rejected,.s-open{background:#D9534F}.s-inprog{background:#7F77DD}
.an-empty{font-size:13px;color:var(--gray-500);padding:24px 0;text-align:center}
.an-card details{margin-top:12px;font-size:12px;color:var(--gray-500)}
.an-card details summary{cursor:pointer}
.an-card details table{margin-top:8px;font-size:12px}
.an-card details td,.an-card details th{padding:6px 10px}
@media (max-width:900px){.an-grid{grid-template-columns:1fr}}
body.dark-mode .an-card{background:#252044;box-shadow:0 4px 24px rgba(0,0,0,.3)}
body.dark-mode .an-card h4,body.dark-mode .an-head h3,body.dark-mode .an-hbar .val,body.dark-mode .an-legend b,body.dark-mode .an-col .tip{color:#f1efff}
body.dark-mode .an-hbar,body.dark-mode .an-legend div{color:#c8c4f0}
body.dark-mode .an-fill,body.dark-mode .an-col .bar{background:#9c91ff}
body.dark-mode .an-col.peak .bar{background:#c4beff}
body.dark-mode .an-hbar:hover{background:#2d2460}
body.dark-mode .an-range{background:#2d2460}
body.dark-mode .an-range a{color:#c8c4f0}
body.dark-mode .an-range a.on{background:#3d3580;color:#fff}
body.dark-mode .an-stack{background:#2d2460}
</style>

<div class="an-head">
  <h3>&#128202; Analytics</h3>
  <nav class="an-range" aria-label="Time range">
    <?php foreach ($ranges as $k => $label): ?>
    <a href="?range=<?php echo $k; ?>" class="<?php echo (string) $k === $range ? 'on' : ''; ?>"><?php echo e($label); ?></a>
    <?php endforeach; ?>
  </nav>
</div>

<div class="an-grid">
  <section class="an-card" aria-labelledby="an-rooms">
    <h4 id="an-rooms">Most-booked rooms</h4>
    <div class="an-sub">Approved and pending bookings &middot; <?php echo e($ranges[$range]); ?></div>
    <?php if (array_sum(array_column($by_room, 'n')) === 0): ?>
      <div class="an-empty">No bookings in this period yet.</div>
    <?php else: foreach ($by_room as $r): $n = (int) $r['n']; ?>
      <div class="an-hbar" title="<?php echo e($r['name'] . ': ' . $n . ' booking' . ($n === 1 ? '' : 's')); ?>">
        <span class="lbl"><?php echo e($r['name']); ?></span>
        <span class="an-track"><span class="an-fill" style="display:block;width:<?php echo round($n * 100 / $room_max); ?>%"></span></span>
        <span class="val"><?php echo $n; ?></span>
      </div>
    <?php endforeach; endif; ?>
  </section>

  <section class="an-card" aria-labelledby="an-hours">
    <h4 id="an-hours">Busiest start times</h4>
    <div class="an-sub"><?php echo max($by_hour) > 0 ? 'Peak: ' . sprintf('%02d:00', $busiest) . ' &middot; hover a bar for the count' : 'No bookings in this period yet'; ?></div>
    <div class="an-cols" role="img" aria-label="Bookings by start hour from 08:00 to 19:00">
      <?php foreach ($by_hour as $h => $n): ?>
      <div class="an-col<?php echo ($n > 0 && $h === $busiest) ? ' peak' : ''; ?>" title="<?php echo sprintf('%02d:00', $h) . ': ' . $n; ?>">
        <span class="tip"><?php echo $n; ?></span>
        <span class="bar" style="height:<?php echo round($n * 85 / $hour_max); ?>%"></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="an-xlabels"><?php foreach ($by_hour as $h => $n): ?><span><?php echo $h; ?></span><?php endforeach; ?></div>
    <details><summary>Show as table</summary>
      <table><thead><tr><th>Start hour</th><th>Bookings</th></tr></thead><tbody>
      <?php foreach ($by_hour as $h => $n): ?><tr><td><?php echo sprintf('%02d:00', $h); ?></td><td><?php echo $n; ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </details>
  </section>

  <section class="an-card" aria-labelledby="an-bstatus">
    <h4 id="an-bstatus">Booking decisions</h4>
    <div class="an-sub"><?php echo $b_total; ?> booking<?php echo $b_total === 1 ? '' : 's'; ?> &middot; <?php echo e($ranges[$range]); ?></div>
    <div class="an-stack" role="img" aria-label="Approved <?php echo $b_status['approved']; ?>, pending <?php echo $b_status['pending']; ?>, rejected <?php echo $b_status['rejected']; ?>">
      <?php foreach ($b_status as $k => $n): if ($n > 0): ?><div class="s-<?php echo $k; ?>" style="width:<?php echo an_pct($n, $b_total); ?>%" title="<?php echo ucfirst($k) . ': ' . $n; ?>"></div><?php endif; endforeach; ?>
    </div>
    <div class="an-legend">
      <div><i class="s-approved"></i>&#10003; Approved<b><?php echo $b_status['approved']; ?></b><small><?php echo an_pct($b_status['approved'], $b_total); ?>%</small></div>
      <div><i class="s-pending"></i>&#8987; Waiting for a decision<b><?php echo $b_status['pending']; ?></b><small><?php echo an_pct($b_status['pending'], $b_total); ?>%</small></div>
      <div><i class="s-rejected"></i>&#10007; Rejected<b><?php echo $b_status['rejected']; ?></b><small><?php echo an_pct($b_status['rejected'], $b_total); ?>%</small></div>
    </div>
  </section>

  <section class="an-card" aria-labelledby="an-rstatus">
    <h4 id="an-rstatus">Issue reports</h4>
    <div class="an-sub"><?php echo $r_total; ?> report<?php echo $r_total === 1 ? '' : 's'; ?> &middot; <?php echo e($ranges[$range]); ?></div>
    <div class="an-stack" role="img" aria-label="Open <?php echo $r_status['open']; ?>, in progress <?php echo $r_status['pending']; ?>, resolved <?php echo $r_status['resolved']; ?>">
      <?php foreach (['open' => 'open', 'pending' => 'inprog', 'resolved' => 'resolved'] as $k => $cls): $n = $r_status[$k]; if ($n > 0): ?><div class="s-<?php echo $cls; ?>" style="width:<?php echo an_pct($n, $r_total); ?>%" title="<?php echo ucfirst($k) . ': ' . $n; ?>"></div><?php endif; endforeach; ?>
    </div>
    <div class="an-legend">
      <div><i class="s-open"></i>&#9873; Open<b><?php echo $r_status['open']; ?></b><small><?php echo an_pct($r_status['open'], $r_total); ?>%</small></div>
      <div><i class="s-inprog"></i>&#8635; In progress<b><?php echo $r_status['pending']; ?></b><small><?php echo an_pct($r_status['pending'], $r_total); ?>%</small></div>
      <div><i class="s-resolved"></i>&#10003; Resolved<b><?php echo $r_status['resolved']; ?></b><small><?php echo an_pct($r_status['resolved'], $r_total); ?>%</small></div>
    </div>
  </section>
</div>
