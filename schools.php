<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: Final.php');
    exit;
}

$current_user = $_SESSION['user'];
$is_admin     = ($current_user === 'admin');

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: Final.php');
    exit;
}

// ── Database Connection ───────────────────────────────────────────────────────
$host   = 'localhost';
$dbname = 'usjr';
$dbuser = 'root';
$dbpass = '';  // add your MySQL password if needed

// If your database name is different (SQLSTATE[HY000] [1049] Unknown database),
// update $dbname to match what exists in your MySQL server.
// Example: $dbname = 'your_actual_db_name';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('<div style="padding:30px;font-family:sans-serif;color:#c0392b;">
        <h2>Database Connection Failed</h2>
        <p>' . htmlspecialchars($e->getMessage()) . '</p>
        <p>Open schools.php and update $dbuser / $dbpass at the top.</p>
    </div>');
}

// ── Routing ───────────────────────────────────────────────────────────────────
$action  = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors  = [];
$success = '';

function p($k, $fb = '') { return $_POST[$k] ?? $fb; }

// ── CREATE ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && p('form_action') === 'create') {
    $collid        = (int)trim(p('collid'));
    $collfullname  = trim(p('collfullname'));
    $collshortname = trim(p('collshortname'));

    if (!$collid)        $errors['collid']        = 'School ID entry cannot be empty';
    if (!$collfullname)  $errors['collfullname']  = 'School Full Name entry cannot be empty';
    if (!$collshortname) $errors['collshortname'] = 'School Short Name entry cannot be empty';

    if (empty($errors['collid'])) {
        $chk = $pdo->prepare("SELECT collid FROM colleges WHERE collid = ?");
        $chk->execute([$collid]);
        if ($chk->fetch()) $errors['collid'] = 'School ID already exists';
    }

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO colleges (collid, collfullname, collshortname) VALUES (?, ?, ?)")
            ->execute([$collid, $collfullname, $collshortname]);
        $success = 'School entry saved successfully!';
        $action  = 'list';
    } else {
        $action = 'create';
    }
}

