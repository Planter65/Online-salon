<?php
// config.php - Конфигурация подключения к базе данных
// Рекомендуется вынести этот файл за пределы публичной директории (public_html/www)

// Константы подключения к БД
define('DB_HOST', '134.90.167.42');     // Хост базы данных
define('DB_PORT', 10306);               // Порт базы данных
define('DB_USERNAME', 'Sabanov');       // Имя пользователя
define('DB_PASSWORD', 'Udr-2t');        // Пароль
define('DB_NAME', 'project_Sabanov');   // Имя базы данных
define('DB_CHARSET', 'utf8mb4');        // Кодировка (соответствует схеме БД)

/**
 * Устанавливает соединение с базой данных через MySQLi
 * @return mysqli Объект соединения
 * @throws Exception При ошибке подключения
 */
function connectToDatabase() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
    
    // Проверка соединения
    if ($conn->connect_error) {
        // В продакшене лучше логировать ошибку, а не выводить пользователю
        error_log("DB Connection Error: " . $conn->connect_error);
        die("Ошибка подключения к базе данных");
    }
    
    // Установка кодировки
    if (!$conn->set_charset(DB_CHARSET)) {
        error_log("Charset Error: " . $conn->error);
        die("Ошибка установки кодировки");
    }
    
    // Опционально: отключение эмуляции подготовленных выражений для безопасности
    // $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // для PDO
    
    return $conn;
}
