<?php
// Устанавливаем заголовки для предотвращения кэширования, чтобы всегда видеть свежую версию
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Генератор Паролей</title>
    <style>
        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --bg: #f3f4f6;
            --card-bg: #ffffff;
            --text: #1f2937;
            --text-light: #6b7280;
            --border: #e5e7eb;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }

        body {
            background: var(--bg);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            color: var(--text);
        }

        .container {
            background: var(--card-bg);
            width: 100%;
            max-width: 500px;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }

        h2 { text-align: center; margin-bottom: 1.5rem; color: var(--primary); }

        /* Поле вывода пароля */
        .result-container {
            position: relative;
            background: #f9fafb;
            border: 2px solid var(--border);
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 15px;
            transition: border-color 0.3s;
        }

        .result-container:focus-within { border-color: var(--primary); }

        #password-display {
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            background: transparent;
            border: none;
            width: 100%;
            outline: none;
            color: var(--text);
        }

        .copy-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-light);
            font-size: 1.2rem;
            transition: color 0.2s;
            margin-left: 10px;
        }
        .copy-btn:hover { color: var(--primary); }

        /* Настройки */
        .settings { margin-bottom: 1.5rem; }

        .range-container {
            margin-bottom: 1.5rem;
        }

        .range-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-weight: 500;
        }

        input[type=range] {
            width: 100%;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .radio-label {
            display: flex;
            align-items: center;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .radio-label:hover { background: #f9fafb; }
        
        input[type="radio"] {
            margin-right: 8px;
            accent-color: var(--primary);
        }

        input[type="radio"]:checked + span { font-weight: 600; color: var(--primary); }
        .radio-label:has(input:checked) { border-color: var(--primary); background: #eef2ff; }

        /* Кнопка генерации */
        .generate-btn {
            width: 100%;
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }

        .generate-btn:hover { background: var(--primary-hover); }
        .generate-btn:active { transform: scale(0.98); }

        /* История */
        .history-section {
            margin-top: 2rem;
            border-top: 1px solid var(--border);
            padding-top: 1rem;
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .clear-history {
            color: #ef4444;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.8rem;
            text-decoration: underline;
        }

        .history-list {
            list-style: none;
            max-height: 150px;
            overflow-y: auto;
        }

        .history-item {
            display: flex;
            justify-content: space-between;
            padding: 8px;
            border-bottom: 1px solid #f3f4f6;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            animation: fadeIn 0.3s ease-out;
        }

        .history-time { color: #9ca3af; font-size: 0.75rem; font-family: sans-serif; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🔐 PassGen</h2>

    <div class="result-container">
        <input type="text" id="password-display" readonly placeholder="...">
        <button class="copy-btn" id="copy-btn" title="Копировать">📋</button>
    </div>

    <div class="settings">
        <div class="range-container">
            <div class="range-header">
                <span>Длина пароля:</span>
                <span id="length-val">10</span>
            </div>
            <input type="range" id="length-range" min="4" max="16" value="10">
        </div>

        <div class="options-grid">
            <label class="radio-label">
                <input type="radio" name="pass-type" value="numbers">
                <span>Только цифры</span>
            </label>
            <label class="radio-label">
                <input type="radio" name="pass-type" value="latin">
                <span>Только буквы</span>
            </label>
            <label class="radio-label">
                <input type="radio" name="pass-type" value="mixed" checked>
                <span>Буквы + Цифры</span>
            </label>
            <label class="radio-label">
                <input type="radio" name="pass-type" value="random">
                <span>Настоящий Random</span>
            </label>
        </div>
    </div>

    <button class="generate-btn" id="generate-btn">Сгенерировать пароль</button>

    <div class="history-section">
        <div class="history-header">
            <span>История (только у вас)</span>
            <button class="clear-history" id="clear-history">Очистить</button>
        </div>
        <ul class="history-list" id="history-list">
            </ul>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const lengthRange = document.getElementById('length-range');
        const lengthVal = document.getElementById('length-val');
        const display = document.getElementById('password-display');
        const generateBtn = document.getElementById('generate-btn');
        const copyBtn = document.getElementById('copy-btn');
        const historyList = document.getElementById('history-list');
        const clearHistoryBtn = document.getElementById('clear-history');
        
        // Обновление цифры длины при перетаскивании ползунка
        lengthRange.addEventListener('input', (e) => {
            lengthVal.textContent = e.target.value;
        });

        // Генерация
        generateBtn.addEventListener('click', () => {
            const length = parseInt(lengthRange.value);
            const type = document.querySelector('input[name="pass-type"]:checked').value;
            
            const password = createPassword(length, type);
            display.value = password;
            
            saveToHistory(password);
            renderHistory();
        });

        // Копирование
        copyBtn.addEventListener('click', () => {
            if (!display.value) return;
            display.select();
            document.execCommand('copy');
            
            // Визуальный эффект
            const originalIcon = copyBtn.textContent;
            copyBtn.textContent = '✅';
            setTimeout(() => copyBtn.textContent = originalIcon, 1500);
        });

        // Очистка истории
        clearHistoryBtn.addEventListener('click', () => {
            localStorage.removeItem('passGenHistory');
            renderHistory();
        });

        // Функция создания пароля
        function createPassword(len, type) {
            let chars = '';
            
            switch (type) {
                case 'numbers':
                    chars = '0123456789';
                    break;
                case 'latin':
                    chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    break;
                case 'mixed':
                    chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                    break;
                case 'random':
                    chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
                    break;
            }

            let password = '';
            // Используем crypto.getRandomValues для лучшей случайности
            const array = new Uint32Array(len);
            window.crypto.getRandomValues(array);
            
            for (let i = 0; i < len; i++) {
                password += chars[array[i] % chars.length];
            }

            return password;
        }

        // Сохранение в LocalStorage
        function saveToHistory(pass) {
            let history = JSON.parse(localStorage.getItem('passGenHistory') || '[]');
            
            const newItem = {
                pass: pass,
                time: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})
            };
            
            // Добавляем в начало и ограничиваем 10 последними
            history.unshift(newItem);
            if (history.length > 10) history.pop();
            
            localStorage.setItem('passGenHistory', JSON.stringify(history));
        }

        // Отрисовка истории
        function renderHistory() {
            const history = JSON.parse(localStorage.getItem('passGenHistory') || '[]');
            historyList.innerHTML = '';
            
            if (history.length === 0) {
                historyList.innerHTML = '<li style="text-align:center; color:#d1d5db; padding:10px;">История пуста</li>';
                return;
            }

            history.forEach(item => {
                const li = document.createElement('li');
                li.className = 'history-item';
                li.innerHTML = `
                    <span>${item.pass}</span>
                    <span class="history-time">${item.time}</span>
                `;
                historyList.appendChild(li);
            });
        }

        // Инициализация при загрузке
        renderHistory();
    });
</script>

</body>
</html>
