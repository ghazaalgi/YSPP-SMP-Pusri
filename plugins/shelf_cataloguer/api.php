<?php 
declare(strict_types=1);

defined('SC_ROUTED') || die('Access via plugin_container.php');
global $dbs;

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['uid'])) {
    jsonResponse(['error' => 'Session expired. Please log in again.'], 401);
}

if (!utility::havePrivilege('bibliography', 'r')) {
    jsonResponse(['error' => 'Forbidden: Bibliography permission required.'], 403);
}

$action = $_GET['action'] ?? '';
$itemPrefix = 'SMP';

# ISBN HELPERS
function cleanIsbn(string $raw): string {
    return strtoupper(preg_replace('/[^0-9Xx]/', '', $raw) ?? '');
}

function isValidIsbn10(string $s) : bool {
    if (!preg_match('/^\d{9}[\dX]$/', $s)) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 10; $i++) {
        $val = ($s[$i] === 'X') ? 10 : (int)$s[$i];
        $sum += $val * (10 - $i);
    }
    return ($sum % 11) === 0;
}

function isValidIsbn13(string $s): bool
{
    if (!preg_match('/^\d{13}$/', $s)) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 13; $i++) {
        $sum += (int)$s[$i] * (($i % 2 === 0) ? 1 : 3);
    }
    return ($sum % 10) === 0;
}

function isbn10To13(string $s10): string
{
    $core = '978' . substr($s10, 0, 9);
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $sum += (int)$core[$i] * (($i % 2 === 0) ? 1 : 3);
    }
    $check = (10 - ($sum % 10)) % 10;
    return $core . $check;
}

function isbn13To10(string $s13): ?string
{
    if (!str_starts_with($s13, '978')) {
        return null;
    }
    $core = substr($s13, 3, 9);
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (int)$core[$i] * (10 - $i);
    }
    $rem = (11 - ($sum % 11)) % 11;
    $check = ($rem === 10) ? 'X' : (string)$rem;
    return $core . $check;
}

function isbnVariants(string $raw): array
{
    $c = cleanIsbn($raw);
    if (strlen($c) === 10 && isValidIsbn10($c)) {
        return [
            'isbn10' => $c,
            'isbn13' => isbn10To13($c),
        ];
    }
    if (strlen($c) === 13 && isValidIsbn13($c)) {
        return [
            'isbn10' => isbn13To10($c),
            'isbn13' => $c,
        ];
    }
    return [];
}

# HTTP HELPERS
function httpGet(string $url, int $timeout = 4): ?string
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_USERAGENT      => 'SLiMS-ShelfCataloguer/0.1',
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    return ($body !== false && $code >= 200 && $code < 300) ? (string)$body : null;
}

function normalizeCoverUrl(?string $url): ?string
{
    if (!$url) {
        return null;
    }
    $url = trim($url);
    if (str_starts_with($url, 'http://')) {
        $url = 'https://' . substr($url, 7);
    }
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https') {
        return null;
    }
    $host = strtolower($parts['host'] ?? '');
    $allowed = ['covers.openlibrary.org', 'books.google.com', 'books.googleusercontent.com'];
    if (!in_array($host, $allowed, true)) {
        return null;
    }
    return str_replace('&edge=curl', '', $url);
}

