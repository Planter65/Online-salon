<?php
session_start();

// Переменная для ошибок
$error = '';

// Обработка формы входа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // === ЛОГИКА ВХОДА ===
    if ($_POST['action'] === 'login') {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);

        // ПРОВЕРКА БЕЗ БД (Хардкод)
        if ($username === 'admin' && $password === 'admin') {
            $_SESSION['is_logged_in'] = true;
            $_SESSION['username'] = 'admin';
            header('Location: Admin.php');
            exit();
        } else {
            $error = 'Неверный логин или пароль (попробуйте: admin / admin)';
        }
    }

    // === ЛОГИКА РЕГИСТРАЦИИ (Заглушка) ===
    if ($_POST['action'] === 'register') {
        // Здесь в будущем будет код для добавления в БД
        // Пока просто перенаправим на вход
        $success_msg = 'Регистрация успешна! Теперь войдите в систему.';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OnlineCourses - Вход</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        
        body {
            background: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .auth-container {
            background: white;
            width: 400px;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #11998e;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .logo i { color: #38ef7d; }

        .subtitle { color: #7f8c8d; margin-bottom: 30px; font-size: 14px; }

        /* Переключатель вкладок */
        .tabs { display: flex; margin-bottom: 25px; background: #f8f9fa; border-radius: 8px; padding: 5px; }
        .tab {
            flex: 1;
            padding: 10px;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 500;
            color: #7f8c8d;
            transition: 0.3s;
        }
        .tab.active { background: white; color: #11998e; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }

        /* Форма */
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; color: #2c3e50; font-weight: 500; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.3s;
        }
        .form-group input:focus { outline: none; border-color: #38ef7d; }

        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3); }

        .error-msg {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }
        .success-msg {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }

        .hidden { display: none; }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i> OnlineCourses
        </div>
        <div class="subtitle">Панель управления учебным процессом</div>

        <!-- Сообщения -->
        <div id="error-box" class="error-msg"><?= $error ?></div>
        <div id="success-box" class="success-msg"><?= isset($success_msg) ? $success_msg : '' ?></div>

        <!-- Вкладки -->
        <div class="tabs">
            <div class="tab active" onclick="switchTab('login')">Вход</div>
            <div class="tab" onclick="switchTab('register')">Регистрация</div>
        </div>

        <!-- Форма Входа -->
        <form id="login-form" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Логин</label>
                <input type="text" name="username" placeholder="Введите логин" required>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" placeholder="Введите пароль" required>
            </div>
            <button type="submit" class="btn">Войти в систему</button>
        </form>

        <!-- Форма Регистрации -->
        <form id="register-form" class="hidden" method="POST">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label>Имя</label>
                <input type="text" name="fullname" placeholder="Ваше полное имя">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Ваш email">
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="reg_password" placeholder="Придумайте пароль">
            </div>
            <button type="submit" class="btn" style="background: linear-gradient(135deg, #4CAF50 0%, #81C784 100%);">Зарегистрироваться</button>
        </form>
    </div>

    <script>
        // Если есть ошибка, показываем блок
        <?php if($error): ?>
            document.getElementById('error-box').style.display = 'block';
        <?php endif; ?>
        
        <?php if(isset($success_msg)): ?>
            document.getElementById('success-box').style.display = 'block';
            setTimeout(() => switchTab('login'), 2000);
        <?php endif; ?>

        function switchTab(tab) {
            const loginForm = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            const tabs = document.querySelectorAll('.tab');
            
            if (tab === 'login') {
                loginForm.classList.remove('hidden');
                registerForm.classList.add('hidden');
                tabs[0].classList.add('active');
                tabs[1].classList.remove('active');
            } else {
                loginForm.classList.add('hidden');
                registerForm.classList.remove('hidden');
                tabs[0].classList.remove('active');
                tabs[1].classList.add('active');
            }
            // Скрываем ошибки при переключении
            document.getElementById('error-box').style.display = 'none';
        }
    </script>
</body>
</html>