<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin/admin_login.php');
    exit();
}

require_once __DIR__ . '/../db.php';
$embedded = isset($_GET['embedded']) && $_GET['embedded'] === '1';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Your form session expired. Reload the page and try again.';
        $messageType = 'error';
    } elseif (($_POST['action'] ?? '') === 'update_category') {
        $deputyId = filter_var($_POST['deputy_id'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$deputyId || $deputyId < 1 || !$categoryId || $categoryId < 1) {
            $message = 'Choose a valid deputy and category.';
            $messageType = 'error';
        } else {
            try {
                $categoryCheck = $pdo->prepare('SELECT id FROM class_categories WHERE id = ? LIMIT 1');
                $categoryCheck->execute([$categoryId]);
                if (!$categoryCheck->fetchColumn()) {
                    $message = 'The selected class category is no longer available.';
                    $messageType = 'error';
                } else {
                    $update = $pdo->prepare('UPDATE deputies SET category_id = ? WHERE id = ?');
                    $update->execute([$categoryId, $deputyId]);
                    if ($update->rowCount() > 0) {
                        $message = 'Deputy category updated.';
                        $messageType = 'success';
                    } else {
                        $check = $pdo->prepare('SELECT id FROM deputies WHERE id = ? AND category_id = ?');
                        $check->execute([$deputyId, $categoryId]);
                        if ($check->fetchColumn()) {
                            $message = 'Deputy already has this category assigned.';
                            $messageType = 'success';
                        } else {
                            $message = 'Deputy account was not found.';
                            $messageType = 'error';
                        }
                    }
                }
            } catch (PDOException $e) {
                error_log('Deputy category update failed: ' . $e->getMessage());
                $message = 'Unable to update the deputy category.';
                $messageType = 'error';
            }
        }
    } elseif ($fullName === '' || $username === '' || $password === '' || !$categoryId || $categoryId < 1) {
        $message = 'Please complete all fields and choose a class category.';
        $messageType = 'error';
    } elseif (strlen($username) > 100 || strlen($fullName) > 150) {
        $message = 'Name or username is too long.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Use a password with at least 8 characters.';
        $messageType = 'error';
    } elseif (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please choose a profile image to upload.';
        $messageType = 'error';
    } else {
        $image = $_FILES['profile_image'];
        $allowedTypes = [
            'image/jpeg' => '.jpg',
            'image/png' => '.png',
            'image/webp' => '.webp',
        ];
        $imageInfo = @getimagesize($image['tmp_name']);
        $mimeType = '';
        if (is_uploaded_file($image['tmp_name'])) {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($image['tmp_name']) ?: '';
        }

        if ($image['size'] > 3 * 1024 * 1024 || !isset($allowedTypes[$mimeType]) || $imageInfo === false) {
            $message = 'Use a valid JPG, PNG, or WebP image up to 3 MB.';
            $messageType = 'error';
        } else {
            $savedImage = null;
            $uploadDirectory = __DIR__ . '/../uploads/deputies';
            $categoryCheck = $pdo->prepare('SELECT id FROM class_categories WHERE id = ? LIMIT 1');
            $categoryCheck->execute([$categoryId]);
            $categoryExists = (bool) $categoryCheck->fetchColumn();

            if (!$categoryExists) {
                $message = 'The selected class category is no longer available.';
                $messageType = 'error';
            } elseif (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                $message = 'Unable to prepare profile image storage.';
                $messageType = 'error';
            } else {
                $imageFileName = bin2hex(random_bytes(16)) . $allowedTypes[$mimeType];
                $imagePath = $uploadDirectory . DIRECTORY_SEPARATOR . $imageFileName;
                $imageRelativePath = '../uploads/deputies/' . $imageFileName;

                if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
                    $message = 'Unable to save the profile image.';
                    $messageType = 'error';
                } else {
                    $savedImage = $imagePath;
                }
            }

            if ($message === '' && $savedImage !== null) {
        try {
            $adminCheck = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $adminCheck->execute([$username]);
            $deputyCheck = $pdo->prepare('SELECT id FROM deputies WHERE username = ? LIMIT 1');
            $deputyCheck->execute([$username]);

            if ($adminCheck->fetchColumn() || $deputyCheck->fetchColumn()) {
                $message = 'That username is already in use.';
                $messageType = 'error';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO deputies (full_name, username, password, category_id, profile_image) VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $fullName,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $categoryId,
                    $imageRelativePath,
                ]);
                $message = 'Deputy account created. They can now sign in to the analytics dashboard.';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            if (is_file($savedImage)) {
                unlink($savedImage);
            }
            error_log('Deputy account creation failed: ' . $e->getMessage());
            $message = 'Unable to create the account. Please try again or contact the administrator.';
            $messageType = 'error';
        }
            if ($messageType === 'error' && is_file($savedImage)) {
                unlink($savedImage);
            }
            }
        }
    }
}

