<?php

function getBioDbUrl(): string
{
    foreach (['DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_URL_NON_POOLING'] as $key) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if (is_string($val) && $val !== '') {
            return $val;
        }
    }
    return '';
}

function neonHttpQuery(string $dbUrl, string $query, array $params = []): ?array
{
    $parts = parse_url($dbUrl);
    if (!$parts || empty($parts['host'])) {
        return null;
    }

    $endpoint = 'https://' . $parts['host'] . '/sql';
    $payload = json_encode(['query' => $query, 'params' => $params], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Neon-Connection-String: ' . $dbUrl,
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $httpCode >= 400) {
        throw new RuntimeException('Neon HTTP SQL error (' . $httpCode . '): ' . ($err ?: $resp));
    }

    $decoded = json_decode($resp, true);
    return is_array($decoded) ? $decoded : null;
}

function getBioPdo(): ?PDO
{
    if (!extension_loaded('pdo_pgsql')) {
        return null;
    }

    $dbUrl = getBioDbUrl();
    if ($dbUrl === '') {
        return null;
    }

    $parts = parse_url($dbUrl);
    if (!$parts || empty($parts['host'])) {
        return null;
    }

    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $dbname = ltrim($parts['path'] ?? '', '/');
    $user = $parts['user'] ?? '';
    $pass = $parts['pass'] ?? '';

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS bio_settings (
            id INT PRIMARY KEY,
            data JSONB NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )'
    );

    return $pdo;
}

function loadBioData(): array
{
    $localFile = __DIR__ . '/data.json';
    $tmpFile = '/tmp/data.json';
    $defaultData = file_exists($localFile) ? (json_decode(file_get_contents($localFile), true) ?: []) : [];
    $dbUrl = getBioDbUrl();

    if ($dbUrl !== '') {
        try {
            $pdo = getBioPdo();
            if ($pdo) {
                $stmt = $pdo->query('SELECT data FROM bio_settings WHERE id = 1 LIMIT 1');
                $row = $stmt->fetch();
                if ($row && !empty($row['data'])) {
                    $decoded = json_decode($row['data'], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                $seedJson = json_encode($defaultData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $ins = $pdo->prepare('INSERT INTO bio_settings (id, data) VALUES (1, :data) ON CONFLICT (id) DO NOTHING');
                $ins->execute([':data' => $seedJson]);
                return $defaultData;
            }

            // Fallback to Neon HTTP SQL API if pdo_pgsql is not installed
            neonHttpQuery(
                $dbUrl,
                'CREATE TABLE IF NOT EXISTS bio_settings (id INT PRIMARY KEY, data JSONB NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)'
            );
            $res = neonHttpQuery($dbUrl, 'SELECT data FROM bio_settings WHERE id = 1 LIMIT 1');
            $rows = $res['rows'] ?? [];
            if (!empty($rows[0]['data'])) {
                $raw = $rows[0]['data'];
                $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
            $seedJson = json_encode($defaultData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            neonHttpQuery(
                $dbUrl,
                'INSERT INTO bio_settings (id, data) VALUES (1, $1::jsonb) ON CONFLICT (id) DO NOTHING',
                [$seedJson]
            );
            return $defaultData;
        } catch (Throwable $e) {
            // Fall through to file-based storage
        }
    }

    $readFile = file_exists($tmpFile) ? $tmpFile : $localFile;
    $raw = file_exists($readFile) ? file_get_contents($readFile) : '{}';
    return json_decode($raw, true) ?: $defaultData;
}

function saveBioData(array $data): array
{
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $dbUrl = getBioDbUrl();

    if ($dbUrl !== '') {
        try {
            $pdo = getBioPdo();
            if ($pdo) {
                $stmt = $pdo->prepare(
                    'INSERT INTO bio_settings (id, data, updated_at)
                     VALUES (1, :data, CURRENT_TIMESTAMP)
                     ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, updated_at = CURRENT_TIMESTAMP'
                );
                $stmt->execute([':data' => $encoded]);
                return ['ok' => true, 'message' => 'Đã lưu vĩnh viễn vào Database (PostgreSQL)!'];
            }

            neonHttpQuery(
                $dbUrl,
                'CREATE TABLE IF NOT EXISTS bio_settings (id INT PRIMARY KEY, data JSONB NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)'
            );
            neonHttpQuery(
                $dbUrl,
                'INSERT INTO bio_settings (id, data, updated_at) VALUES (1, $1::jsonb, CURRENT_TIMESTAMP) ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, updated_at = CURRENT_TIMESTAMP',
                [$encoded]
            );
            return ['ok' => true, 'message' => 'Đã lưu vĩnh viễn vào Database (Neon PostgreSQL)!'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Lỗi Database: ' . $e->getMessage()];
        }
    }

    $localFile = __DIR__ . '/data.json';
    $tmpFile = '/tmp/data.json';

    if (@file_put_contents($localFile, $encoded) !== false) {
        if (file_exists($tmpFile)) {
            @file_put_contents($tmpFile, $encoded);
        }
        return ['ok' => true, 'message' => 'Đã lưu vào data.json (chưa cấu hình DATABASE_URL).'];
    }

    if (@file_put_contents($tmpFile, $encoded) !== false) {
        return ['ok' => true, 'message' => 'Đã lưu tạm vào /tmp/data.json (cần thêm DATABASE_URL trên Vercel để lưu vĩnh viễn).'];
    }

    return ['ok' => false, 'message' => 'Không thể lưu dữ liệu!'];
}
