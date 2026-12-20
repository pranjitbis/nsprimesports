<?php
/**
 * NS Prime Sports - Fast Cached Multi-Language Translation Endpoint
 * Supports: Hindi (hi), Marathi (mr), Tamil (ta), Telugu (te), Punjabi (pa)
 */
header('Content-Type: application/json; charset=utf-8');

$allowedLangs = ['en', 'hi', 'mr', 'ta', 'te', 'pa'];
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$target = strtolower(trim($payload['target'] ?? 'en'));
$texts = $payload['texts'] ?? [];

if (!in_array($target, $allowedLangs, true)) {
    echo json_encode(['success' => false, 'error' => 'Unsupported target language']);
    exit;
}

if (!is_array($texts) || empty($texts) || $target === 'en') {
    $identity = [];
    foreach ((array)$texts as $t) {
        if (is_string($t)) $identity[$t] = $t;
    }
    echo json_encode(['success' => true, 'translations' => $identity]);
    exit;
}

// Deduplicate & cap batch
$uniqueTexts = [];
foreach ($texts as $t) {
    if (!is_string($t)) continue;
    $trimmed = trim($t);
    if ($trimmed === '' || mb_strlen($trimmed) > 800) continue;
    $uniqueTexts[$trimmed] = true;
}
$uniqueList = array_keys($uniqueTexts);

// Load persistent file cache for this language
$cacheDir = getenv('VERCEL')
    ? (rtrim(sys_get_temp_dir(), '/\\') . '/ns_cache')
    : (__DIR__ . '/../cache');
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . '/translations_' . $target . '.json';
$cache = [];
if (file_exists($cacheFile)) {
    $decoded = @json_decode(@file_get_contents($cacheFile), true);
    if (is_array($decoded)) {
        $cache = $decoded;
    }
}

$missing = [];
foreach ($uniqueList as $src) {
    if (!isset($cache[$src])) {
        $missing[] = $src;
    }
}

/**
 * Call Google Translate single endpoint for one string or newline-joined batch
 */
function fetchTranslateStrings(array $items, string $target): array {
    if (empty($items)) return [];

    // Helper for cURL request
    $doCall = function (string $query) use ($target): ?string {
        $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=' . urlencode($target) . '&dt=t&q=' . urlencode($query);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($res)) {
                return $res;
            }
        } else {
            $res = @file_get_contents($url);
            if (is_string($res)) return $res;
        }
        return null;
    };

    $extractText = function (?string $json): ?string {
        if (!$json) return null;
        $data = json_decode($json, true);
        if (!is_array($data) || empty($data[0]) || !is_array($data[0])) return null;
        $out = '';
        foreach ($data[0] as $seg) {
            if (isset($seg[0]) && is_string($seg[0])) {
                $out .= $seg[0];
            }
        }
        return $out !== '' ? $out : null;
    };

    $results = [];

    // Group into batches <= 1200 chars separated by "\n" (normalize internal newlines)
    $batches = [];
    $curBatch = [];
    $curLen = 0;
    foreach ($items as $it) {
        $clean = str_replace(["\r\n", "\r", "\n"], ' ', $it);
        $len = strlen(urlencode($clean));
        if (!empty($curBatch) && ($curLen + $len > 1200 || count($curBatch) >= 20)) {
            $batches[] = $curBatch;
            $curBatch = [];
            $curLen = 0;
        }
        $curBatch[] = ['orig' => $it, 'clean' => $clean];
        $curLen += $len + 3;
    }
    if (!empty($curBatch)) {
        $batches[] = $curBatch;
    }

    // Parallelize batch HTTP calls with curl_multi_exec for sub-second response
    $batchResponses = [];
    if (function_exists('curl_multi_init') && count($batches) > 1) {
        $mh = curl_multi_init();
        $batchHandles = [];
        foreach ($batches as $bIdx => $batch) {
            $joined = implode("\n", array_column($batch, 'clean'));
            $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=' . urlencode($target) . '&dt=t&q=' . urlencode($joined);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]);
            curl_multi_add_handle($mh, $ch);
            $batchHandles[$bIdx] = $ch;
        }
        $running = null;
        do {
            curl_multi_exec($mh, $running);
            curl_multi_select($mh, 0.2);
        } while ($running > 0);
        foreach ($batchHandles as $bIdx => $ch) {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            $batchResponses[$bIdx] = ($code === 200 && is_string($body)) ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    } else {
        foreach ($batches as $bIdx => $batch) {
            $joined = implode("\n", array_column($batch, 'clean'));
            $batchResponses[$bIdx] = $doCall($joined);
        }
    }

    foreach ($batches as $bIdx => $batch) {
        $translatedJoined = $extractText($batchResponses[$bIdx] ?? null);
        if ($translatedJoined !== null) {
            $lines = explode("\n", $translatedJoined);
            if (count($lines) === count($batch)) {
                foreach ($batch as $idx => $entry) {
                    $results[$entry['orig']] = trim($lines[$idx]);
                }
                continue;
            }
        }

        // Fallback: individual calls via curl_multi if line counts differed
        if (function_exists('curl_multi_init')) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($batch as $idx => $entry) {
                $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=' . urlencode($target) . '&dt=t&q=' . urlencode($entry['clean']);
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 5,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_USERAGENT => 'Mozilla/5.0'
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$idx] = ['ch' => $ch, 'orig' => $entry['orig']];
            }
            $running = null;
            do {
                curl_multi_exec($mh, $running);
                curl_multi_select($mh, 0.2);
            } while ($running > 0);
            foreach ($handles as $h) {
                $body = curl_multi_getcontent($h['ch']);
                $tr = $extractText($body);
                if ($tr !== null) {
                    $results[$h['orig']] = trim($tr);
                }
                curl_multi_remove_handle($mh, $h['ch']);
                curl_close($h['ch']);
            }
            curl_multi_close($mh);
        }
    }

    return $results;
}

if (!empty($missing)) {
    $fetched = fetchTranslateStrings($missing, $target);
    if (!empty($fetched)) {
        foreach ($fetched as $k => $v) {
            $cache[$k] = $v;
        }
        @file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }
}

$responseMap = [];
foreach ($uniqueList as $src) {
    $responseMap[$src] = $cache[$src] ?? $src;
}

echo json_encode([
    'success' => true,
    'target' => $target,
    'translations' => $responseMap
], JSON_UNESCAPED_UNICODE);
