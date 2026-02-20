<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../includes/db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $category    = $_POST['category'] ?? '';
    $phone       = trim($_POST['phone'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $city        = $_POST['city'] ?? 'national';
    $barangay    = $_POST['barangay'] ?? 'all';

    if (empty($name) || empty($category) || empty($phone)) {
        $error = 'Name, category, and phone are required.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO hotlines (name, category, phone, description, city, barangay)
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $phone, $description, $city, $barangay ?: 'all']);
        $message = "Hotline \"" . htmlspecialchars($name) . "\" added successfully!";
    }
}

// Fetch all hotlines for the table
$stmt = $pdo->query("SELECT * FROM hotlines ORDER BY category, city");
$hotlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastLine Admin — Add Hotline</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap');

        :root {
            --red: #c92a2a; --red-dark: #a61e1e; --red-glow: rgba(201,42,42,0.25);
            --bg: #0d0d0d; --surface: #161616; --surface2: #1e1e1e;
            --border: rgba(255,255,255,0.08); --text: #f0f0f0; --muted: #888;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }
        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .navbar .brand { font-family:'Bebas Neue',sans-serif; font-size:1.6rem; letter-spacing:3px; color:var(--text); display:flex; align-items:center; gap:10px; }
        .navbar .brand i { color:var(--red); }
        .navbar .nav-right { display:flex; align-items:center; gap:16px; }
        .admin-chip { background:rgba(201,42,42,0.12); border:1px solid rgba(201,42,42,0.25); color:#ff8080; font-size:0.75rem; font-weight:600; letter-spacing:1px; text-transform:uppercase; padding:5px 12px; border-radius:20px; }
        .btn-logout { background:transparent; border:1px solid var(--border); color:var(--muted); padding:8px 16px; border-radius:8px; cursor:pointer; font-size:0.85rem; text-decoration:none; display:flex; align-items:center; gap:6px; transition:all 0.2s; }
        .btn-logout:hover { border-color:var(--red); color:#ff8080; }
        .page { max-width:1100px; margin:0 auto; padding:36px 24px; }
        .page-title { font-family:'Bebas Neue',sans-serif; font-size:1.8rem; letter-spacing:2px; margin-bottom:28px; display:flex; align-items:center; gap:10px; }
        .page-title i { color:var(--red); }

        .grid { display:grid; grid-template-columns:380px 1fr; gap:28px; align-items:start; }
        @media(max-width:900px){ .grid { grid-template-columns:1fr; } }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:28px; }
        .card h2 { font-size:1rem; font-weight:600; letter-spacing:0.5px; margin-bottom:22px; color:var(--text); display:flex; align-items:center; gap:8px; }
        .card h2 i { color:var(--red); }
        .field { margin-bottom:18px; }
        .field label { display:block; font-size:0.75rem; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:var(--muted); margin-bottom:7px; }
        .field input, .field select, .field textarea {
            width:100%; background:rgba(255,255,255,0.04); border:1px solid var(--border);
            border-radius:9px; padding:11px 14px; color:var(--text);
            font-family:'DM Sans',sans-serif; font-size:0.93rem; outline:none;
            transition:border-color 0.2s, box-shadow 0.2s;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color:var(--red); box-shadow:0 0 0 3px var(--red-glow);
            background:rgba(201,42,42,0.05);
        }
        .field select option { background:#1e1e1e; }
        .field textarea { resize:vertical; min-height:80px; }

        .btn-submit {
            width:100%; padding:13px; background:var(--red); color:white; border:none;
            border-radius:9px; font-family:'DM Sans',sans-serif; font-size:0.97rem; font-weight:600;
            cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;
            transition:background 0.2s, transform 0.15s, box-shadow 0.2s; margin-top:4px;
        }
        .btn-submit:hover { background:var(--red-dark); transform:translateY(-1px); box-shadow:0 6px 20px var(--red-glow); }
        .alert { padding:12px 16px; border-radius:9px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:0.88rem; }
        .alert-success { background:rgba(40,167,69,0.12); border:1px solid rgba(40,167,69,0.3); color:#6fcf97; }
        .alert-error   { background:rgba(201,42,42,0.1);  border:1px solid rgba(201,42,42,0.3);  color:#ff8080; }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:0.88rem; }
        th { padding:10px 14px; text-align:left; font-size:0.72rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); border-bottom:1px solid var(--border); white-space:nowrap; }
        td { padding:12px 14px; border-bottom:1px solid rgba(255,255,255,0.04); vertical-align:middle; }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:rgba(255,255,255,0.02); }

        .badge {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:0.72rem; font-weight:600; letter-spacing:0.5px; text-transform:capitalize;
        }
        .badge-police   { background:rgba(52,144,220,0.15); color:#74b9ff; }
        .badge-medical  { background:rgba(40,167,69,0.15);  color:#6fcf97; }
        .badge-fire     { background:rgba(253,126,20,0.15); color:#fda94f; }
        .badge-disaster { background:rgba(255,193,7,0.15);  color:#ffd43b; }

        .btn-delete {
            background:transparent; border:1px solid rgba(201,42,42,0.3); color:#ff8080;
            padding:5px 12px; border-radius:6px; cursor:pointer; font-size:0.8rem;
            transition:all 0.2s;
        }
        .btn-delete:hover { background:rgba(201,42,42,0.15); border-color:var(--red); }

        .empty-state { text-align:center; padding:40px; color:var(--muted); }
        .empty-state i { font-size:2.5rem; opacity:0.3; margin-bottom:12px; display:block; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="brand"><i class="fas fa-phone-volume"></i> FastLine</div>
    <div class="nav-right">
        <span class="admin-chip"><i class="fas fa-shield-alt"></i> <?php echo htmlspecialchars($_SESSION['admin']); ?></span>
        <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="page">
    <div class="page-title"><i class="fas fa-plus-circle"></i> Hotline Management</div>

    <div class="grid">
        <div class="card">
            <h2><i class="fas fa-plus"></i> Add New Hotline</h2>

            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="field">
                    <label>Hotline Name *</label>
                    <input type="text" name="name" placeholder="e.g. Mabalacat Police Station" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">Select category</option>
                        <?php foreach(['police','medical','fire','disaster'] as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo (($_POST['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($cat); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" placeholder="e.g. (045) 458-1234 or 911" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label>Description</label>
                    <textarea name="description" placeholder="Short description of this hotline"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                <div class="field">
                    <label>City</label>
                    <select name="city">
                        <option value="national">National</option>
                        <option value="mabalacat" <?php echo (($_POST['city'] ?? '') === 'mabalacat') ? 'selected' : ''; ?>>Mabalacat City</option>
                        <option value="angeles"   <?php echo (($_POST['city'] ?? '') === 'angeles')   ? 'selected' : ''; ?>>Angeles City</option>
                        <option value="san_fernando" <?php echo (($_POST['city'] ?? '') === 'san_fernando') ? 'selected' : ''; ?>>San Fernando</option>
                        <option value="mexico"    <?php echo (($_POST['city'] ?? '') === 'mexico')    ? 'selected' : ''; ?>>Mexico</option>
                    </select>
                </div>
                <div class="field">
                    <label>Barangay <span style="color:var(--muted);font-weight:400;">(optional)</span></label>
                    <input type="text" name="barangay" placeholder="Leave blank for city-wide" value="<?php echo htmlspecialchars($_POST['barangay'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-plus-circle"></i> Add Hotline
                </button>
            </form>
        </div>

        <div class="card">
            <h2><i class="fas fa-list"></i> All Hotlines (<?php echo count($hotlines); ?>)</h2>
            <?php if (empty($hotlines)): ?>
                <div class="empty-state">
                    <i class="fas fa-phone-slash"></i>
                    <p>No hotlines yet. Add one using the form.</p>
                </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Phone</th>
                            <th>City</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hotlines as $h): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($h['name']); ?></td>
                            <td><span class="badge badge-<?php echo $h['category']; ?>"><?php echo ucfirst($h['category']); ?></span></td>
                            <td><?php echo htmlspecialchars($h['phone']); ?></td>
                            <td><?php echo htmlspecialchars($h['city']); ?></td>
                            <td>
                                <form method="POST" action="delete_hotline.php" onsubmit="return confirm('Delete this hotline?')">
                                    <input type="hidden" name="id" value="<?php echo $h['id']; ?>">
                                    <button type="submit" class="btn-delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

</body>
</html>
