<?php
require __DIR__ . '/common.php';
header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
try { $rows = db()->query('SELECT source_code, source_name, license, license_url, attribution_text, official_url FROM sources ORDER BY source_id')->fetchAll(); }
catch (Throwable $e) { error_log($e->getMessage()); $rows = []; }
?><!doctype html><html lang="bg"><head><meta name="theme-color" content="#10151e"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>AutoCost – Източници и лицензи / Sources &amp; licences</title>
<style>body{font:16px system-ui,sans-serif;max-width:900px;margin:auto;padding:24px;line-height:1.5;color:#182333}h1{font-size:28px}li{margin:0 0 18px}small{color:#536477}</style></head>
<body><p style="display:flex;align-items:center;gap:16px"><a href="https://ipetrov.eu/" target="_blank" rel="noopener"><img src="autocost-logo-light.svg" alt="AutoCost – powered by ipetrov.eu" width="190" height="60" style="display:block"></a></p><h1>Източници и лицензи / Sources &amp; licences</h1>
<p>Данните за автомобилите идват от официални и отворени бази. Стойностите за разход са официални типово-одобрени или етикетни стойности (WLTP, NEDC, EPA, NRCan), освен когато изрично са отбелязани като оценка. / Vehicle data come from official and open databases; consumption values are official type-approval or label values unless marked as an estimate.</p>
<ul><?php foreach ($rows as $r): ?>
<li><strong><?= h($r['source_name']) ?></strong><br><?= h($r['attribution_text']) ?><br>
<?php $lu = ac_safe_url($r['license_url']); $ou = ac_safe_url($r['official_url']);   /* only plain https:// links become clickable */ ?>
<small>Лиценз / Licence: <?php if ($lu): ?><a href="<?= h($lu) ?>" rel="noopener noreferrer"><?= h($r['license']) ?></a><?php else: ?><?= h($r['license']) ?><?php endif; ?>
<?php if ($ou): ?> · <a href="<?= h($ou) ?>" rel="noopener noreferrer">source</a><?php elseif ($r['official_url']): ?> · <?= h($r['official_url']) ?><?php endif; ?></small></li>
<?php endforeach; ?></ul>
<p><small>Contains public sector information licensed under the Open Government Licence v3.0 (UK) and the Open Government Licence – Canada. EEA data © European Union, CC BY 4.0. RDW Open Data CC0. U.S. EPA data is a U.S. Government work.</small></p>
</body></html>
