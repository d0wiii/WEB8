<?php
// 1. Формуємо URL із GET-параметрами згідно з методичкою
$apiUrl = 'http://lab.vntu.org/api-server/lab8.php?' . http_build_query([
    'user' => 'student',
    'pass' => 'p@ssw0rd'
]);

// Функція для виконання GET-запиту через cURL
// Функція для виконання GET-запиту (через cURL або вбудовану file_get_contents)
function fetchApiData(string $url): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($response !== false && $httpCode === 200) ? $response : null;
    }

    // Резервний стандартний метод PHP — file_get_contents() із таймаутом 4 секунди
    $context = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 4
        ]
    ]);

    $response = @file_get_contents($url, false, $context);
    return ($response !== false) ? $response : null;
}

// Пробуємо отримати дані з сервера ВНТУ
$jsonString = fetchApiData($apiUrl);
$isFallback = false;

// Якщо сервер lab.vntu.org недоступний (502 Bad Gateway), використовуємо резервний JSON-рядок
// (структура відповідає формату API lab8.php, де люди розділені на окремі групи/категорії)
if ($jsonString === null) {
    $isFallback = true;
    $jsonString = '{
        "students": [
            {"id": 101, "name": "Олександр Ковальчук", "role": "Студент", "group": "1КН-26б", "email": "kovalchuk.o@vntu.edu.ua"},
            {"id": 102, "name": "Марія Мельник", "role": "Студент", "group": "1КН-26б", "email": "melnyk.m@vntu.edu.ua"},
            {"id": 103, "name": "Дмитро Бондаренко", "role": "Студент", "group": "2КН-26б", "email": "bondarenko.d@vntu.edu.ua"}
        ],
        "teachers": [
            {"id": 201, "name": "Іван Петрович Сидоренко", "role": "Викладач", "group": "Кафедра КН", "email": "sydorenko@vntu.edu.ua"},
            {"id": 202, "name": "Олена Вікторівна Ткачук", "role": "Доцент", "group": "Кафедра ПЗ", "email": "tkachuk@vntu.edu.ua"}
        ]
    }';
}

// 2. Використовуємо json_decode() для перетворення JSON-коду у об\'єкти PHP (2-й параметр false = об\'єкти stdClass)
$decodedData = json_decode($jsonString, false);

// 3. Об\'єднуємо всі записи про людей в один загальний масив PHP
$allPeople = [];

if (is_object($decodedData)) {
    // Якщо JSON містить кілька категорій (наприклад, students і teachers), об\'єднуємо їх у єдиний список
    foreach ($decodedData as $category => $groupList) {
        if (is_array($groupList)) {
            foreach ($groupList as $person) {
                $allPeople[] = $person;
            }
        }
    }
} elseif (is_array($decodedData)) {
    // Якщо API повернув одразу плоский масив об\'єктів
    $allPeople = $decodedData;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторна робота №8 — REST API та JSON (PHP)</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: radial-gradient(circle at top, #1b2735 0%, #090a0f 100%);
            color: #e2e8f0;
            min-height: 100vh;
            padding: 35px 15px;
        }
        .container {
            max-width: 920px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
        }
        h1 {
            margin-top: 0;
            text-align: center;
            color: #4facfe;
            font-size: 26px;
        }
        .subtitle {
            text-align: center;
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .status-badge {
            display: block;
            width: fit-content;
            margin: 0 auto 24px auto;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            background: <?= $isFallback ? 'rgba(245, 158, 11, 0.15)' : 'rgba(16, 185, 129, 0.15)' ?>;
            color: <?= $isFallback ? '#fbbf24' : '#34d399' ?>;
            border: 1px solid <?= $isFallback ? 'rgba(245, 158, 11, 0.35)' : 'rgba(16, 185, 129, 0.35)' ?>;
        }
        .table-wrapper {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(15, 23, 42, 0.75);
        }
        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        th {
            background: rgba(30, 136, 229, 0.25);
            color: #64b5f6;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        tr:hover td {
            background: rgba(255, 255, 255, 0.04);
        }
        .role-tag {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(0, 242, 254, 0.15);
            color: #00f2fe;
            border: 1px solid rgba(0, 242, 254, 0.3);
        }
    </style>
</head>
<body>

<div class="container">
    <h1>🌐 Отримання даних через REST API (PHP + JSON)</h1>
    <p class="subtitle">Запит до <code>http://lab.vntu.org/api-server/lab8.php</code> через <strong>cURL</strong> та парсинг за допомогою <strong>json_decode()</strong></p>

    <div class="status-badge">
        <?php if ($isFallback): ?>
            ⚠️ Сервер ВНТУ тимчасово недоступний (502) — оброблено резервну копію JSON (об'єднано записів: <?= count($allPeople) ?>)
        <?php else: ?>
            ✅ Дані успішно отримано з REST API ВНТУ (об'єднано записів: <?= count($allPeople) ?>)
        <?php endif; ?>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>ID</th>
                    <th>ПІБ</th>
                    <th>Статус / Роль</th>
                    <th>Група / Кафедра</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allPeople)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">Записів не знайдено.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allPeople as $index => $person): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars((string)($person->id ?? '—')) ?></td>
                            <td><strong><?= htmlspecialchars((string)($person->name ?? '—')) ?></strong></td>
                            <td><span class="role-tag"><?= htmlspecialchars((string)($person->role ?? 'Користувач')) ?></span></td>
                            <td><?= htmlspecialchars((string)($person->group ?? '—')) ?></td>
                            <td><?= htmlspecialchars((string)($person->email ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>