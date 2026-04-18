<?php

header('Content-Type: application/json; charset=utf-8');

$url = "https://www.prothomalo.com";


$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
    CURLOPT_HTTPHEADER     => [
        'Accept-Language: en-US,en;q=0.9,bn;q=0.8',
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8'
    ]
]);

$html = curl_exec($ch);

if (curl_errno($ch)) {
    echo json_encode([
        'status'  => false,
        'message' => 'cURL Error: ' . curl_error($ch)
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || empty($html)) {
    echo json_encode([
        'status'  => false,
        'message' => 'Failed to fetch page',
        'code'    => $httpCode
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}


libxml_use_internal_errors(true);

$dom = new DOMDocument();
$dom->loadHTML($html);

$xpath = new DOMXPath($dom);
$nodes = $xpath->query("//a");

$news = [];
$seen = [];

foreach ($nodes as $node) {
    $title = trim(preg_replace('/\s+/u', ' ', $node->textContent));
    $link  = trim($node->getAttribute('href'));

    if ($title === '' || $link === '') {
        continue;
    }

    if (mb_strlen($title) < 15) {
        continue;
    }

    if (
        strpos($link, 'javascript:') === 0 ||
        strpos($link, 'mailto:') === 0 ||
        strpos($link, '#') === 0
    ) {
        continue;
    }

    if (strpos($link, '//') === 0) {
        $link = 'https:' . $link;
    } elseif (strpos($link, '/') === 0) {
        $link = 'https://www.prothomalo.com' . $link;
    } elseif (!preg_match('/^https?:\/\//i', $link)) {
        $link = 'https://www.prothomalo.com/' . ltrim($link, '/');
    }

    if (strpos($link, 'prothomalo.com') === false) {
        continue;
    }

    // duplicate remove
    $uniqueKey = md5($title . '|' . $link);
    if (isset($seen[$uniqueKey])) {
        continue;
    }
    $seen[$uniqueKey] = true;

    $news[] = [
        'title' => $title,
        'link'  => $link
    ];
}


echo json_encode([
    'status' => true,
    'total'  => count($news),
    'data'   => array_values($news)
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>