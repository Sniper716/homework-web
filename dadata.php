<?php
// Обработчик для стандартизации ФИО через DaData API
// Работает с данными, переданными как через POST, так и через GET

// Функция для получения данных из запроса (POST или GET)
function getRequestData($key, $default = '') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
    } else {
        return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
    }
}

// Получаем данные из формы
$surname = getRequestData('surname');
$name = getRequestData('name');
$patronymic = getRequestData('patronymic');
$api_key = getRequestData('api_key');
$secret_key = getRequestData('secret_key');

// Формируем полное ФИО для запроса к DaData
$full_name = trim("$surname $name $patronymic");

// HTML-шаблон для вывода результатов
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат стандартизации ФИО</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 15px;
        }
        h2 {
            color: #555;
            margin-top: 30px;
        }
        .result {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .field {
            margin-bottom: 15px;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .field-label {
            font-weight: bold;
            color: #666;
            display: inline-block;
            width: 150px;
        }
        .field-value {
            color: #333;
        }
        .error {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            border-left: 4px solid #c62828;
        }
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            border-left: 4px solid #2e7d32;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #2196F3;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .back-link:hover {
            background-color: #0b7dda;
        }
        .method-info {
            background-color: #e3f2fd;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Результат стандартизации ФИО</h1>
        
        <div class="method-info">
            <strong>Метод запроса:</strong> <?php echo $_SERVER['REQUEST_METHOD']; ?>
        </div>
        
        <?php
        // Проверяем наличие обязательных данных
        if (empty($surname) || empty($name) || empty($api_key) || empty($secret_key)) {
            echo '<div class="error">';
            echo '<h2>Ошибка!</h2>';
            echo '<p>Пожалуйста, заполните все обязательные поля:</p>';
            echo '<ul>';
            if (empty($surname)) echo '<li>Фамилия</li>';
            if (empty($name)) echo '<li>Имя</li>';
            if (empty($api_key)) echo '<li>API-ключ</li>';
            if (empty($secret_key)) echo '<li>Секретный ключ</li>';
            echo '</ul>';
            echo '<a href="form.html" class="back-link">Вернуться к форме</a>';
            echo '</div>';
            exit();
        }
        
        // Формируем массив с данными для отправки в DaData
        $data = array(
            array($full_name)
        );
        
        // Преобразуем данные в JSON
        $data_json = json_encode($data);
        
        // Настраиваем заголовки для запроса
        $headers = array(
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Token " . $api_key,
            "X-Secret: " . $secret_key
        );
        
        // Инициализируем cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://cleaner.dadata.ru/api/v1/clean/name");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_json);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        // Выполняем запрос
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        // Проверяем наличие ошибок
        if (curl_errno($ch)) {
            echo '<div class="error">';
            echo '<h2>Ошибка соединения с DaData</h2>';
            echo '<p>' . curl_error($ch) . '</p>';
            echo '</div>';
            curl_close($ch);
            exit();
        }
        
        curl_close($ch);
        
        // Обрабатываем ответ от DaData
        if ($http_code == 200) {
            $result = json_decode($response, true);
            
            if (isset($result[0])) {
                $cleaned_data = $result[0];
                
                echo '<div class="success">ФИО успешно стандартизировано через DaData API</div>';
                
                echo '<div class="result">';
                echo '<h2>Исходные данные:</h2>';
                echo '<div class="field"><span class="field-label">Фамилия:</span> <span class="field-value">' . htmlspecialchars($surname) . '</span></div>';
                echo '<div class="field"><span class="field-label">Имя:</span> <span class="field-value">' . htmlspecialchars($name) . '</span></div>';
                echo '<div class="field"><span class="field-label">Отчество:</span> <span class="field-value">' . htmlspecialchars($patronymic) . '</span></div>';
                echo '<div class="field"><span class="field-label">Полное ФИО:</span> <span class="field-value">' . htmlspecialchars($full_name) . '</span></div>';
                echo '</div>';
                
                echo '<div class="result">';
                echo '<h2>Стандартизированные данные:</h2>';
                echo '<div class="field"><span class="field-label">Исходное ФИО:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['source']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Результат:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['result']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Фамилия:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['surname']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Имя:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['name']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Отчество:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['patronymic']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Пол:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['gender']) . '</span></div>';
                echo '<div class="field"><span class="field-label">Код стандартизации:</span> <span class="field-value">' . htmlspecialchars($cleaned_data['qc']) . '</span></div>';
                
                // Проверяем наличие дополнительных полей
                if (isset($cleaned_data['qc_details'])) {
                    echo '<div class="field"><span class="field-label">Детали проверки:</span> <span class="field-value">';
                    foreach ($cleaned_data['qc_details'] as $key => $value) {
                        echo htmlspecialchars($key) . ': ' . htmlspecialchars($value) . '<br>';
                    }
                    echo '</span></div>';
                }
                
                echo '</div>';
                
            } else {
                echo '<div class="error">';
                echo '<h2>Ошибка обработки данных</h2>';
                echo '<p>DaData вернул пустой результат. Проверьте введенные данные.</p>';
                echo '</div>';
            }
            
        } else {
            echo '<div class="error">';
            echo '<h2>Ошибка API DaData</h2>';
            echo '<p>Код ошибки: ' . $http_code . '</p>';
            
            // Пытаемся декодировать ответ об ошибке
            $error_data = json_decode($response, true);
            if (isset($error_data['detail'])) {
                echo '<p>Детали: ' . htmlspecialchars($error_data['detail']) . '</p>';
            }
            
            // Распространенные ошибки API
            if ($http_code == 401) {
                echo '<p>Проверьте правильность введенного API-ключа и секретного ключа.</p>';
            } elseif ($http_code == 403) {
                echo '<p>Доступ запрещен. Проверьте права доступа вашего API-ключа.</p>';
            } elseif ($http_code == 429) {
                echo '<p>Превышено количество запросов. Попробуйте позже.</p>';
            }
            
            echo '</div>';
        }
        ?>
        
        <a href="form.html" class="back-link">Вернуться к форме</a>
        
        <?php
        // Для отладки - выводим сырой ответ от DaData (можно закомментировать)
        /*
        echo '<div class="result" style="margin-top: 30px;">';
        echo '<h3>Отладочная информация (сырой ответ от DaData):</h3>';
        echo '<pre>' . htmlspecialchars(print_r($result, true)) . '</pre>';
        echo '</div>';
        */
        ?>
    </div>
</body>
</html>
