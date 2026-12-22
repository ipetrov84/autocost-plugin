<?php
// AutoCost Plugin 1.0.1 – this folder is not a page of its own: the calculator appears only inside your pages
// (see readme.txt). A preview for testing can be switched on with AUTOCOST_PREVIEW in config.php.
require_once __DIR__ . '/config.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
if (!defined('AUTOCOST_PREVIEW') || AUTOCOST_PREVIEW !== true) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>AutoCost Plugin – preview</title></head>
<body style="margin:0;font:16px system-ui,sans-serif;background:#10151e;color:#edf3fa">
<p style="max-width:900px;margin:16px auto;padding:0 16px;color:#aab8ca">AutoCost Plugin 1.0.1 – preview (switch it off in config.php: AUTOCOST_PREVIEW = false). Embed it in your own pages with:
<code style="display:block;margin-top:8px;color:#edf3fa">&lt;div id="autocost"&gt;&lt;/div&gt; &lt;script src="/autocost/widget.js" defer&gt;&lt;/script&gt;</code></p>
<div id="autocost"></div><script src="widget.js" defer></script></body></html>
