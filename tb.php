<?php
// tb.php - Страница проверки подключения и отображения таблиц БД

// Подключаем конфигурацию
require_once __DIR__ . '/config.php';

// Устанавливаем константу для защиты config.php
if (!defined('APP_ROOT')) {
    define('APP_ROOT', __DIR__);
}

// Подключение к БД
$conn = connectToDatabase();

// Получаем список таблиц
$tables = [];
$error = null;

$result = $conn->query("SHOW TABLES");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_array()) {
        $tableName = $row[0];
        
        // Получаем дополнительную информацию о таблице с проверкой ошибки
        $infoQuery = $conn->query("SELECT 
            TABLE_ROWS as rows,
            ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024, 2) as size_kb
            FROM information_schema.TABLES 
            WHERE TABLE_SCHEMA = '" . $conn->real_escape_string(DB_NAME) . "' 
            AND TABLE_NAME = '" . $conn->real_escape_string($tableName) . "'
        ");
        
        $info = ['rows' => 'N/A', 'size_kb' => 'N/A'];
        if ($infoQuery && $infoQuery->num_rows > 0) {
            $info = $infoQuery->fetch_assoc();
        }
        
        $tables[] = [
            'name' => $tableName,
            'rows' => $info['rows'] ?? 'N/A',
            'size' => $info['size_kb'] ?? 'N/A'
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Проверка подключения к БД - project_Sabanov</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: #667eea;
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { font-size: 1.5rem; }
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status.success { background: #10b981; color: white; }
        .status.error { background: #ef4444; color: white; }
        
        .content { padding: 30px; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .info-card {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .info-card label {
            display: block;
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 4px;
        }
        .info-card span {
            font-weight: 600;
            color: #1e293b;
        }
        
        .tables-section h2 {
            margin-bottom: 15px;
            color: #1e293b;
            font-size: 1.25rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f1f5f9;
            font-weight: 600;
            color: #475569;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        tr:hover { background: #f8fafc; }
        
        .table-name {
            font-weight: 600;
            color: #667eea;
            font-family: monospace;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            background: #e2e8f0;
            color: #475569;
            text-decoration: none;
        }
        .badge:hover { background: #cbd5e1; }
        
        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            background: #f8fafc;
            color: #64748b;
            font-size: 0.9rem;
        }
        
        @media (max-width: 600px) {
            .header { flex-direction: column; gap: 10px; text-align: center; }
            th, td { padding: 10px 12px; font-size: 0.9rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🗄️ project_Sabanov</h1>
            <span class="status success">● Подключено</span>
        </div>
        
        <div class="content">
            <?php if ($error): ?>
                <div class="error-box">
                    <strong>⚠️ Ошибка:</strong><br>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
                
            <div class="info-grid">
                <div class="info-card">
                    <label>Хост</label>
                    <span><?php echo DB_HOST . ':' . DB_PORT; ?></span>
                </div>
                <div class="info-card">
                    <label>База данных</label>
                    <span><?php echo DB_NAME; ?></span>
                </div>
                <div class="info-card">
                    <label>Кодировка</label>
                    <span><?php echo DB_CHARSET; ?></span>
                </div>
                <div class="info-card">
                    <label>Таблиц</label>
                    <span><?php echo count($tables); ?></span>
                </div>
            </div>
                
            <div class="tables-section">
                <h2>📋 Список таблиц</h2>
                <?php if (empty($tables)): ?>
                    <p style="color: #64748b;">Таблицы не найдены</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Имя таблицы</th>
                                <th>Записей</th>
                                <th>Размер</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tables as $index => $table): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td class="table-name"><?php echo htmlspecialchars($table['name']); ?></td>
                                <td>
                                    <?php 
                                    // Проверяем, является ли значение числом
                                    if (is_numeric($table['rows'])) {
                                        echo number_format((float)$table['rows'], 0, '.', ' ');
                                    } else {
                                        echo htmlspecialchars($table['rows']);
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    // Проверяем, является ли значение числом
                                    if (is_numeric($table['size'])) {
                                        echo number_format((float)$table['size'], 2, '.', ' ') . ' KB';
                                    } else {
                                        echo htmlspecialchars($table['size']);
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="?table=<?php echo urlencode($table['name']); ?>" 
                                    class="badge">
                                        Просмотр →
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
                
            <?php
            // Просмотр содержимого конкретной таблицы (если запрошено)
            if (isset($_GET['table']) && $conn) {
                $viewTable = $_GET['table'];
                // Проверка что таблица существует в нашем списке
                $validTable = false;
                foreach ($tables as $t) {
                    if ($t['name'] === $viewTable) {
                        $validTable = true;
                        break;
                    }
                }
                    
                if ($validTable) {
                    echo "<h2 style='margin: 30px 0 15px;'>🔍 Данные таблицы: <code>" . htmlspecialchars($viewTable) . "</code></h2>";
                        
                    $result = $conn->query("SELECT * FROM `" . $conn->real_escape_string($viewTable) . "` LIMIT 10");
                    if ($result && $result->num_rows > 0) {
                        echo "<table><thead><tr>";
                        // Заголовки колонок
                        $fields = $result->fetch_fields();
                        foreach ($fields as $field) {
                            echo "<th>" . htmlspecialchars($field->name) . "</th>";
                        }
                        echo "</tr></thead><tbody>";
                            
                        // Данные
                        $result->data_seek(0);
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            foreach ($row as $value) {
                                $displayValue = $value === null ? '<em style="color:#94a3b8">NULL</em>' : htmlspecialchars(mb_strimwidth($value, 0, 50, '...'));
                                echo "<td>$displayValue</td>";
                            }
                            echo "</tr>";
                        }
                        echo "</tbody></table>";
                        echo "<p style='color:#64748b;font-size:0.9rem;margin-top:10px;'>Показано первые 10 записей</p>";
                    } else {
                        echo "<p style='color:#64748b;'>Таблица пуста</p>";
                    }
                }
            }
            ?>
                
        </div>
        
        <div class="footer">
            <small>
                <?php echo date('Y-m-d H:i:s'); ?> | 
                MySQLi: <?php echo $conn->host_info; ?> | 
                <a href="?" style="color:#667eea;text-decoration:none;">Обновить</a>
            </small>
        </div>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>