try {
    $categories = $pdo->query('SELECT id, category_name FROM class_categories ORDER BY category_name')->fetchAll();
    $deputies = $pdo->query(
        'SELECT d.id, d.full_name, d.username, d.profile_image, d.category_id, d.created_at, cc.category_name
         FROM deputies d
         LEFT JOIN class_categories cc ON cc.id = d.category_id
         ORDER BY d.created_at DESC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Deputy account list could not be loaded: ' . $e->getMessage());
    $deputies = [];
    $categories = [];
    if ($message === '') {
        $message = 'Deputy account storage is not ready. Apply deputy_schema.sql to the school database.';
        $messageType = 'error';
    }
}

$adminName = htmlspecialchars((string) ($_SESSION['admin_name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Deputy Accounts | Kivuhills Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;color:#17233f;font-family:"Plus Jakarta Sans",sans-serif;background:radial-gradient(ellipse at 92% 4%,rgba(166,186,255,.28),transparent 34rem),radial-gradient(ellipse at 2% 92%,rgba(161,220,247,.22),transparent 35rem),#edf3fb}
        main{max-width:1200px;margin:0 auto;padding:20px}
        .top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 14px;padding:14px 18px;border:1px solid rgba(255,255,255,.6);border-radius:20px;background:rgba(255,255,255,.36);backdrop-filter:blur(20px)}
        a{color:#176bc4;text-decoration:none;font-weight:700}
        .content-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);align-items:start;gap:14px}
        .panel{min-width:0;background:rgba(255,255,255,.34);border:1px solid rgba(255,255,255,.62);backdrop-filter:blur(20px);border-radius:22px;padding:18px;box-shadow:0 16px 38px rgba(15,23,42,.1)}
        h1{font-size:21px;line-height:1.2;margin:0 0 4px;font-weight:800;letter-spacing:-.4px}h2{font-size:16px;margin:0 0 5px;font-weight:800;letter-spacing:-.2px}.muted{color:#64748b;font-size:11px;line-height:1.5}
        form.create-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}
        label{font-size:11px;font-weight:700;color:#475569;min-width:0}
        input,select{display:block;width:100%;min-width:0;min-height:40px;margin-top:5px;padding:8px 10px;border:1px solid rgba(153,174,211,.48);border-radius:11px;font:inherit;font-size:12px;background:rgba(255,255,255,.7);color:#17233f}
        input[type=file]{padding:7px;font-size:10px}
        button{grid-column:1/-1;background:linear-gradient(115deg,#2874e8,#7757db);color:#fff;border:0;border-radius:11px;padding:10px 12px;font:inherit;font-size:12px;font-weight:800;cursor:pointer;box-shadow:0 7px 18px rgba(74,99,212,.2)}
        button:hover{filter:brightness(1.05);transform:translateY(-1px)}
        form.category-form{display:flex;align-items:center;gap:6px;margin:0}
        form.category-form select{min-width:0;min-height:34px;margin:0;padding:6px;font-size:10px}
        form.category-form button{grid-column:auto;min-height:34px;padding:6px 9px;font-size:10px}
        .table-wrap{overflow:auto;max-height:430px}
        .message{padding:9px 11px;border-radius:10px;margin:10px 0 0;font-size:11px}
        .success{background:rgba(220,252,231,.78);color:#166534}.error{background:rgba(254,226,226,.82);color:#991b1b}
        .deputy-list{display:grid;gap:8px;margin-top:14px}
        .deputy-row{display:grid;grid-template-columns:34px minmax(80px,1fr) minmax(100px,1.2fr);align-items:center;gap:9px;padding:9px;border:1px solid rgba(255,255,255,.65);border-radius:14px;background:rgba(255,255,255,.34)}
        .deputy-row img{width:34px;height:34px;border-radius:50%;object-fit:cover}
        .deputy-avatar{width:34px;height:34px;display:grid;place-items:center;border-radius:50%;background:linear-gradient(135deg,#4388f2,#7564e6);color:#fff;font-size:13px;font-weight:800}
        .deputy-name{font-size:11px;font-weight:800;color:#17233f;overflow-wrap:anywhere}
        .deputy-meta{font-size:9px;color:#71809b;margin-top:2px}
        .empty-state{margin:12px 0 0;padding:14px;border:1px dashed rgba(125,149,190,.45);border-radius:13px;color:#64748b;font-size:11px;text-align:center;background:rgba(255,255,255,.2)}
        body.embedded{min-height:0;background:transparent}
        body.embedded main{max-width:none;padding:6px}
        body.embedded .top{margin:0 0 12px;padding:10px 14px}
        @media(max-width:780px){main{padding:14px}.content-grid{grid-template-columns:1fr}.panel{padding:16px}.table-wrap{max-height:none}}
        @media(max-width:440px){main{padding:8px}.top{align-items:flex-start}.content-grid{gap:10px}form.create-form{grid-template-columns:1fr}.deputy-row{grid-template-columns:34px minmax(0,1fr)}.category-form{grid-column:1/-1}}
    </style>
</head>
<body class="<?= $embedded ? 'embedded' : '' ?>">
<main>
    <div class="top">
        <div>
            <h1>Deputy accounts</h1>
            <div class="muted">Signed in as <?= $adminName ?> · Deputies can view analytics and manage teacher assignments within their assigned category.</div>
        </div>
        <?php if (!$embedded): ?><a href="../admin/dashboard.php">← Admin dashboard</a><?php endif; ?>
    </div>
    <div class="content-grid">
    <section class="panel">
        <h2>Create a deputy account</h2>
        <?php if ($message !== ''): ?>
            <div class="message <?= $messageType === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form class="create-form" method="post" enctype="multipart/form-data" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="create">
            <label>Full name<input name="full_name" maxlength="150" required></label>
            <label>Username<input name="username" maxlength="100" required autocomplete="off"></label>
            <label>Password (at least 8 characters)<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label>Assigned category
                <select name="category_id" required>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Profile image (JPG, PNG, or WebP; max 3 MB)
                <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <div class="muted" style="align-self:center">Dashboard access and teacher assignment changes are restricted to the assigned category.</div>
            <button type="submit">Create deputy account</button>
        </form>
    </section>
    <section class="panel">
        <h2>Existing deputies <span class="muted">(<?= count($deputies) ?>)</span></h2>
        <?php if (!$deputies): ?>
            <p class="empty-state">No deputy accounts have been created yet.</p>
        <?php else: ?>
            <div class="deputy-list">
                <?php foreach ($deputies as $deputy): ?>
                    <article class="deputy-row">
                        <?php if (!empty($deputy['profile_image'])): ?>
                            <?php
                                $imagePath = (string) $deputy['profile_image'];
                                $imageUrl = strpos($imagePath, '../') === 0 ? $imagePath : '../' . ltrim($imagePath, '/');
                            ?>
                            <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <?php else: ?>
                            <span class="deputy-avatar"><?= htmlspecialchars(strtoupper(substr($deputy['full_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <div>
                            <div class="deputy-name"><?= htmlspecialchars($deputy['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="deputy-meta"><?= htmlspecialchars($deputy['username'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($deputy['category_name'] ?? 'Not assigned', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <form class="category-form" method="post">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="update_category">
                                <input type="hidden" name="deputy_id" value="<?= (int) $deputy['id'] ?>">
                                <select name="category_id" required aria-label="Category for <?= htmlspecialchars($deputy['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= (int) $category['id'] ?>" <?= (int) $deputy['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Save</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    </div>
</main>
<?php if ($embedded): ?>
<script>
    const sendAccountPageHeight = () => {
        parent.postMessage({
            type: 'deputy-account-height',
            height: document.documentElement.scrollHeight
        }, window.location.origin);
    };
    window.addEventListener('load', sendAccountPageHeight);
    if ('ResizeObserver' in window) {
        new ResizeObserver(sendAccountPageHeight).observe(document.body);
    }
</script>
<?php endif; ?>
</body>
</html>
