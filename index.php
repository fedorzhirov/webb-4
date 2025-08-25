<?php
// Параметры подключения к базе данных
$host = 'localhost';
$dbname = 'u68548';
$username = 'u68548';
$password = '2617912';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Ошибка подключения: " . $e->getMessage();
    exit();
}

session_start();
$fields = ['name', 'phone', 'email', 'dob', 'gender', 'languages', 'bio', 'contract'];
$errors = [];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $languages = $_POST['languages'] ?? [];
    $bio = trim($_POST['bio'] ?? '');
    $contract = isset($_POST['contract']) ? '1' : '0';

    // Валидация
    if (empty($name) || !preg_match("/^[а-яА-ЯёЁa-zA-Z\s]+$/u", $name) || strlen($name) > 150) {
        $errors['name'] = 'ФИО должно содержать только буквы и пробелы, до 150 символов.';
    }
    if (empty($phone) || !preg_match("/^\+?[0-9]{1,15}$/", $phone)) {
        $errors['phone'] = 'Телефон должен содержать до 15 цифр и может начинаться с +.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный e-mail.';
    }
    if (empty($dob) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $dob)) {
        $errors['dob'] = 'Дата должна быть в формате ГГГГ-ММ-ДД.';
    }
    $allowed_genders = ['male', 'female'];
    if (!in_array($gender, $allowed_genders)) {
        $errors['gender'] = 'Укажите корректный пол.';
    }
    $allowed_languages = ["Pascal", "C", "C++", "JavaScript", "PHP", "Python", "Java", "Haskell", "Clojure", "Prolog", "Scala", "Go"];
    if (empty($languages) || array_diff($languages, $allowed_languages)) {
        $errors['languages'] = 'Выберите хотя бы один язык из списка.';
    }
    if (empty($bio)) {
        $errors['bio'] = 'Биография обязательна.';
    }
    if (!$contract) {
        $errors['contract'] = 'Необходимо согласиться с условиями.';
    }

    // Сохраняем значения в cookie
    foreach ($fields as $field) {
    setcookie("form_$field", is_array($$field) ? json_encode($$field) : $$field, time() + 60, "/");
    }

    if (!empty($errors)) {
        setcookie("form_errors", json_encode($errors), time() + 60, "/");
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Успешная отправка
    try {
        $stmt = $pdo->prepare("INSERT INTO applications (full_name, phone, email, birth_date, gender, biography, contract_agreed) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $email, $dob, $gender, $bio, $contract]);
        $application_id = $pdo->lastInsertId();

        $lang_stmt = $pdo->prepare("SELECT id FROM programming_languages WHERE name = ?");
        $insert_lang_stmt = $pdo->prepare("INSERT INTO applications_languages (application_id, language_id) VALUES (?, ?)");

        foreach ($languages as $lang) {
            $lang_stmt->execute([$lang]);
            $lang_id = $lang_stmt->fetchColumn();
            if ($lang_id) {
                $insert_lang_stmt->execute([$application_id, $lang_id]);
            }
        }

        // Очистка куков
        foreach ($fields as $field) {
            setcookie("form_$field", '', time() - 3600, "/");
        }
        setcookie("form_errors", '', time() - 3600, "/");
        $success = true;

    } catch (PDOException $e) {
        echo "Ошибка при записи в БД: " . $e->getMessage();
    }
}

// Получение ошибок и значений из cookies
$form_errors = isset($_COOKIE['form_errors']) ? json_decode($_COOKIE['form_errors'], true) : [];
$old = [];
foreach ($fields as $field) {
    $old[$field] = isset($_COOKIE["form_$field"])
        ? (in_array($field, ['languages']) ? json_decode($_COOKIE["form_$field"], true) : $_COOKIE["form_$field"])
        : '';
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Форма заявки</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 20px; }
        .form-container { background: white; padding: 20px; max-width: 600px; margin: auto; box-shadow: 0 0 10px #ccc; }
        label { font-weight: bold; display: block; margin-bottom: 5px; }
        input, textarea, select { width: 100%; padding: 8px; margin-bottom: 10px; }
        .error { color: red; font-size: 0.9em; }
        .submit-btn { background: green; color: white; padding: 10px; border: none; cursor: pointer; }
        .success { color: green; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="form-container">
    <h1>Форма заявки</h1>
    <?php if (!empty($success)): ?>
        <p class="success">Форма успешно отправлена и сохранена!</p>
    <?php endif; ?>
    <form action="" method="post">
        <label>ФИО</label>
        <input type="text" name="name" value="<?= htmlspecialchars($old['name']) ?>">
        <div class="error"><?= $form_errors['name'] ?? '' ?></div>

        <label>Телефон</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($old['phone']) ?>">
        <div class="error"><?= $form_errors['phone'] ?? '' ?></div>

        <label>E-mail</label>
        <input type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>">
        <div class="error"><?= $form_errors['email'] ?? '' ?></div>

        <label>Дата рождения</label>
        <input type="date" name="dob" value="<?= htmlspecialchars($old['dob']) ?>">
        <div class="error"><?= $form_errors['dob'] ?? '' ?></div>

        <label>Пол</label>
        <label>
        <input type="radio" name="gender" value="male" <?= $old['gender'] === 'male' ? 'checked' : '' ?>>
        Мужчина
        </label>
        <label>
        <input type="radio" name="gender" value="female" <?= $old['gender'] === 'female' ? 'checked' : '' ?>>
        Женщина
        </label>
        <div class="error"><?= $form_errors['gender'] ?? '' ?></div>
        <label>Любимые языки программирования</label>
        <select name="languages[]" multiple>
            <?php
            $langs = ["Pascal", "C", "C++", "JavaScript", "PHP", "Python", "Java", "Haskell", "Clojure", "Prolog", "Scala", "Go"];
            foreach ($langs as $lang) {
                $selected = is_array($old['languages']) && in_array($lang, $old['languages']) ? 'selected' : '';
                echo "<option value=\"$lang\" $selected>$lang</option>";
            }
            ?>
        </select>
        <div class="error"><?= $form_errors['languages'] ?? '' ?></div>


        <label>Биография</label>
        <textarea name="bio"><?= htmlspecialchars($old['bio']) ?></textarea>
        <div class="error"><?= $form_errors['bio'] ?? '' ?></div>

        <label><input type="checkbox" name="contract" value="1" <?= $old['contract'] === '1' ? 'checked' : '' ?>> С контрактом ознакомлен(а)</label>
        <div class="error"><?= $form_errors['contract'] ?? '' ?></div>

        <button type="submit" class="submit-btn">Сохранить</button>
    </form>
</div>
</body>
</html>