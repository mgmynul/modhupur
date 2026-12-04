<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_pdo();
$summary = $pdo->query("
    SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN status = 'জমা' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN status = 'বকেয়া' THEN 1 ELSE 0 END) AS due_count,
        COALESCE(SUM(amount), 0) AS total_pledged,
        COALESCE(SUM(CASE WHEN status = 'জমা' THEN amount ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN status = 'বকেয়া' THEN amount ELSE 0 END), 0) AS total_due
    FROM contributions
    WHERE approval_status = 'অনুমোদিত'
")->fetch() ?: [];

$totalCount = (int)($summary['total_count'] ?? 0);
$paidCount = (int)($summary['paid_count'] ?? 0);
$dueCount = (int)($summary['due_count'] ?? 0);
$totalPledged = (float)($summary['total_pledged'] ?? 0);
$totalPaid = (float)($summary['total_paid'] ?? 0);
$totalDue = (float)($summary['total_due'] ?? 0);
$todayBn = format_bn_date(date('Y-m-d'));

$projRow = $pdo->query("SELECT title, target_amount FROM projects ORDER BY id ASC LIMIT 1")->fetch() ?: [];
$projectTitle = (string)($projRow['title'] ?? 'এলাকার সার্বিক উন্নয়ন কর্মকাণ্ড');
$targetAmount = (float)($projRow['target_amount'] ?? 0);
$pct = $targetAmount > 0 ? min(100, ($totalPaid / $targetAmount) * 100) : 0;
$pctLabel = ($pct > 0 && $pct < 1) ? number_format($pct, 1) : (string)round($pct);

$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0775, true);
}

$hash = md5($totalCount . '|' . $totalPledged . '|' . $totalPaid . '|' . $totalDue . '|' . $projectTitle . '|' . $targetAmount . '|' . date('Y-m-d'));
$cachedPng = $cacheDir . '/og-' . $hash . '.png';

if (is_file($cachedPng) && filesize($cachedPng) > 1000) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=300');
    readfile($cachedPng);
    exit;
}

// Clean older cached OG images
foreach (glob($cacheDir . '/og-*.png') ?: [] as $old) {
    @unlink($old);
}

$edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
$fontRegular = str_replace('\\', '/', __DIR__ . '/assets/fonts/solaimanlipi-normal-v1.0.woff2');
$fontBold = str_replace('\\', '/', __DIR__ . '/assets/fonts/solaimanlipi-bold-v1.0.woff2');
$logoPng = str_replace('\\', '/', __DIR__ . '/assets/img/logo.png');

