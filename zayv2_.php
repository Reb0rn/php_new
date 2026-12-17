<?php

function fillBoxes(string $text, string $prefix, int $count, array &$search, array &$replace): void {
    $letters = mb_str_split($text, 1, 'UTF-8');
    for ($i = 0; $i < $count; $i++) {
        $search[] = '{' . $prefix . ($i + 1) . '}';
        $char = $letters[$i] ?? '';
        $replace[] = htmlspecialchars($char, ENT_XML1, 'UTF-8');
    }
}

function translit(string $text): string {
    $map = [
        'А'=>'A', 'Б'=>'B', 'В'=>'V', 'Г'=>'G', 'Д'=>'D', 'Е'=>'E', 'Ё'=>'E',
        'Ж'=>'ZH', 'З'=>'Z', 'И'=>'I', 'Й'=>'Y', 'К'=>'K', 'Л'=>'L', 'М'=>'M',
        'Н'=>'N', 'О'=>'O', 'П'=>'P', 'Р'=>'R', 'С'=>'S', 'Т'=>'T', 'У'=>'U',
        'Ф'=>'F', 'Х'=>'KH', 'Ц'=>'TS', 'Ч'=>'CH', 'Ш'=>'SH', 'Щ'=>'SHCH',
        'Ъ'=>'', 'Ы'=>'Y', 'Ь'=>'', 'Э'=>'E', 'Ю'=>'YU', 'Я'=>'YA', ' '=>'_'
    ];
    $upper = mb_strtoupper($text, 'UTF-8');
    $result = strtr($upper, $map);
    return preg_replace('/[^A-Z0-9\-_]/', '', $result);
}

function normalizeFioPart(string $s): string {
    $s = mb_strtoupper(trim($s), 'UTF-8');
    $s = preg_replace('/\s+/u', ' ', $s);
    return $s;
}

