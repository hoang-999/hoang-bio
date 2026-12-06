<?php

function getBioPdo(): ?PDO
{
    $dbUrl = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: '';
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
            // Seed initial data from data.json if table is empty
            $seedJson = json_encode($defaultData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ins = $pdo->prepare('INSERT INTO bio_settings (id, data) VALUES (1, :data) ON CONFLICT (id) DO NOTHING');
            $ins->execute([':data' => $seedJson]);
            return $defaultData;
        }
    } catch (Throwable $e) {
        // Fall through to file-based storage
    }

    $readFile = file_exists($tmpFile) ? $tmpFile : $localFile;
    $raw = file_exists($readFile) ? file_get_contents($readFile) : '{}';
    return json_decode($raw, true) ?: $defaultData;
}

function saveBioData(array $data): array
{
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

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
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'Lỗi Database: ' . $e->getMessage()];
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
