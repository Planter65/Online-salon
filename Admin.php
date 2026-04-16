<?php
session_start();
require_once 'Config.php';

// Подключение к БД
$conn = connectToDatabase();

try {
    // --- СТАТИСТИКА ДЛЯ ДАШБОРДА ---
    
    // Всего пользователей
    $result = $conn->query("SELECT COUNT(*) as count FROM Users");
    $totalUsers = $result->fetch_assoc()['count'];

    // Всего курсов
    $result = $conn->query("SELECT COUNT(*) as count FROM Courses");
    $totalCourses = $result->fetch_assoc()['count'];

    // Всего уроков
    $result = $conn->query("SELECT COUNT(*) as count FROM Lessons");
    $totalLessons = $result->fetch_assoc()['count'];

    // Всего тестов
    $result = $conn->query("SELECT COUNT(*) as count FROM Tests");
    $totalTests = $result->fetch_assoc()['count'];

    // Всего сертификатов
    $result = $conn->query("SELECT COUNT(*) as count FROM Certificates");
    $totalCerts = $result->fetch_assoc()['count'];

    // Общий доход (сумма цен всех курсов)
    $result = $conn->query("SELECT SUM(price) as revenue FROM Courses");
    $totalRevenue = $result->fetch_assoc()['revenue'] ?? 0;

    // --- ДАННЫЕ ДЛЯ ТАБЛИЦ ---

    // Пользователи
    $users = $conn->query("SELECT * FROM Users ORDER BY user_id DESC")->fetch_all(MYSQLI_ASSOC);

    // Курсы
    $courses = $conn->query("SELECT * FROM Courses ORDER BY course_id DESC")->fetch_all(MYSQLI_ASSOC);

    // Уроки (с названием курса)
    $lessons = $conn->query("
        SELECT l.*, c.title as course_title 
        FROM Lessons l 
        JOIN Courses c ON l.course_id = c.course_id 
        ORDER BY l.lesson_id DESC
    ")->fetch_all(MYSQLI_ASSOC);

    // Тесты (с названием урока)
    $tests = $conn->query("
        SELECT t.*, l.title as lesson_title 
        FROM Tests t 
        JOIN Lessons l ON t.lesson_id = l.lesson_id 
        ORDER BY t.test_id DESC
    ")->fetch_all(MYSQLI_ASSOC);

    // Сертификаты (с именами пользователя и названием курса)
    $certs = $conn->query("
        SELECT cert.*, u.full_name as user_name, c.title as course_title 
        FROM Certificates cert 
        JOIN Users u ON cert.user_id = u.user_id 
        JOIN Courses c ON cert.course_id = c.course_id 
        ORDER BY cert.certificate_id DESC
    ")->fetch_all(MYSQLI_ASSOC);

} catch (Exception $e) {
    $error = "Ошибка получения данных: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OnlineCourses - Админ-панель</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Стили остаются прежними для единообразия */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fa; color: #2c3e50; }
        .navbar { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .nav-brand { font-size: 24px; font-weight: bold; color: white; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        .nav-menu { display: flex; flex-wrap: wrap; gap: 10px; }
        .nav-item { color: white; text-decoration: none; padding: 10px 20px; border-radius: 8px; transition: all 0.3s; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); cursor: pointer; border: none; font-size: 14px; }
        .nav-item:hover { background: rgba(255,255,255,0.2); transform: translateY(-2px); }
        .nav-item.active { background: white; color: #11998e; font-weight: 600; }
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        .section { display: none; animation: fadeIn 0.4s; }
        .section.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 32px; color: #2c3e50; margin-bottom: 10px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 20px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.12); }
        .stat-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .stat-icon.blue { background: #e3f2fd; color: #2196f3; }
        .stat-icon.green { background: #e8f5e9; color: #4caf50; }
        .stat-icon.purple { background: #f3e5f5; color: #9c27b0; }
        .stat-icon.orange { background: #fff3e0; color: #ff9800; }
        .stat-icon.teal { background: #e0f2f1; color: #009688; }
        .stat-content h3 { font-size: 32px; color: #2c3e50; margin-bottom: 5px; }
        .stat-content p { color: #7f8c8d; font-size: 14px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 30px; }
        .card-header { padding: 20px 25px; border-bottom: 1px solid #ecf0f1; }
        .card-header h2 { font-size: 20px; color: #2c3e50; }
        .card-body { padding: 25px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        .data-table th { background: #f8f9fa; font-weight: 600; color: #7f8c8d; font-size: 13px; text-transform: uppercase; }
        .data-table tbody tr:hover { background: #f8f9fa; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; display: inline-block; }
        .badge-success { background: #d4edda; color: #155724; }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #ffebee; color: #c62828; border-left: 4px solid #f44336; }
        .footer { background: #2c3e50; color: white; text-align: center; padding: 20px; margin-top: 50px; }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-brand">
            <i class="fas fa-graduation-cap"></i> OnlineCourses
        </div>
        <div class="nav-menu">
            <button class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-pie"></i> Дашборд
            </button>
            <button class="nav-item" onclick="showSection('users')">
                <i class="fas fa-users"></i> Пользователи
            </button>
            <button class="nav-item" onclick="showSection('courses')">
                <i class="fas fa-book"></i> Курсы
            </button>
            <button class="nav-item" onclick="showSection('lessons')">
                <i class="fas fa-video"></i> Уроки
            </button>
            <button class="nav-item" onclick="showSection('tests')">
                <i class="fas fa-clipboard-check"></i> Тесты
            </button>
            <button class="nav-item" onclick="showSection('certificates')">
                <i class="fas fa-award"></i> Сертификаты
            </button>
        </div>
    </nav>

    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- ДАШБОРД -->
        <section id="dashboard" class="section active">
            <div class="page-header"><h1>Панель управления</h1></div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-content"><h3><?= $totalUsers ?></h3><p>Пользователей</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-book"></i></div>
                    <div class="stat-content"><h3><?= $totalCourses ?></h3><p>Курсов</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-video"></i></div>
                    <div class="stat-content"><h3><?= $totalLessons ?></h3><p>Уроков</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-clipboard-check"></i></div>
                    <div class="stat-content"><h3><?= $totalTests ?></h3><p>Тестов</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon teal"><i class="fas fa-award"></i></div>
                    <div class="stat-content"><h3><?= $totalCerts ?></h3><p>Сертификатов</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-ruble-sign"></i></div>
                    <div class="stat-content"><h3><?= number_format($totalRevenue, 0, '.', ' ') ?> ₽</h3><p>Стоимость курсов</p></div>
                </div>
            </div>
        </section>

        <!-- ПОЛЬЗОВАТЕЛИ -->
        <section id="users" class="section">
            <div class="page-header"><h1>Пользователи</h1></div>
            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Дата регистрации</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= $u['user_id'] ?></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= $u['registered_at'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- КУРСЫ -->
        <section id="courses" class="section">
            <div class="page-header"><h1>Курсы</h1></div>
            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Название</th><th>Категория</th><th>Цена</th></tr></thead>
                        <tbody>
                            <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><?= $c['course_id'] ?></td>
                                <td><?= htmlspecialchars($c['title']) ?></td>
                                <td><?= htmlspecialchars($c['category'] ?? '-') ?></td>
                                <td><?= $c['price'] ?> ₽</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- УРОКИ -->
        <section id="lessons" class="section">
            <div class="page-header"><h1>Уроки</h1></div>
            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Курс</th><th>Название урока</th><th>Длительность (мин)</th></tr></thead>
                        <tbody>
                            <?php foreach ($lessons as $l): ?>
                            <tr>
                                <td><?= $l['lesson_id'] ?></td>
                                <td><?= htmlspecialchars($l['course_title']) ?></td>
                                <td><?= htmlspecialchars($l['title']) ?></td>
                                <td><?= $l['duration_minutes'] ?> мин</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ТЕСТЫ -->
        <section id="tests" class="section">
            <div class="page-header"><h1>Тесты</h1></div>
            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Урок</th><th>Название теста</th><th>Проходной балл</th></tr></thead>
                        <tbody>
                            <?php foreach ($tests as $t): ?>
                            <tr>
                                <td><?= $t['test_id'] ?></td>
                                <td><?= htmlspecialchars($t['lesson_title']) ?></td>
                                <td><?= htmlspecialchars($t['title']) ?></td>
                                <td><?= $t['passing_score'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- СЕРТИФИКАТЫ -->
        <section id="certificates" class="section">
            <div class="page-header"><h1>Сертификаты</h1></div>
            <div class="card">
                <div class="card-body">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Код</th><th>Курс</th><th>Кому выдан</th><th>Дата</th></tr></thead>
                        <tbody>
                            <?php foreach ($certs as $cert): ?>
                            <tr>
                                <td><?= $cert['certificate_id'] ?></td>
                                <td><span class="badge badge-success"><?= htmlspecialchars($cert['unique_code']) ?></span></td>
                                <td><?= htmlspecialchars($cert['course_title']) ?></td>
                                <td><?= htmlspecialchars($cert['user_name']) ?></td>
                                <td><?= $cert['issue_date'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <footer class="footer">Версия 1.0.3 | Admin</footer>

    <script>
        function showSection(id) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>
<?php
if (isset($conn)) $conn->close();
?>