// ========== AJAX: поиск по lists.txt ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'search_sn') {
    header('Content-Type: application/json; charset=utf-8');

    $fio   = normalizeFioPart($_POST['fio'] ?? '');
    $name  = normalizeFioPart($_POST['name'] ?? '');
    $otch  = normalizeFioPart($_POST['otch'] ?? '');

    if ($fio === '' || $name === '') {
        echo json_encode(['ok' => false, 'error' => 'Укажите фамилию и имя']);
        exit;
    }

    $listPath = __DIR__ . '/lists.txt';
    if (!file_exists($listPath)) {
        echo json_encode(['ok' => false, 'error' => 'Файл lists.txt не найден']);
        exit;
    }

    $today = new DateTime('today');
    $lines = file($listPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    $active   = [];
    $expired  = [];

    foreach ($lines as $line) {
        $parts = array_map('trim', explode(';', $line));
        if (count($parts) < 5) continue;

        $fullFio   = normalizeFioPart($parts[0]);
        $idCert    = $parts[1];
        $sn        = $parts[2];
        $dateStart = $parts[3];
        $dateEnd   = $parts[4];

        // Разбираем ФИО из файла: "Фамилия Имя Отчество"
        $fioParts = preg_split('/\s+/u', $fullFio, 3);
        $fileFio  = $fioParts[0] ?? '';
        $fileName = $fioParts[1] ?? '';
        $fileOtch = $fioParts[2] ?? '';

        // Сравнение по фамилии + имени
        if ($fileFio !== $fio || $fileName !== $name) {
            continue;
        }

        // Если отчество указано в форме — учитываем
        if ($otch !== '' && $fileOtch !== '' && $fileOtch !== $otch) {
            continue;
        }

        // SN всегда 24 символа
        if (strlen($sn) !== 24) {
            continue;
        }

        $item = [
            'fio'        => $parts[0],
            'id'         => $idCert,
            'sn'         => $sn,
            'date_start' => $dateStart,
            'date_end'   => $dateEnd,
        ];

        $dtEnd = DateTime::createFromFormat('d.m.Y', $dateEnd);
        if ($dtEnd && $dtEnd >= $today) {
            $item['active'] = true;
            $active[] = $item;
        } else {
            $item['active'] = false;
            $expired[] = $item;
        }
    }

    // Приоритет актуальным
    $results = !empty($active) ? $active : $expired;

    echo json_encode([
        'ok'         => true,
        'count'      => count($results),
        'results'    => $results,
        'has_active' => !empty($active),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ========== Обычная обработка формы ==========
$errors = [];
$fio   = '';
$name  = '';
$otch  = '';
$pos   = '';
$posi  = '';
$idNum = '';
$sn1 = $sn2 = $sn3 = $sn4 = $sn5 = $sn6 = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'search_sn') {
    $fio   = mb_convert_case(trim($_POST['fio'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $name  = mb_convert_case(trim($_POST['name'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $otch  = mb_convert_case(trim($_POST['otch'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $pos   = mb_convert_case(trim($_POST['position'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $posi  = mb_convert_case(trim($_POST['positionn'] ?? ''), MB_CASE_TITLE, 'UTF-8');
    $idNum = mb_strtoupper(trim($_POST['id_number'] ?? ''), 'UTF-8');

    $sn1 = trim($_POST['sn1'] ?? '');
    $sn2 = trim($_POST['sn2'] ?? '');
    $sn3 = trim($_POST['sn3'] ?? '');
    $sn4 = trim($_POST['sn4'] ?? '');
    $sn5 = trim($_POST['sn5'] ?? '');
    $sn6 = trim($_POST['sn6'] ?? '');

    // Валидация
    if (!preg_match('/^[А-ЯЁа-яё\s\-]{2,50}$/u', $fio)) {
        $errors['fio'] = 'Используйте только русские буквы, пробел или дефис (от 2 до 50 символов).';
    }
    if (!preg_match('/^[А-ЯЁа-яё\s\-]{2,50}$/u', $name)) {
        $errors['name'] = 'Используйте только русские буквы, пробел или дефис (от 2 до 50 символов).';
    }
    if ($otch !== '' && !preg_match('/^[А-ЯЁа-яё\s\-]{2,50}$/u', $otch)) {
        $errors['otch'] = 'Используйте только русские буквы, пробел или дефис (от 2 до 50 символов).';
    }
    if (mb_strlen($pos, 'UTF-8') < 2 || mb_strlen($pos, 'UTF-8') > 20) {
        $errors['position'] = 'Должность должна содержать от 2 до 20 символов.';
    }
    if (mb_strlen($posi, 'UTF-8') < 2 || mb_strlen($posi, 'UTF-8') > 20) {
        $errors['positionn'] = 'Поле должно содержать от 2 до 20 символов.';
    }
    if (!preg_match('/^[A-Z0-9]{14}$/', $idNum)) {
        $errors['id_number'] = 'Номер должен состоять ровно из 14 символов (только латинские буквы и цифры).';
    }

    // SN — необязательный, но если заполнен, то все 6 частей по 4 символа
    $snAll = $sn1 . $sn2 . $sn3 . $sn4 . $sn5 . $sn6;
    if ($snAll !== '') {
        foreach ([$sn1, $sn2, $sn3, $sn4, $sn5, $sn6] as $part) {
            if (!preg_match('/^[A-Za-z0-9]{4}$/', $part)) {
                $errors['sn'] = 'Каждая часть серийного номера должна содержать ровно 4 символа (латиница и цифры).';
                break;
            }
        }
    }

    // Генерация документа
    if (empty($errors)) {
        $templatePath = __DIR__ . '/template_zayv.docx';
        if (!file_exists($templatePath)) {
            die('Ошибка: файл шаблона template_zayv.docx не найден в папке со скриптом.');
        }

        $search  = [];
        $replace = [];

        fillBoxes($fio,   'F', 50, $search, $replace);
        fillBoxes($name,  'K', 50, $search, $replace);
        fillBoxes($otch,  'O', 50, $search, $replace);
        fillBoxes($pos,   'P', 20, $search, $replace);
        fillBoxes($posi,  'S', 20, $search, $replace);
        fillBoxes($idNum, 'I', 14, $search, $replace);

        // SN: 6 частей → префиксы A B C D E G (S уже занят должностью)
        fillBoxes($sn1, 'A', 4, $search, $replace);
        fillBoxes($sn2, 'B', 4, $search, $replace);
        fillBoxes($sn3, 'C', 4, $search, $replace);
        fillBoxes($sn4, 'D', 4, $search, $replace);
        fillBoxes($sn5, 'E', 4, $search, $replace);
        fillBoxes($sn6, 'G', 4, $search, $replace);

        $tempFile = tempnam(sys_get_temp_dir(), 'docx_');
        copy($templatePath, $tempFile);

        $zip = new ZipArchive();
        if ($zip->open($tempFile) === true) {
            $xmlContent = $zip->getFromName('word/document.xml');

            $xmlContent = preg_replace_callback('/\{[^{}]+\}/u', function ($matches) {
                return strip_tags($matches[0]);
            }, $xmlContent);

            $xmlContent = str_replace($search, $replace, $xmlContent);
            $zip->addFromString('word/document.xml', $xmlContent);
            $zip->close();

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            $fileName = 'Zayavlenie_' . translit($fio) . '.docx';
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Content-Length: ' . filesize($tempFile));
            readfile($tempFile);

            unlink($tempFile);
            exit;
        } else {
            unlink($tempFile);
            die('Ошибка: не удалось открыть архив template_zayv.docx. Проверьте extension=zip в php.ini.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заполнение формы Заявления Подписчика</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --bg: #f1f5f9;
            --card-bg: #ffffff;
            --text: #1e293b;
            --text-muted: #64748b;
            --border: #cbd5e1;
            --error: #dc2626;
            --error-bg: #fef2f2;
            --success: #16a34a;
            --success-bg: #f0fdf4;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 20px;
        }

        .card {
            background: var(--card-bg);
            width: 100%;
            max-width: 580px;
            padding: 32px 36px;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        }

        .card-header {
            margin-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 16px;
        }

        .card-header h1 {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
        }

        .card-header p {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        label {
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
        }

        .counter {
            font-size: 12px;
            color: var(--text-muted);
            font-variant-numeric: tabular-nums;
        }

        input[type="text"] {
            width: 100%;
            padding: 11px 14px;
            font-size: 15px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            outline: none;
            transition: all 0.2s ease;
            background-color: #fff;
            color: var(--text);
            letter-spacing: 0.5px;
        }

        input[type="text"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .form-group.has-error input[type="text"] {
            border-color: var(--error);
            background-color: var(--error-bg);
        }

        .form-group.has-error input[type="text"]:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
        }

        .error-hint {
            display: none;
            font-size: 12.5px;
            color: var(--error);
            margin-top: 6px;
            font-weight: 500;
        }

        .form-group.has-error .error-hint {
            display: block;
        }

        .field-note {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        button[type="submit"],
        .btn {
            width: 100%;
            padding: 13px;
            background-color: var(--primary);
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
            margin-top: 8px;
        }

        button[type="submit"]:hover,
        .btn:hover {
            background-color: var(--primary-hover);
        }

        button[type="submit"]:active,
        .btn:active {
            transform: scale(0.99);
        }

        .btn-secondary {
            background-color: #64748b;
            margin-top: 0;
        }

        .btn-secondary:hover {
            background-color: #475569;
        }

        .btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        /* Блок поиска SN */
        .sn-search-block {
            margin-bottom: 24px;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .sn-search-block .btn {
            margin-top: 0;
        }

        .sn-results {
            display: none;
            margin-top: 14px;
            max-height: 260px;
            overflow-y: auto;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fff;
        }

        .sn-results.visible {
            display: block;
        }

        .sn-item {
            display: block;
            width: 100%;
            padding: 12px 14px;
            border: none;
            border-bottom: 1px solid #f1f5f9;
            background: #fff;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s;
            font-size: 13px;
            line-height: 1.45;
            color: var(--text);
        }

        .sn-item:last-child {
            border-bottom: none;
        }

        .sn-item:hover {
            background: #f1f5f9;
        }

        .sn-item .sn-fio {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .sn-item .sn-meta {
            color: var(--text-muted);
            font-size: 12px;
        }

        .sn-item .sn-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 600;
            padding: 1px 7px;
            border-radius: 4px;
            margin-left: 6px;
        }

        .sn-badge.active {
            background: #dcfce7;
            color: #15803d;
        }

        .sn-badge.expired {
            background: #fee2e2;
            color: #b91c1c;
        }

        .sn-message {
            display: none;
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
        }

        .sn-message.error {
            display: block;
            background: var(--error-bg);
            color: var(--error);
        }

        .sn-message.success {
            display: block;
            background: var(--success-bg);
            color: var(--success);
        }

        /* 6 полей SN в одну строку */
        .sn-row {
            display: flex;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .sn-row input {
            flex: 1;
            min-width: 0;
            text-align: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 14px;
            letter-spacing: 1px;
        }

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 28px 0 14px;
            padding-bottom: 6px;
            border-bottom: 1px dashed #e2e8f0;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header">
        <h1>Заявление подписчика</h1>
        <p>Заполните поля для автоматического создания заявления подписчика (для получения ключа ГосСУОК)</p>
    </div>

    <form id="docForm" method="POST" action="" novalidate>

        <!-- Фамилия -->
        <div class="form-group <?= isset($errors['fio']) ? 'has-error' : '' ?>" id="group-fio">
            <div class="label-row">
                <label for="fio">ФАМИЛИЯ</label>
                <span class="counter" id="count-fio">0 / 50</span>
            </div>
            <input type="text" id="fio" name="fio" maxlength="50"
                   value="<?= htmlspecialchars($fio) ?>" placeholder="ИВАНОВ" required>
            <div class="error-hint" id="err-fio">
                <?= $errors['fio'] ?? 'Разрешены только русские буквы, пробел и дефис (от 2 до 50 символов).' ?>
            </div>
        </div>

        <!-- Имя -->
        <div class="form-group <?= isset($errors['name']) ? 'has-error' : '' ?>" id="group-name">
            <div class="label-row">
                <label for="name">ИМЯ</label>
                <span class="counter" id="count-name">0 / 50</span>
            </div>
            <input type="text" id="name" name="name" maxlength="50"
                   value="<?= htmlspecialchars($name) ?>" placeholder="ИВАН" required>
            <div class="error-hint" id="err-name">
                <?= $errors['name'] ?? 'Разрешены только русские буквы, пробел и дефис (от 2 до 50 символов).' ?>
            </div>
        </div>

        <!-- Отчество -->
        <div class="form-group <?= isset($errors['otch']) ? 'has-error' : '' ?>" id="group-otch">
            <div class="label-row">
                <label for="otch">ОТЧЕСТВО</label>
                <span class="counter" id="count-otch">0 / 50</span>
            </div>
            <input type="text" id="otch" name="otch" maxlength="50"
                   value="<?= htmlspecialchars($otch) ?>" placeholder="ИВАНОВИЧ">
            <div class="error-hint" id="err-otch">
                <?= $errors['otch'] ?? 'Разрешены только русские буквы, пробел и дефис (от 2 до 50 символов).' ?>
            </div>
        </div>

        <!-- Блок поиска серийного номера -->
        <div class="sn-search-block">
            <button type="button" class="btn btn-secondary" id="btnSearchSn">
                Заполнить Серийный номер
            </button>
            <div class="sn-message" id="snMessage"></div>
            <div class="sn-results" id="snResults"></div>
        </div>

        <!-- Серийный номер (6 частей) -->
        <div class="form-group <?= isset($errors['sn']) ? 'has-error' : '' ?>" id="group-sn">
            <div class="label-row">
                <label>Серийный номер сертификата</label>
            </div>
            <div class="sn-row">
                <input type="text" id="sn1" name="sn1" maxlength="4" value="<?= htmlspecialchars($sn1) ?>" placeholder="····">
                <input type="text" id="sn2" name="sn2" maxlength="4" value="<?= htmlspecialchars($sn2) ?>" placeholder="····">
                <input type="text" id="sn3" name="sn3" maxlength="4" value="<?= htmlspecialchars($sn3) ?>" placeholder="····">
                <input type="text" id="sn4" name="sn4" maxlength="4" value="<?= htmlspecialchars($sn4) ?>" placeholder="····">
                <input type="text" id="sn5" name="sn5" maxlength="4" value="<?= htmlspecialchars($sn5) ?>" placeholder="····">
                <input type="text" id="sn6" name="sn6" maxlength="4" value="<?= htmlspecialchars($sn6) ?>" placeholder="····">
            </div>
            <div class="field-note">6 частей по 4 символа (всего 24). Можно заполнить вручную или через кнопку выше.</div>
            <div class="error-hint" id="err-sn">
                <?= $errors['sn'] ?? 'Каждая часть должна содержать ровно 4 символа.' ?>
            </div>
        </div>

        <div class="section-title">Остальные данные</div>

        <!-- Должность (1-я строка) -->
        <div class="form-group <?= isset($errors['position']) ? 'has-error' : '' ?>" id="group-pos">
            <div class="label-row">
                <label for="position">Должность (Например: Главный)</label>
                <span class="counter" id="count-pos">0 / 20</span>
            </div>
            <input type="text" id="position" name="position" maxlength="20"
                   value="<?= htmlspecialchars($pos) ?>" placeholder="Главный" required>
            <div class="error-hint" id="err-pos">
                <?= $errors['position'] ?? 'Укажите должность (от 2 до 20 символов).' ?>
            </div>
        </div>

        <!-- Должность (2-я строка) -->
        <div class="form-group <?= isset($errors['positionn']) ? 'has-error' : '' ?>" id="group-posi">
            <div class="label-row">
                <label for="positionn">Должность 2 строка (Например: специалист)</label>
                <span class="counter" id="count-posi">0 / 20</span>
            </div>
            <input type="text" id="positionn" name="positionn" maxlength="20"
                   value="<?= htmlspecialchars($posi) ?>" placeholder="специалист" required>
            <div class="error-hint" id="err-posi">
                <?= $errors['positionn'] ?? 'Укажите должность (от 2 до 20 символов).' ?>
            </div>
        </div>

        <!-- Идентификационный номер -->
        <div class="form-group <?= isset($errors['id_number']) ? 'has-error' : '' ?>" id="group-id">
            <div class="label-row">
                <label for="id_number">Личный номер</label>
                <span class="counter" id="count-id">0 / 14</span>
            </div>
            <input type="text" id="id_number" name="id_number" maxlength="14"
                   value="<?= htmlspecialchars($idNum) ?>" placeholder="XXXXXXXXXXXXXX" required>
            <div class="field-note">14 символов: только заглавные латинские буквы и цифры</div>
            <div class="error-hint" id="err-id">
                <?= $errors['id_number'] ?? '14 символов: только заглавные латинские буквы и цифры.' ?>
            </div>
        </div>

        <button type="submit">Сформировать Заявление</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('docForm');

    // ===== Поля и валидация =====
    const fields = {
        fio: {
            input: document.getElementById('fio'),
            group: document.getElementById('group-fio'),
            counter: document.getElementById('count-fio'),
            max: 50,
            required: true,
            type: 'cyrillic'
        },
        name: {
            input: document.getElementById('name'),
            group: document.getElementById('group-name'),
            counter: document.getElementById('count-name'),
            max: 50,
            required: true,
            type: 'cyrillic'
        },
        otch: {
            input: document.getElementById('otch'),
            group: document.getElementById('group-otch'),
            counter: document.getElementById('count-otch'),
            max: 50,
            required: false,
            type: 'cyrillic'
        },
        position: {
            input: document.getElementById('position'),
            group: document.getElementById('group-pos'),
            counter: document.getElementById('count-pos'),
            max: 20,
            required: true,
            type: 'length'
        },
        positionn: {
            input: document.getElementById('positionn'),
            group: document.getElementById('group-posi'),
            counter: document.getElementById('count-posi'),
            max: 20,
            required: true,
            type: 'length'
        },
        id_number: {
            input: document.getElementById('id_number'),
            group: document.getElementById('group-id'),
            counter: document.getElementById('count-id'),
            max: 14,
            required: true,
            type: 'id'
        }
    };

    function updateCounter(field) {
        field.counter.textContent = `${field.input.value.length} / ${field.max}`;
    }

    function validateField(field) {
        const val = field.input.value.trim();
        let isValid = true;

        if (field.type === 'cyrillic') {
            if (field.required) {
                isValid = /^[А-ЯЁа-яё\s\-]{2,50}$/u.test(val);
            } else {
                isValid = val === '' || /^[А-ЯЁа-яё\s\-]{2,50}$/u.test(val);
            }
        } else if (field.type === 'length') {
            isValid = val.length >= 2 && val.length <= field.max;
        } else if (field.type === 'id') {
            isValid = /^[A-Za-z0-9]{14}$/.test(val);
        }

        if (isValid) {
            field.group.classList.remove('has-error');
        } else {
            field.group.classList.add('has-error');
        }
        return isValid;
    }

    Object.values(fields).forEach(field => {
        field.input.addEventListener('input', () => {
            updateCounter(field);
            validateField(field);
        });
        updateCounter(field);
    });

    // SN-поля: автопереход к следующему
    const snInputs = [
        document.getElementById('sn1'),
        document.getElementById('sn2'),
        document.getElementById('sn3'),
        document.getElementById('sn4'),
        document.getElementById('sn5'),
        document.getElementById('sn6')
    ];

    snInputs.forEach((input, idx) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/[^A-Za-z0-9]/g, '');
            if (input.value.length === 4 && idx < 5) {
                snInputs[idx + 1].focus();
            }
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && input.value.length === 0 && idx > 0) {
                snInputs[idx - 1].focus();
            }
        });
    });

    form.addEventListener('submit', (e) => {
        let allValid = true;
        Object.values(fields).forEach(field => {
            if (!validateField(field)) allValid = false;
        });

        const snFilled = snInputs.some(i => i.value.trim() !== '');
        if (snFilled) {
            const snOk = snInputs.every(i => /^[A-Za-z0-9]{4}$/.test(i.value.trim()));
            if (!snOk) {
                document.getElementById('group-sn').classList.add('has-error');
                allValid = false;
            } else {
                document.getElementById('group-sn').classList.remove('has-error');
            }
        }

        if (!allValid) e.preventDefault();
    });

    // ===== Поиск серийного номера =====
    const btnSearch = document.getElementById('btnSearchSn');
    const snResults = document.getElementById('snResults');
    const snMessage = document.getElementById('snMessage');

    btnSearch.addEventListener('click', async () => {
        const fio  = fields.fio.input.value.trim();
        const name = fields.name.input.value.trim();
        const otch = fields.otch.input.value.trim();

        snResults.classList.remove('visible');
        snResults.innerHTML = '';
        snMessage.className = 'sn-message';
        snMessage.textContent = '';

        if (fio.length < 2 || name.length < 2) {
            snMessage.className = 'sn-message error';
            snMessage.textContent = 'Сначала укажите фамилию и имя';
            return;
        }

        btnSearch.disabled = true;
        btnSearch.textContent = 'Поиск…';

        try {
            const formData = new FormData();
            formData.append('action', 'search_sn');
            formData.append('fio', fio);
            formData.append('name', name);
            formData.append('otch', otch);

            const resp = await fetch('', {
                method: 'POST',
                body: formData
            });

            const data = await resp.json();

            if (!data.ok) {
                snMessage.className = 'sn-message error';
                snMessage.textContent = data.error || 'Ошибка поиска';
                return;
            }

            if (data.count === 0) {
                snMessage.className = 'sn-message error';
                snMessage.textContent = 'Сертификат не найден';
                return;
            }

            // Одна запись — сразу подставляем
            if (data.count === 1) {
                applySn(data.results[0]);
                snMessage.className = 'sn-message success';
                snMessage.textContent = data.results[0].active
                    ? 'Найден актуальный сертификат — серийный номер подставлен'
                    : 'Найден сертификат (срок истёк) — серийный номер подставлен';
                return;
            }

            // Несколько — показываем список
            snMessage.className = 'sn-message success';
            snMessage.textContent = data.has_active
                ? `Найдено актуальных: ${data.count}. Выберите нужный:`
                : `Актуальных нет. Найдено записей: ${data.count}. Выберите:`;

            data.results.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sn-item';
                btn.innerHTML = `
                    <div class="sn-fio">
                        ${escapeHtml(item.fio)}
                        <span class="sn-badge ${item.active ? 'active' : 'expired'}">
                            ${item.active ? 'актуален' : 'истёк'}
                        </span>
                    </div>
                    <div class="sn-meta">
                        SN: ${escapeHtml(item.sn)} · ${escapeHtml(item.date_start)} — ${escapeHtml(item.date_end)}
                    </div>
                `;
                btn.addEventListener('click', () => {
                    applySn(item);
                    snResults.classList.remove('visible');
                    snMessage.className = 'sn-message success';
                    snMessage.textContent = 'Серийный номер подставлен';
                });
                snResults.appendChild(btn);
            });

            snResults.classList.add('visible');

        } catch (err) {
            snMessage.className = 'sn-message error';
            snMessage.textContent = 'Ошибка сети или сервера';
        } finally {
            btnSearch.disabled = false;
            btnSearch.textContent = 'Заполнить Серийный номер';
        }
    });

    function applySn(item) {
        for (let i = 0; i < 6; i++) {
           snInputs[i].value = item.sn.substr(i * 4, 4).toUpperCase();
        }
        document.getElementById('group-sn').classList.remove('has-error');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
</script>

</body>
</html>