// ── UPDATE ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && p('form_action') === 'update') {
    $upd_id        = (int)p('edit_id');
    $collid        = (int)trim(p('collid'));
    $collfullname  = trim(p('collfullname'));
    $collshortname = trim(p('collshortname'));

    if (!$collid)        $errors['collid']        = 'School ID entry cannot be empty';
    if (!$collfullname)  $errors['collfullname']  = 'School Full Name entry cannot be empty';
    if (!$collshortname) $errors['collshortname'] = 'School Short Name entry cannot be empty';

    if (empty($errors)) {
        $pdo->prepare("UPDATE colleges SET collid=?, collfullname=?, collshortname=? WHERE collid=?")
            ->execute([$collid, $collfullname, $collshortname, $upd_id]);
        $success = 'School entry updated successfully!';
        $action  = 'list';
    } else {
        $action  = 'edit';
        $edit_id = $upd_id;
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($action === 'delete' && $edit_id > 0) {
    try {
        $pdo->prepare("DELETE FROM colleges WHERE collid = ?")->execute([$edit_id]);
        $success = 'School entry deleted successfully!';
    } catch (PDOException $e) {
        $success = '';
        $del_error = 'Cannot delete: this school has linked departments or students.';
    }
    $action = 'list';
}

// ── FETCH LIST ────────────────────────────────────────────────────────────────
$schools = [];
if ($action === 'list') {
    $schools = $pdo->query("SELECT * FROM colleges ORDER BY collid")->fetchAll();
}

// ── FETCH SINGLE for edit ─────────────────────────────────────────────────────
$edit_school = null;
if ($action === 'edit' && $edit_id > 0) {
    $st = $pdo->prepare("SELECT * FROM colleges WHERE collid = ?");
    $st->execute([$edit_id]);
    $edit_school = $st->fetch();
    if (!$edit_school) $action = 'list';
}

// ── Nav ───────────────────────────────────────────────────────────────────────
$nav_links = [
    ['key' => 'home',        'label' => 'Home',        'href' => 'dashboard.php'],
    ['key' => 'schools',     'label' => 'Schools',     'href' => 'schools.php'],
    ['key' => 'departments', 'label' => 'Departments', 'href' => 'departments.php'],
    ['key' => 'programs',    'label' => 'Programs',    'href' => 'programs.php'],
    ['key' => 'students',    'label' => 'Students',    'href' => 'students.php'],
];
if ($is_admin) $nav_links[] = ['key' => 'users', 'label' => 'Users', 'href' => 'users.php'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schools — USJ-R SMS v1.01</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="schools.css">
    <link rel="stylesheet" href="students.css">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<!-- TOPBAR -->
<nav class="topbar">
    <div class="topbar-brand">USJ-R School Management System <span class="version">v1.01</span></div>
    <div class="topbar-right">
        <span class="topbar-user">You are logged in as: <strong><?= htmlspecialchars($current_user) ?></strong></span>
        <span class="user-avatar">👤</span>
        <a href="?logout=1" class="btn-topbar-logout">Logout</a>
    </div>
</nav>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <?php foreach ($nav_links as $link): ?>
        <a href="<?= $link['href'] ?>" class="sidebar-link <?= $link['key'] === 'schools' ? 'active' : '' ?>">
            <?= $link['label'] ?>
        </a>
        <?php endforeach; ?>
    </aside>

    <main class="main">

        <?php if (!empty($success)): ?>
        <div class="alert-success">✔ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($del_error)): ?>
        <div class="alert-error-bar">✖ <?= htmlspecialchars($del_error) ?></div>
        <?php endif; ?>

        <!-- ═══════════════ LIST ═══════════════ -->
        <?php if ($action === 'list'): ?>

        <div class="page-header">
            <h2 class="page-title">School List</h2>
            <a href="?action=create" class="btn-create">● Create School Entry</a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>School ID</th>
                        <th>School Full Name</th>
                        <th>School Short Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($schools)): ?>
                    <tr><td colspan="4" class="empty-row">No schools yet. Click "Create School Entry" to add one.</td></tr>
                    <?php else: foreach ($schools as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['collid']) ?></td>
                        <td><?= htmlspecialchars($s['collfullname']) ?></td>
                        <td><?= htmlspecialchars($s['collshortname']) ?></td>
                        <td class="actions-cell">
                            <a href="?action=edit&id=<?= $s['collid'] ?>" class="btn-update">✎ Update</a>
                            <a href="?action=delete&id=<?= $s['collid'] ?>" class="btn-delete"
                               onclick="return confirm('Delete <?= htmlspecialchars($s['collfullname'], ENT_QUOTES) ?>?')">
                               🗑 Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <p class="table-count">Total of: <?= count($schools) ?> school(s) in the database</p>

        <!-- ═══════════════ CREATE ═══════════════ -->
        <?php elseif ($action === 'create'): ?>

        <h2 class="page-title">School Create</h2>

        <form method="POST" action="schools.php" class="entry-form" autocomplete="off">
            <input type="hidden" name="form_action" value="create">

            <div class="form-row">
                <label>School ID:</label>
                <div class="input-wrap">
                    <input type="number" name="collid"
                           value="<?= htmlspecialchars(p('collid')) ?>"
                           class="<?= isset($errors['collid']) ? 'is-error' : '' ?>">
                </div>
                <?php if (isset($errors['collid'])): ?>
                <span class="field-error"><?= $errors['collid'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label>School Full Name:</label>
                <div class="input-wrap">
                    <input type="text" name="collfullname"
                           value="<?= htmlspecialchars(p('collfullname')) ?>"
                           class="<?= isset($errors['collfullname']) ? 'is-error' : '' ?>"
                           id="fFullName" autocomplete="off"
                           oninput="filterSuggest(this.value,'fullNameDrop')"
                           onfocus="filterSuggest(this.value,'fullNameDrop')"
                           onblur="hideSuggest('fullNameDrop')">
                    <!-- Suggestion dropdown based on existing schools -->
                    <ul class="suggest-drop" id="fullNameDrop">
                        <?php
                        $existing = $pdo->query("SELECT collfullname FROM colleges ORDER BY collfullname")->fetchAll();
                        foreach ($existing as $ex):
                        ?>
                        <li onmousedown="pickSuggest('fFullName','fullNameDrop','<?= htmlspecialchars($ex['collfullname'], ENT_QUOTES) ?>')"><?= htmlspecialchars($ex['collfullname']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php if (isset($errors['collfullname'])): ?>
                <span class="field-error"><?= $errors['collfullname'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label>School Short Name:</label>
                <div class="input-wrap">
                    <input type="text" name="collshortname"
                           value="<?= htmlspecialchars(p('collshortname')) ?>"
                           class="<?= isset($errors['collshortname']) ? 'is-error' : '' ?>">
                </div>
                <?php if (isset($errors['collshortname'])): ?>
                <span class="field-error"><?= $errors['collshortname'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn-save">Save New School Entry</button>
                <button type="reset"  class="btn-reset">Reset Form</button>
                <a href="schools.php" class="btn-exit">Exit</a>
            </div>
        </form>

        <!-- ═══════════════ EDIT ═══════════════ -->
        <?php elseif ($action === 'edit' && $edit_school): ?>

        <h2 class="page-title">School Update</h2>

        <form method="POST" action="schools.php" class="entry-form" autocomplete="off">
            <input type="hidden" name="form_action" value="update">
            <input type="hidden" name="edit_id"     value="<?= $edit_school['collid'] ?>">

            <div class="form-row">
                <label>School ID:</label>
                <div class="input-wrap">
                    <input type="number" name="collid"
                           value="<?= htmlspecialchars(p('collid', $edit_school['collid'])) ?>"
                           class="<?= isset($errors['collid']) ? 'is-error' : '' ?>">
                </div>
                <?php if (isset($errors['collid'])): ?>
                <span class="field-error"><?= $errors['collid'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label>School Full Name:</label>
                <div class="input-wrap">
                    <input type="text" name="collfullname"
                           value="<?= htmlspecialchars(p('collfullname', $edit_school['collfullname'])) ?>"
                           class="<?= isset($errors['collfullname']) ? 'is-error' : '' ?>">
                </div>
                <?php if (isset($errors['collfullname'])): ?>
                <span class="field-error"><?= $errors['collfullname'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <label>School Short Name:</label>
                <div class="input-wrap">
                    <input type="text" name="collshortname"
                           value="<?= htmlspecialchars(p('collshortname', $edit_school['collshortname'])) ?>"
                           class="<?= isset($errors['collshortname']) ? 'is-error' : '' ?>">
                </div>
                <?php if (isset($errors['collshortname'])): ?>
                <span class="field-error"><?= $errors['collshortname'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn-save">Update School Entry</button>
                <a href="schools.php" class="btn-exit">Exit</a>
            </div>
        </form>

        <?php endif; ?>
    </main>
</div>

<footer class="footer">
    © <?= date('Y') ?> USJ-R School Management System v1.01 &mdash; University of San Jose-Recoletos
</footer>

<script>
function filterSuggest(val, dropId) {
    const drop  = document.getElementById(dropId);
    if (!drop) return;
    const items = drop.querySelectorAll('li');
    const q     = val.toLowerCase();
    let any = false;
    items.forEach(li => {
        const show = li.textContent.toLowerCase().includes(q);
        li.style.display = show ? '' : 'none';
        if (show) any = true;
    });
    drop.classList.toggle('open', any);
}
function hideSuggest(dropId) {
    setTimeout(() => document.getElementById(dropId)?.classList.remove('open'), 160);
}
function pickSuggest(inputId, dropId, val) {
    document.getElementById(inputId).value = val;
    document.getElementById(dropId).classList.remove('open');
}
</script>
</body>
</html>