# Default action
if ($action === 'defaults') {
    $fetchAll = static function (mysqli $db, string $sql): array {
        $res = $db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    };

    $recent = $fetchAll($dbs, "
        SELECT b.biblio_id, b.title, b.isbn_issn, b.image, b.last_update,
               COUNT(i.item_id) AS copy_count
        FROM biblio b
        LEFT JOIN item i ON i.biblio_id = b.biblio_id
        GROUP BY b.biblio_id, b.title, b.isbn_issn, b.image, b.last_update
        ORDER BY b.last_update DESC, b.biblio_id DESC
        LIMIT 10
    ");

    foreach ($recent as &$row) {
        $row['cover_preview'] = !empty($row['image'])
            ? SWB . 'images/docs/' . rawurlencode((string)$row['image'])
            : null;
    }
    unset($row);

    jsonResponse([
        'locations'     => $fetchAll($dbs, 'SELECT location_id AS id, location_name AS name FROM mst_location ORDER BY location_name'),
        'coll_types'    => $fetchAll($dbs, 'SELECT coll_type_id AS id, coll_type_name AS name FROM mst_coll_type ORDER BY coll_type_name'),
        'gmds'          => $fetchAll($dbs, 'SELECT gmd_id AS id, gmd_name AS name FROM mst_gmd ORDER BY gmd_name'),
        'item_statuses' => $fetchAll($dbs, 'SELECT item_status_id AS id, item_status_name AS name FROM mst_item_status ORDER BY item_status_name'),
        'recent'        => $recent,
        'can_write'     => utility::havePrivilege('bibliography', 'w'),
    ]);
}

# Lookup action
if ($action === 'lookup') {
    $variants = isbnVariants((string)($_GET['isbn'] ?? ''));
    if (empty($variants)) {
        jsonResponse(['error' => 'Invalid ISBN-10 or ISBN-13 check digit.'], 400);
    }

    $isbn13 = $variants['isbn13'];
    $isbn10 = $variants['isbn10'] ?? $isbn13;

    // 1. Check SLiMS DB first
    $stmt = $dbs->prepare("
        SELECT b.biblio_id, b.title, b.isbn_issn, b.publish_year, b.image, b.classification,
               p.publisher_name,
               (SELECT COUNT(*) FROM item i WHERE i.biblio_id = b.biblio_id) AS existing_copies
        FROM biblio b
        LEFT JOIN mst_publisher p ON p.publisher_id = b.publisher_id
        WHERE REPLACE(REPLACE(COALESCE(b.isbn_issn, ''), '-', ''), ' ', '') IN (?, ?)
        LIMIT 1
    ");
    $stmt->bind_param('ss', $isbn13, $isbn10);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $existing['existing_copies'] = (int)$existing['existing_copies'];
        $existing['cover_preview'] = !empty($existing['image'])
            ? SWB . 'images/docs/' . rawurlencode((string)$existing['image'])
            : null;
        jsonResponse([
            'match'  => 'existing',
            'source' => 'local',
            'biblio' => $existing,
        ]);
    }

    // 2. Waterfall external APIs (OpenLibrary -> Google Books)
    $book = [
        'isbn'           => $isbn13,
        'title'          => '',
        'authors'        => '',
        'publisher'      => '',
        'publish_year'   => '',
        'edition'        => '',
        'classification' => '',
        'notes'          => '',
        'cover_url'      => null,
    ];
    $sources = [];

    $olRaw = httpGet("https://openlibrary.org/api/books?bibkeys=ISBN:{$isbn13}&format=json&jscmd=data");
    if ($olRaw !== null) {
        $olData = json_decode($olRaw, true);
        $entry = $olData["ISBN:{$isbn13}"] ?? null;
        if (is_array($entry)) {
            $sources[] = 'openlibrary';
            $book['title'] = trim((string)($entry['title'] ?? ''));
            if (!empty($entry['subtitle'])) {
                $book['title'] .= ': ' . trim((string)$entry['subtitle']);
            }
            if (!empty($entry['authors']) && is_array($entry['authors'])) {
                $names = array_filter(array_map(static fn($a) => trim((string)($a['name'] ?? '')), $entry['authors']));
                $book['authors'] = implode(', ', $names);
            }
            if (!empty($entry['publishers'][0]['name'])) {
                $book['publisher'] = trim((string)$entry['publishers'][0]['name']);
            }
            if (!empty($entry['publish_date']) && preg_match('/\b(19|20)\d{2}\b/', (string)$entry['publish_date'], $m)) {
                $book['publish_year'] = $m[0];
            }
            $book['cover_url'] = normalizeCoverUrl($entry['cover']['large'] ?? $entry['cover']['medium'] ?? null);
        }
    }

    // Fallback to Google Books when OL misses or omits key fields
    if ($book['title'] === '' || $book['cover_url'] === null || $book['publisher'] === '') {
        $gbRaw = httpGet("https://www.googleapis.com/books/v1/volumes?q=isbn:{$isbn13}");
        if ($gbRaw !== null) {
            $gbData = json_decode($gbRaw, true);
            $info = $gbData['items'][0]['volumeInfo'] ?? null;
            if (is_array($info)) {
                $sources[] = 'googlebooks';
                if ($book['title'] === '' && !empty($info['title'])) {
                    $book['title'] = trim((string)$info['title']);
                    if (!empty($info['subtitle'])) {
                        $book['title'] .= ': ' . trim((string)$info['subtitle']);
                    }
                }
                if ($book['authors'] === '' && !empty($info['authors']) && is_array($info['authors'])) {
                    $book['authors'] = implode(', ', array_map('trim', $info['authors']));
                }
                if ($book['publisher'] === '' && !empty($info['publisher'])) {
                    $book['publisher'] = trim((string)$info['publisher']);
                }
                if ($book['publish_year'] === '' && !empty($info['publishedDate']) && preg_match('/\b(19|20)\d{2}\b/', (string)$info['publishedDate'], $m)) {
                    $book['publish_year'] = $m[0];
                }
                if ($book['cover_url'] === null) {
                    $book['cover_url'] = normalizeCoverUrl($info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? null);
                }
            }
        }
    }

    jsonResponse([
        'match'  => empty($sources) ? 'miss' : 'external',
        'source' => empty($sources) ? null : implode('+', $sources),
        'book'   => $book,
    ]);
}

# Save action
if ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    if (!utility::havePrivilege('bibliography', 'w')) {
        jsonResponse(['error' => 'Forbidden: Bibliography write permission required.'], 403);
    }

    $uid = (int)$_SESSION['uid'];
    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');

    $existingBiblioId = (int)($_POST['existing_biblio_id'] ?? 0);
    $copies = max(1, min(50, (int)($_POST['copies'] ?? 1)));

    $locationId   = trim((string)($_POST['location_id'] ?? '')) ?: null;
    $collTypeId   = ((int)($_POST['coll_type_id'] ?? 0)) ?: null;
    $gmdId        = ((int)($_POST['gmd_id'] ?? 0)) ?: null;
    $itemStatusId = trim((string)($_POST['item_status_id'] ?? '')) ?: null;
    $invRaw       = trim((string)($_POST['inventory_code'] ?? ''));

    // Prepare cover image (only needed for new titles)
    $coverFilename = null;
    $savedCoverPath = null;
    $coverError = null;
    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $docsDir = SB . 'images/docs/';

    if ($existingBiblioId <= 0) {
        if (!empty($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['cover']['size'] > 3 * 1024 * 1024) {
                jsonResponse(['error' => 'Cover image exceeds 3 MB limit.'], 400);
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($_FILES['cover']['tmp_name']);
            if (!isset($allowedMime[$mime])) {
                jsonResponse(['error' => 'Cover must be JPEG, PNG, or WebP.'], 400);
            }
            $coverFilename = 'sc_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
            $savedCoverPath = $docsDir . $coverFilename;
            if (!move_uploaded_file($_FILES['cover']['tmp_name'], $savedCoverPath)) {
                jsonResponse(['error' => 'Failed to save cover image to images/docs/. Check folder permissions.'], 500);
            }
        } elseif (!empty($_POST['cover_url'])) {
            $rawUrl  = (string)$_POST['cover_url'];
            $safeUrl = normalizeCoverUrl($rawUrl);
            if ($safeUrl === null) {
                $coverError = 'Blocked cover host: ' . $rawUrl;
            } elseif (!is_dir($docsDir) || !is_writable($docsDir)) {
                $coverError = 'images/docs/ is not writable by PHP.';
            } else {
                $ch = curl_init($safeUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 5,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT        => 10,
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 SLiMS-ShelfCataloger/0.1',
                ]);
                $imgBytes = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr  = curl_error($ch);
                unset($ch);

                if ($imgBytes === false || $httpCode < 200 || $httpCode >= 300) {
                    $coverError = "Cover download failed (HTTP {$httpCode}): {$curlErr}";
                } elseif (strlen($imgBytes) === 0 || strlen($imgBytes) > 3 * 1024 * 1024) {
                    $coverError = 'Cover image is empty or exceeds 3 MB limit.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime  = (string)$finfo->buffer($imgBytes);
                    if (!isset($allowedMime[$mime])) {
                        $coverError = "Unsupported cover MIME: {$mime}";
                    } else {
                        $coverFilename  = 'sc_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
                        $savedCoverPath = $docsDir . $coverFilename;
                        if (file_put_contents($savedCoverPath, $imgBytes) === false) {
                            $coverError     = 'file_put_contents failed on images/docs/';
                            $coverFilename  = null;
                            $savedCoverPath = null;
                        }
                    }
                }
            }
        }
    }

    if ($coverError !== null) {
        error_log('[shelf_cataloguer] ' . $coverError);
        jsonResponse([
            'error' => 'Cover download failed: ' . $coverError . ' Please retry or upload a cover image manually.',
        ], 502);
    }

    $lockAcquired = false;
    $biblioId = $existingBiblioId;
    $titleForResp = '';
    $createdCodes = [];

    try {
        // Advisory lock guards item_code numbering across concurrent phones/PCs
        $lockRes = $dbs->query("SELECT GET_LOCK('shelf_cataloger_item_code', 5) AS got_lock");
        $lockRow = $lockRes ? $lockRes->fetch_assoc() : null;
        if ((int)($lockRow['got_lock'] ?? 0) !== 1) {
            throw new RuntimeException('Another save is in progress. Please tap Save again.');
        }
        $lockAcquired = true;

        $dbs->begin_transaction();

        if ($existingBiblioId > 0) {
            $stmt = $dbs->prepare('SELECT biblio_id, title, call_number FROM biblio WHERE biblio_id = ? LIMIT 1');
            $stmt->bind_param('i', $existingBiblioId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) {
                throw new RuntimeException('Existing bibliography record not found.');
            }
            $titleForResp = (string)$row['title'];
            $callNumber = (string)($row['call_number'] ?? '');
        } else {
            $title          = trim((string)($_POST['title'] ?? ''));
            $authorsRaw     = trim((string)($_POST['authors'] ?? ''));
            $publisherName  = trim((string)($_POST['publisher'] ?? ''));
            $publishYear    = trim((string)($_POST['publish_year'] ?? ''));
            $edition        = trim((string)($_POST['edition'] ?? ''));
            $isbnInput      = cleanIsbn((string)($_POST['isbn'] ?? ''));
            $classification = trim((string)($_POST['classification'] ?? ''));
            $notes          = trim((string)($_POST['notes'] ?? ''));

            if ($title === '') {
                throw new InvalidArgumentException('Title is required.');
            }

            // Lookup-or-insert publisher
            $publisherId = null;
            if ($publisherName !== '') {
                $stmt = $dbs->prepare('SELECT publisher_id FROM mst_publisher WHERE LOWER(publisher_name) = LOWER(?) LIMIT 1');
                $stmt->bind_param('s', $publisherName);
                $stmt->execute();
                $pRow = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($pRow) {
                    $publisherId = (int)$pRow['publisher_id'];
                } else {
                    $stmt = $dbs->prepare('INSERT INTO mst_publisher (publisher_name, input_date, last_update) VALUES (?, ?, ?)');
                    $stmt->bind_param('sss', $publisherName, $today, $today);
                    $stmt->execute();
                    $publisherId = (int)$dbs->insert_id;
                    $stmt->close();
                }
            }

            $callNumber = $classification;
            $languageId = 'id';
            $sor = $authorsRaw;
            $imgVal = $coverFilename;

            $stmt = $dbs->prepare("
                INSERT INTO biblio (
                    gmd_id, title, sor, edition, isbn_issn, publisher_id, publish_year,
                    classification, call_number, language_id, notes, image,
                    input_date, last_update, uid
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                'issssissssssssi',
                $gmdId, $title, $sor, $edition, $isbnInput, $publisherId, $publishYear,
                $classification, $callNumber, $languageId, $notes, $imgVal,
                $now, $now, $uid
            );
            $stmt->execute();
            $biblioId = (int)$dbs->insert_id;
            $stmt->close();
            $titleForResp = $title;

            // Lookup-or-insert authors
            if ($authorsRaw !== '') {
                $authorList = preg_split('/[,;]+/', $authorsRaw) ?: [];
                $seen = [];
                $level = 1;
                foreach ($authorList as $aName) {
                    $aName = trim($aName);
                    $key = strtolower($aName);
                    if ($aName === '' || isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    $stmt = $dbs->prepare('SELECT author_id FROM mst_author WHERE LOWER(author_name) = LOWER(?) LIMIT 1');
                    $stmt->bind_param('s', $aName);
                    $stmt->execute();
                    $aRow = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($aRow) {
                        $authorId = (int)$aRow['author_id'];
                    } else {
                        $stmt = $dbs->prepare("INSERT INTO mst_author (author_name, authority_type, input_date, last_update) VALUES (?, 'p', ?, ?)");
                        $stmt->bind_param('sss', $aName, $today, $today);
                        $stmt->execute();
                        $authorId = (int)$dbs->insert_id;
                        $stmt->close();
                    }

                    $stmt = $dbs->prepare('INSERT INTO biblio_author (biblio_id, author_id, level) VALUES (?, ?, ?)');
                    $stmt->bind_param('iii', $biblioId, $authorId, $level);
                    $stmt->execute();
                    $stmt->close();
                    $level = 2;
                }
            }
        }

        // Next unique sequential item_code under advisory lock
        $prefixLen = strlen($itemPrefix) + 1; // SQL SUBSTRING is 1-indexed
        $regex = '^' . preg_quote($itemPrefix, '/') . '[0-9]+$';
        $maxStmt = $dbs->prepare('SELECT MAX(CAST(SUBSTRING(item_code, ?) AS UNSIGNED)) AS max_num FROM item WHERE item_code REGEXP ?');
        $maxStmt->bind_param('is', $prefixLen, $regex);
        $maxStmt->execute();
        $maxRow = $maxStmt->get_result()->fetch_assoc();
        $maxStmt->close();
        $nextNum = (int)($maxRow['max_num'] ?? 0);

        $itemStmt = $dbs->prepare("
            INSERT INTO item (
                biblio_id, call_number, coll_type_id, item_code, inventory_code,
                received_date, location_id, item_status_id, input_date, last_update, uid
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        for ($i = 1; $i <= $copies; $i++) {
            $nextNum++;
            $code = $itemPrefix . str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);
            $invCode = ($invRaw === '') ? '' : ($copies === 1 ? $invRaw : "{$invRaw}-{$i}");

            $itemStmt->bind_param(
                'isisssssssi',
                $biblioId, $callNumber, $collTypeId, $code, $invCode,
                $today, $locationId, $itemStatusId, $now, $now, $uid
            );
            $itemStmt->execute();
            $createdCodes[] = $code;
        }
        $itemStmt->close();

        $dbs->commit();
    } catch (Throwable $e) {
        $dbs->rollback();
        if ($savedCoverPath !== null && is_file($savedCoverPath)) {
            @unlink($savedCoverPath);
        }
        $status = ($e instanceof InvalidArgumentException) ? 400 : 500;
        jsonResponse(['error' => $e->getMessage()], $status);
    } finally {
        if ($lockAcquired) {
            $dbs->query("SELECT RELEASE_LOCK('shelf_cataloger_item_code')");
        }
    }

    // Update SLiMS search_biblio index so new books appear immediately in OPAC
    $indexed = false;
    $indexerFile = SB . 'admin/modules/system/biblio_indexer.inc.php';
    if (is_file($indexerFile)) {
        try {
            require_once $indexerFile;
            if (class_exists('biblio_indexer')) {
                $indexer = new biblio_indexer($dbs);
                if (method_exists($indexer, 'makeIndex')) {
                    $indexer->makeIndex($biblioId);
                    $indexed = true;
                }
            }
        } catch (Throwable) {
            $indexed = false;
        }
    }

    jsonResponse([
        'status'        => 'ok',
        'biblio_id'     => $biblioId,
        'title'         => $titleForResp,
        'item_codes'    => $createdCodes,
        'indexed'       => $indexed,
        'cover_saved'   => $coverFilename !== null,
    ]);
}

jsonResponse(['error' => 'Unknown action.'], 404);
?>