if (PHP_OS_FAMILY === 'Windows' && is_file($edgePath)) {
    $htmlFile = $cacheDir . '/og-' . $hash . '.html';
    $html = '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><style>
    @font-face{font-family:"SolaimanLipi";src:url("file:///' . $fontRegular . '") format("woff2");font-weight:400;}
    @font-face{font-family:"SolaimanLipi";src:url("file:///' . $fontBold . '") format("woff2");font-weight:700;}
    *{box-sizing:border-box;margin:0;padding:0;}
    body{width:1200px;height:630px;overflow:hidden;font-family:"SolaimanLipi",sans-serif;
      background:linear-gradient(125deg,#064e3b 0%,#0f766e 40%,#0369a1 76%,#4338ca 100%);
      color:#fff;display:flex;flex-direction:column;justify-content:space-between;padding:42px 52px;position:relative;}
    .ribbon{position:absolute;top:0;left:0;right:0;height:8px;background:linear-gradient(90deg,#10b981,#0ea5e9,#6366f1,#e11d48,#f59e0b);}
    .pattern{position:absolute;inset:0;opacity:.11;background-image:radial-gradient(circle at 85% 20%,#fff 2px,transparent 2px);background-size:36px 36px;}
    .top{position:relative;z-index:2;display:flex;justify-content:space-between;align-items:center;}
    .brand-row{display:flex;align-items:center;gap:16px;}
    .brand-row img{width:64px;height:64px;border-radius:50%;box-shadow:0 6px 18px rgba(0,0,0,.28);}
    .pill{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.32);padding:8px 20px;border-radius:999px;font-size:22px;font-weight:700;color:#fef3c7;}
    .date{font-size:22px;color:rgba(255,255,255,.9);}
    .grid{position:relative;z-index:2;display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin:20px 0;}
    .box{background:rgba(255,255,255,.97);color:#0f172a;border-radius:22px;padding:26px 28px;box-shadow:0 20px 45px rgba(0,0,0,.22);border-top:7px solid #10b981;}
    .box.total{border-top-color:#4f46e5;}
    .box.due{border-top-color:#e11d48;}
    .lbl{font-size:25px;font-weight:700;color:#475569;margin-bottom:10px;}
    .val{font-size:50px;font-weight:700;line-height:1.15;}
    .box.paid .val{color:#047857;}
    .box.total .val{color:#3730a3;}
    .box.due .val{color:#be123c;}
    .sub{font-size:21px;color:#64748b;margin-top:8px;}
    .bottom{position:relative;z-index:2;display:flex;justify-content:space-between;align-items:flex-end;border-top:1px solid rgba(255,255,255,.25);padding-top:20px;}
    .title{font-size:38px;font-weight:700;text-shadow:0 2px 10px rgba(0,0,0,.22);}
    .domain{font-size:23px;color:#fde68a;font-weight:700;}
    </style></head><body>
    <div class="ribbon"></div><div class="pattern"></div>
    <div class="top" style="flex-direction:column;align-items:center;text-align:center;gap:10px;">
      <div class="brand-row" style="justify-content:center;">
        <img src="file:///' . $logoPng . '" style="width:58px;height:58px;">
        <div style="font-size:44px;font-weight:700;text-shadow:0 2px 12px rgba(0,0,0,.3);">মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল</div>
      </div>
      <div class="pill" style="font-size:21px;padding:6px 24px;">চলমান প্রজেক্ট: ' . htmlspecialchars($projectTitle, ENT_QUOTES, 'UTF-8') . '</div>
    </div>
    <div class="grid">
      <div class="box" style="border-top-color:#0ea5e9;text-align:center;">
        <div class="lbl">সর্বমোট অংশগ্রহণকারী</div>
        <div class="val" style="color:#0369a1;">' . htmlspecialchars(bn_digits($totalCount), ENT_QUOTES, 'UTF-8') . ' জন</div>
        <div class="sub">জমা: ' . htmlspecialchars(bn_digits($paidCount), ENT_QUOTES, 'UTF-8') . ' জন • বকেয়া: ' . htmlspecialchars(bn_digits($dueCount), ENT_QUOTES, 'UTF-8') . ' জন</div>
      </div>
      <div class="box paid" style="text-align:center;">
        <div class="lbl">সর্বমোট তালিকাভুক্ত তহবিল</div>
        <div class="val">' . htmlspecialchars(format_taka($totalPledged), ENT_QUOTES, 'UTF-8') . '</div>
        <div class="sub">মোট জমা হয়েছে: ' . htmlspecialchars(format_taka($totalPaid), ENT_QUOTES, 'UTF-8') . '</div>
      </div>
      <div class="box total" style="text-align:center;">
        <div class="lbl">আমাদের লক্ষ্যমাত্রা</div>
        <div class="val">' . htmlspecialchars(format_taka($targetAmount), ENT_QUOTES, 'UTF-8') . '</div>
        <div class="sub">' . htmlspecialchars(bn_digits($pctLabel), ENT_QUOTES, 'UTF-8') . '% অর্জিত • বকেয়া: ' . htmlspecialchars(format_taka($totalDue), ENT_QUOTES, 'UTF-8') . '</div>
      </div>
    </div>
    <div class="bottom">
      <div>
        <div class="title" style="font-size:28px;">আপনার সামান্য অংশগ্রহণও এলাকাকে আরও নিরাপদ ও সুন্দর করে তুলবে!</div>
        <div style="font-size:20px;color:#a7f3d0;margin-top:4px;">আজই যুক্ত হোন — স্বচ্ছ হিসাব দেখুন ও অন্যদেরও অনুপ্রাণিত করুন</div>
      </div>
      <div class="domain">modhupur.mgmynul.com</div>
    </div>
    </body></html>';

    file_put_contents($htmlFile, $html);
    $htmlUri = 'file:///' . str_replace('\\', '/', $htmlFile);
    $cmd = sprintf(
        '"%s" --headless --disable-gpu --no-sandbox --window-size=1200,630 --screenshot="%s" "%s"',
        $edgePath,
        $cachedPng,
        $htmlUri
    );
    @exec($cmd);
    @unlink($htmlFile);

    if (is_file($cachedPng) && filesize($cachedPng) > 1000) {
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=300');
        readfile($cachedPng);
        exit;
    }
}

// Pure-PHP GD Fallback (for remote Linux hosts without Edge)
$img = imagecreatetruecolor(1200, 630);
$bg1 = imagecolorallocate($img, 15, 118, 110);
$white = imagecolorallocate($img, 255, 255, 255);
$cardBg = imagecolorallocate($img, 248, 250, 252);
$dark = imagecolorallocate($img, 15, 23, 42);
$green = imagecolorallocate($img, 4, 120, 87);
$indigo = imagecolorallocate($img, 55, 48, 163);
$red = imagecolorallocate($img, 190, 18, 60);

imagefilledrectangle($img, 0, 0, 1200, 630, $bg1);
imagefilledrectangle($img, 50, 130, 390, 440, $cardBg);
imagefilledrectangle($img, 430, 130, 770, 440, $cardBg);
imagefilledrectangle($img, 810, 130, 1150, 440, $cardBg);

$ttf = __DIR__ . '/assets/fonts/solaimanlipi-bold-v1.0.ttf';
if (is_file($ttf)) {
    @imagefttext($img, 28, 0, 52, 540, $white, $ttf, 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল: সর্বশেষ অবস্থা');
    @imagefttext($img, 22, 0, 80, 210, $dark, $ttf, 'তালিকাভুক্ত মোট');
    @imagefttext($img, 36, 0, 80, 300, $indigo, $ttf, format_taka($totalPledged));
    @imagefttext($img, 22, 0, 460, 210, $dark, $ttf, 'মোট জমা');
    @imagefttext($img, 36, 0, 460, 300, $green, $ttf, format_taka($totalPaid));
    @imagefttext($img, 22, 0, 840, 210, $dark, $ttf, 'মোট বকেয়া');
    @imagefttext($img, 36, 0, 840, 300, $red, $ttf, format_taka($totalDue));
}

$saved = is_dir($cacheDir) && is_writable($cacheDir) && @imagepng($img, $cachedPng);
header('Content-Type: image/png');
header('Cache-Control: public, max-age=300');
if ($saved && is_file($cachedPng) && filesize($cachedPng) > 100) {
    readfile($cachedPng);
} else {
    imagepng($img);
}
imagedestroy($img);
