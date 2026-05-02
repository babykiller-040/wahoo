<?php
session_start();

function sendJsonResponse(array $data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'uploadLogo') {
    if (!isset($_FILES['logoFile']) || $_FILES['logoFile']['error'] !== UPLOAD_ERR_OK) {
        sendJsonResponse(['status' => 'error', 'message' => 'Logo file is required.']);
    }

    $file = $_FILES['logoFile'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'svg'];
    $maxSize = 2 * 1024 * 1024;
    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExts, true)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Logo must be a JPG, PNG, or SVG image.']);
    }

    if ($file['size'] > $maxSize) {
        sendJsonResponse(['status' => 'error', 'message' => 'Logo must be 2MB or smaller.']);
    }

    $uploadDir = __DIR__ . '/uploads/logos';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Unable to create logo upload directory.']);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    if ($safeBase === '') {
        $safeBase = 'logo';
    }

    $destinationName = sprintf('%s-%s.%s', time(), strtolower($safeBase), $extension);
    $destinationPath = $uploadDir . '/' . $destinationName;

    if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Failed to save uploaded logo.']);
    }

    $oldLogo = $_POST['oldLogoPath'] ?? '';
    if ($oldLogo) {
        $oldLogoPath = preg_replace('#^server://#', '', $oldLogo);
        $oldLogoFull = __DIR__ . '/' . ltrim($oldLogoPath, '/');
        if (strpos($oldLogoPath, 'uploads/logos/') === 0 && is_file($oldLogoFull)) {
            @unlink($oldLogoFull);
        }
    }

    sendJsonResponse(['status' => 'success', 'url' => 'server://uploads/logos/' . $destinationName]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'uploadImage') {
    if (!isset($_FILES['imageFile']) || $_FILES['imageFile']['error'] !== UPLOAD_ERR_OK) {
        sendJsonResponse(['status' => 'error', 'message' => 'Image file is required.']);
    }

    $file = $_FILES['imageFile'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxSize = 10 * 1024 * 1024; // 10MB for images
    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExts, true)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Image must be a JPG, PNG, GIF, or WebP file.']);
    }

    if ($file['size'] > $maxSize) {
        sendJsonResponse(['status' => 'error', 'message' => 'Image must be 10MB or smaller.']);
    }

    $uploadDir = __DIR__ . '/uploads/images';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Unable to create image upload directory.']);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    if ($safeBase === '') {
        $safeBase = 'image';
    }

    $destinationName = sprintf('%s-%s.%s', time(), strtolower($safeBase), $extension);
    $destinationPath = $uploadDir . '/' . $destinationName;

    if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
        sendJsonResponse(['status' => 'error', 'message' => 'Failed to save uploaded image.']);
    }

    sendJsonResponse(['status' => 'success', 'url' => 'server://uploads/images/' . $destinationName]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'getDb') {
    $dbFile = __DIR__ . '/admin_db.json';
    $db = json_decode(file_get_contents($dbFile), true) ?? [];
    sendJsonResponse($db);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'saveDb') {
    $dbFile = __DIR__ . '/admin_db.json';
    $db = json_decode($_POST['db'], true);
    file_put_contents($dbFile, json_encode($db, JSON_PRETTY_PRINT));
    sendJsonResponse(['status' => 'success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CS DREAM Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    :root { --primary:#00d4ff; --secondary:#1f2b49; --accent:#ffbb33; --bg:#0f172a; --card:#141f36; --text:#e9edf7; --muted:#b4c5e0; }
    * { box-sizing:border-box; }
    body { margin:0; font-family:'Segoe UI',Roboto,Arial,sans-serif; background:linear-gradient(135deg,#090e1e 0%,#121a33 100%); color:var(--text); }
    a { color:var(--primary); text-decoration:none; }
    .dashboard-layout { display:grid; grid-template-columns:260px 1fr; min-height:100vh; }
    .sidebar { background:var(--card); border-right:1px solid rgba(255,255,255,0.08); padding:20px; display:flex; flex-direction:column; }
    .sidebar h2 { margin:0 0 14px; font-size:1.22rem; color:#fff; }
    .sidebar .nav-link { display:flex; align-items:center; gap:12px; margin-bottom:10px; padding:11px 12px; border-radius:10px; color:#cfd8ee; font-size:0.92rem; border:1px solid transparent; cursor:pointer; transition:all 0.2s ease; }
    .sidebar .nav-link.active, .sidebar .nav-link:hover { background:rgba(0,212,255,0.12); border-color:rgba(0,212,255,0.2); color:#fff; }
    .sidebar .nav-bottom { margin-top:auto; display:flex; flex-direction:column; gap:8px; }
    .sidebar button { background:transparent; border:1px solid rgba(255,255,255,0.12); border-radius:8px; color:#cfd8ee; padding:8px 12px; cursor:pointer; }
    .main { padding:18px; overflow:auto; }
    .top-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
    .top-bar h1 { margin:0; font-size:1.6rem; letter-spacing:0.5px; }
    .top-bar .top-actions { display:flex; align-items:center; gap:10px; }
    .admin-badge { display:flex; align-items:center; gap:10px; margin-top:6px; }
    .admin-avatar { width:34px; height:34px; border-radius:50%; object-fit:cover; border:2px solid rgba(0,212,255,0.9); box-shadow:0 0 0 3px rgba(0,212,255,0.08); display:none; }
    .admin-badge span { font-weight:700; }
    .top-actions a { color:#8be3ff; background:rgba(0,0,0,0.3); border-radius:8px; border:1px solid rgba(0,212,255,0.3); padding:8px 12px; font-weight:600; text-transform:uppercase; font-size:0.8rem; }
    .logout-btn { color:#ff6868; background:rgba(255,100,100,0.15); border-radius:8px; border:1px solid rgba(255,100,100,0.4); padding:8px 12px; font-weight:600; text-transform:uppercase; font-size:0.8rem; cursor:pointer; transition:all 0.2s ease; }
    .logout-btn:hover { background:rgba(255,100,100,0.25); border-color:rgba(255,100,100,0.6); }
    .card-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; margin-bottom:20px; }
    .stat-card { background:rgba(12,19,35,0.9); border:1px solid rgba(0,212,255,0.2); border-radius:14px; padding:14px; display:flex; flex-direction:column; gap:8px; }
    .stat-card .label { color:var(--muted); font-size:0.82rem; text-transform:uppercase; letter-spacing:0.72px; }
    .stat-card .value { color:#fff; font-size:1.4rem; font-weight:700; }
    .panel { background:rgba(15,24,44,0.95); border:1px solid rgba(0,212,255,0.2); border-radius:14px; padding:16px; margin-bottom:18px; }
    .panel h3 { margin:0 0 12px; font-size:1.1rem; }
    .layer { display:none; }
    .layer.active { display:block; }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .form-grid .full { grid-column:1/-1; }
    label { display:block; margin-bottom:6px; color:#bed6ff; font-size:0.9rem; }
    input, select, textarea { width:100%; border:1px solid rgba(255,255,255,0.2); border-radius:8px; background:#0e1a34; color:#eef5ff; padding:10px 11px; outline:none; }
    input:focus, select:focus, textarea:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(0,212,255,0.18); }
    button.primary { background:linear-gradient(135deg,var(--primary),var(--accent)); border:none; color:#0a0e19; font-weight:700; border-radius:10px; padding:10px 14px; cursor:pointer; }
    button.secondary { border:1px solid rgba(222,230,255,0.3); background:transparent; color:#d8e7ff; }
    .content-table { width:100%; border-collapse:collapse; margin-top:10px; }
    .content-table th, .content-table td { border:1px solid rgba(255,255,255,0.1); padding:10px 8px; text-align:left; font-size:0.9rem; }
    .content-table th { background:rgba(0,212,255,0.08); color:#ecf4ff; }
    .content-table tbody tr:nth-child(odd){ background:rgba(255,255,255,0.02); }
    .action-btn { border:none; border-radius:7px; padding:5px 8px; font-size:0.78rem; cursor:pointer; }
    .action-btn.edit { background:#2a7cff; color:#fff; }
    .action-btn.delete { background:#ff4a4a; color:#fff; }
    .action-btn.preview { background:#58d9a2; color:#061e33; }
    .action-btn.update { background:#ffb300; color:#0e2240; }
    .tag { background:rgba(34,137,255,0.18); color:#a4d9ff; border-radius:6px; padding:2px 8px; font-size:0.78rem; }
    .textarea-resize { resize:vertical; min-height:76px; }
    .split { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; align-items:center; }
    .split input, .split select{ flex:1; min-width:160px; }
    .hero-tag { text-transform:uppercase; letter-spacing:0.6px; color:#9cccff; font-weight:700; }
    .realtime-tile { border:1px dashed rgba(0,212,255,0.35); padding:10px; border-radius:10px; background:rgba(0,0,0,0.2); }
    .realtime-list{max-height:220px;overflow:auto;margin-top:8px;}
    .realtime-item{background:rgba(255,255,255,0.04);border-radius:6px;padding:8px;margin:4px 0;display:flex;justify-content:space-between;align-items:center;}
    .realtime-item small{opacity:.7;}

    @media (max-width:1100px) { .dashboard-layout { grid-template-columns:1fr; } .sidebar{flex-direction:row;overflow-x:auto;position:sticky;top:0;z-index:20; } .sidebar h2{display:none;} .sidebar .nav-link{white-space:nowrap;} .main{padding:12px;} }
  </style>
</head>
<body>
  <div id="adminLockScreen" style="position:fixed;inset:0;z-index:9999;background:rgba(7,12,23,0.92);display:flex;align-items:center;justify-content:center;">
    <div style="width:min(460px,90%);background:linear-gradient(135deg,rgba(13,27,51,0.95),rgba(8,12,22,0.96));border:1px solid rgba(0,212,255,0.3);border-radius:16px;padding:28px;color:#f0f5ff;box-shadow:0 18px 38px rgba(0,0,0,0.45);">
      <h2 style="margin-top:0;margin-bottom:12px;font-size:1.7rem;letter-spacing:0.7px;">Admin Login</h2>
      <p style="margin:0 0 18px;color:#accbff;">Enter password to access the dashboard.</p>
      <input id="adminPasswordInput" type="password" placeholder="Password" style="width:100%;padding:12px;border-radius:10px;border:1px solid rgba(255,255,255,0.25);background:rgba(9,20,40,0.9);color:#fff;font-size:1rem;outline:none;" autocomplete="current-password" />
      <div id="adminPasswordError" style="margin-top:8px;color:#ff6868;font-size:0.88rem;min-height:18px;"></div>
      <button id="adminPasswordBtn" style="margin-top:16px;width:100%;padding:12px;border:none;border-radius:10px;background:linear-gradient(135deg,#00d4ff,#ffbb33);color:#0a0e19;font-weight:700;cursor:pointer;letter-spacing:0.3px;">Unlock</button>
    </div>
  </div>

  <div class="dashboard-layout">
    <aside class="sidebar" role="navigation" aria-label="Admin navigation">
      <h2><i class="fas fa-lock"></i> Admin</h2>
      <div class="nav-link active" data-tab="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</div>
      <div class="nav-link" data-tab="upload"><i class="fas fa-upload"></i> Upload</div>
      <div class="nav-link" data-tab="manage"><i class="fas fa-table"></i> Manage Content</div>
      <div class="nav-link" data-tab="analytics"><i class="fas fa-chart-line"></i> Analytics</div>
      <div class="nav-link" data-tab="settings"><i class="fas fa-cogs"></i> Settings</div>
      <div class="nav-bottom">
        <a class="primary" href="home.php"><i class="fas fa-home"></i> Back to Home</a>
      </div>
    </aside>

    <main class="main" aria-label="Admin main content">
      <div class="top-bar">
        <div><h1>CS DREAM Admin Dashboard</h1><div class="hero-tag admin-badge"><img id="adminAvatar" class="admin-avatar" alt="Admin profile" /><span>Logged in as <strong id="adminDisplayName">Admin</strong> · Connected automatically to Home / Hack / Coding / News</span></div></div>
        <div class="top-actions">
          <a href="home.php" target="_blank">Home</a>
          <a href="ICT Tutorials.php" target="_blank">ICT Tutorials</a>
          <a href="coding.php" target="_blank">Coding</a>
          <a href="news-section.php" target="_blank">News</a>
          <a href="video-player-2.php" target="_blank">Video Player</a>
          <button id="logoutBtn" class="logout-btn">Logout</button>
        </div>
      </div>

      <section id="dashboard" class="layer active">
        <div class="card-grid" id="statCards"></div>
        <div class="panel">
          <h3>Latest uploads</h3>
          <div id="latestUploads" class="realtime-list"></div>
        </div>
        <div class="panel">
          <h3>Quick stats & recent activity</h3>
          <div id="recentActivity" class="realtime-list"></div>
        </div>
      </section>

      <section id="upload" class="layer">
        <div class="panel">
          <h3>Video Upload</h3>
          <div class="form-grid">
            <div>
              <label for="videoFile">Video file</label>
              <input id="videoFile" type="file" accept="video/*" />
            </div>
            <div>
              <label for="videoTitle">Title</label>
              <input id="videoTitleField" type="text" placeholder="Video title" />
            </div>
            <div>
              <label for="videoThumbnail">Optional thumbnail image</label>
              <input id="videoThumbnail" type="file" accept="image/*" />
            </div>
            <div>
              <label for="videoPage">Destination page</label>
              <select id="videoPage">
                <option value="home">Home page</option>
                <option value="hack">Hack videos page</option>
                <option value="coding">Coding page</option>
                <option value="news">News section</option>
              </select>
            </div>
            <div>
              <label for="videoSection">Section</label>
              <select id="videoSection"></select>
            </div>
            <div>
              <label for="videoCategory">Category</label>
              <input id="videoCategory" type="text" placeholder="Example: Tech, Security, ML" />
            </div>
            <div class="full">
              <label for="videoDescription">Description</label>
              <textarea id="videoDescription" class="textarea-resize" placeholder="Video description"></textarea>
            </div>
            <div class="full">
              <button id="uploadVideoBtn" class="primary">Upload Video</button>
            </div>
          </div>
        </div>

        <div class="panel" style="margin-top:12px;">
          <h3>Image Upload</h3>
          <div class="form-grid">
            <div>
              <label for="imageFile">Image file</label>
              <input id="imageFile" type="file" accept="image/*" />
              <img id="imagePreview" style="max-width: 200px; max-height: 200px; display: none; margin-top: 10px; border: 1px solid #ccc;" alt="Image preview" />
            </div>
            <div>
              <label for="imageTitle">Title</label>
              <input id="imageTitle" type="text" placeholder="Image title" />
            </div>
            <div>
              <label for="imagePage">Destination page</label>
              <select id="imagePage">
                <option value="home">Home page</option>
                <option value="hack">Hack videos page</option>
                <option value="coding">Coding page</option>
                <option value="news">News section</option>
              </select>
            </div>
            <div>
              <label for="imageCategory">Category</label>
              <select id="imageCategory">
                <option value="sport">Sports</option>
                <option value="school">School News</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="full">
              <label for="imageDescription">Alt / Caption</label>
              <textarea id="imageDescription" class="textarea-resize" placeholder="Image description or caption"></textarea>
            </div>
            <div class="full">
              <button id="uploadImageBtn" class="primary">Upload Image</button>
            </div>
          </div>
        </div>
      </section>

      <section id="manage" class="layer">
        <div class="split">
          <input id="searchInput" type="search" placeholder="Search by title, page, category" />
          <select id="filterType"><option value="all">All media</option><option value="videos">Videos</option><option value="news">News/Images</option></select>
          <select id="filterOrder"><option value="newest">Newest first</option><option value="oldest">Oldest first</option></select>
        </div>
        <div class="panel" style="padding:4px;">
          <table class="content-table">
            <thead><tr><th>Type</th><th>Title</th><th>Page</th><th>Section</th><th>Uploaded</th><th>Views</th><th>Likes</th><th>Comments</th><th>Actions</th></tr></thead>
            <tbody id="contentTableBody"></tbody>
          </table>
        </div>
      </section>

      <section id="analytics" class="layer">
        <div class="panel">
          <h3>Top summary</h3>
          <div id="analyticsSummary" class="card-grid"></div>
        </div>
        <div class="panel">
          <h3>Recent trends</h3>
          <div class="realtime-list" id="analyticsTrends"></div>
        </div>
      </section>

      <section id="settings" class="layer">
        <div class="panel">
          <h3>Admin Profile</h3>
          <div class="form-grid">
            <div>
              <label for="adminName">Admin Name</label>
              <input id="adminName" type="text" placeholder="Administrator name" />
            </div>
            <div>
              <label for="adminEmail">Email Address</label>
              <input id="adminEmail" type="email" placeholder="admin@example.com" />
            </div>
            <div class="full">
              <label for="adminProfilePicture">Profile Picture</label>
              <input id="adminProfilePicture" type="file" accept="image/*" />
              <img id="adminProfilePreview" style="max-width:120px;max-height:120px;display:none;margin-top:10px;border-radius:14px;border:1px solid rgba(255,255,255,0.12);" alt="Profile preview" />
            </div>
            <div class="full">
              <button id="saveProfileBtn" class="primary">Save Profile</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Change Admin Password</h3>
          <div class="form-grid">
            <div>
              <label for="oldPassword">Old Password</label>
              <input id="oldPassword" type="password" placeholder="Current password" autocomplete="current-password" />
            </div>
            <div>
              <label for="newPassword">New Password</label>
              <input id="newPassword" type="password" placeholder="New password" autocomplete="new-password" />
            </div>
            <div class="full">
              <label for="confirmPassword">Confirm Password</label>
              <input id="confirmPassword" type="password" placeholder="Confirm new password" autocomplete="new-password" />
            </div>
            <div class="full">
              <button id="changePasswordBtn" class="primary">Update Password</button>
              <div id="passwordFeedback" style="margin-top:10px;color:#b4c5e0;font-size:0.92rem;"></div>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Website General Settings</h3>
          <div class="form-grid">
            <div>
              <label for="websiteName">Website Name</label>
              <input id="websiteName" type="text" placeholder="CS DREAM" />
            </div>
            <div>
              <label for="websiteLogo">Logo Upload</label>
              <input id="websiteLogo" type="file" accept="image/*" />
              <img id="websiteLogoPreview" style="max-width:120px;max-height:120px;display:none;margin-top:10px;border-radius:14px;border:1px solid rgba(255,255,255,0.12);" alt="Logo preview" />
            </div>
            <div class="full">
              <label for="footerText">Footer Text</label>
              <textarea id="footerText" class="textarea-resize" placeholder="Footer text"></textarea>
            </div>
            <div class="full">
              <label for="contactEmail">Contact Email</label>
              <input id="contactEmail" type="email" placeholder="contact@example.com" />
            </div>
            <div class="full">
              <button id="saveWebsiteSettingsBtn" class="primary">Save Website Settings</button>
            </div>
          </div>
        <div class="panel">
          <h3>Contact Settings</h3>
          <div class="form-grid">
            <div>
              <label for="contactEmailGlobal">Contact Email</label>
              <input id="contactEmailGlobal" type="email" placeholder="contact@example.com" />
            </div>
            <div>
              <label for="contactPhone">Phone Number</label>
              <input id="contactPhone" type="tel" placeholder="+1234567890" />
            </div>
            <div class="full">
              <label for="contactAddress">Address / Location</label>
              <textarea id="contactAddress" class="textarea-resize" placeholder="Your address here"></textarea>
            </div>
            <div class="full">
              <button id="saveContactSettingsBtn" class="primary">Save Contact Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Team Management</h3>
          <div id="teamMembersList"></div>
          <button id="addTeamMemberBtn" class="secondary">Add Team Member</button>
          <div class="form-grid" id="teamForm" style="display:none;margin-top:20px;">
            <input id="teamMemberId" type="hidden" />
            <div>
              <label for="teamName">Name</label>
              <input id="teamName" placeholder="Full Name" />
            </div>
            <div>
              <label for="teamRole">Role</label>
              <input id="teamRole" placeholder="Founder, Instructor, etc." />
            </div>
            <div class="full">
              <label for="teamDescription">Description</label>
              <textarea id="teamDescription" class="textarea-resize" placeholder="Brief description"></textarea>
            </div>
            <div>
              <label for="teamImage">Profile Image</label>
              <input id="teamImage" type="file" accept="image/*" />
              <img id="teamImagePreview" style="max-width:100px; display:none;margin-top:10px;border-radius:10px;" alt="Image preview" />
            </div>
            <div class="full">
              <label for="teamSocialLinks">Social Links (JSON format)</label>
              <textarea id="teamSocialLinks" class="textarea-resize" placeholder='{"twitter": "https://twitter.com/username", "linkedin": "https://linkedin.com/in/username", "github": "https://github.com/username", "whatsapp": "https://wa.me/1234567890", "instagram": "https://instagram.com/username", "facebook": "https://facebook.com/username", "youtube": "https://youtube.com/@channel"}'></textarea>
              <small style="color:#a0b0c0; margin-top:6px; display:block;">Optional: Add links in JSON format. Keys can include: twitter, linkedin, github, whatsapp, instagram, facebook, youtube</small>
            </div>
            <div>
              <button id="saveTeamMemberBtn" class="primary">Save Member</button>
              <button id="cancelTeamMemberBtn" class="secondary">Cancel</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Coding Page Management</h3>
          <div class="form-grid">
            <div class="full">
              <label for="codingHeroImage">Hero Image</label>
              <input id="codingHeroImage" type="file" accept="image/*" />
              <img id="codingHeroImagePreview" style="max-width:200px; display:none;margin-top:10px;border-radius:10px;" alt="Hero image preview" />
            </div>
            <div>
              <label for="htmlCssImage">HTML & CSS Course Image</label>
              <input id="htmlCssImage" type="file" accept="image/*" />
              <img id="htmlCssImagePreview" style="max-width:100px; display:none;margin-top:10px;border-radius:10px;" alt="HTML & CSS preview" />
            </div>
            <div>
              <label for="pythonImage">Python Course Image</label>
              <input id="pythonImage" type="file" accept="image/*" />
              <img id="pythonImagePreview" style="max-width:100px; display:none;margin-top:10px;border-radius:10px;" alt="Python preview" />
            </div>
            <div>
              <label for="javaImage">Java Course Image</label>
              <input id="javaImage" type="file" accept="image/*" />
              <img id="javaImagePreview" style="max-width:100px; display:none;margin-top:10px;border-radius:10px;" alt="Java preview" />
            </div>
            <div>
              <label for="cppImage">C++ Course Image</label>
              <input id="cppImage" type="file" accept="image/*" />
              <img id="cppImagePreview" style="max-width:100px; display:none;margin-top:10px;border-radius:10px;" alt="C++ preview" />
            </div>
            <div class="full">
              <button id="saveCodingImagesBtn" class="primary">Save Coding Page Images</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Upload Settings</h3>
          <div class="form-grid">
            <div>
              <label for="maxVideoSize">Maximum Video Size (MB)</label>
              <input id="maxVideoSize" type="number" min="1" step="1" />
            </div>
            <div>
              <label for="allowedFormats">Allowed Formats</label>
              <input id="allowedFormats" type="text" placeholder="mp4, webm" />
            </div>
            <div class="full">
              <label><input type="checkbox" id="autoThumbnailGeneration" /> Auto Thumbnail Generation</label>
            </div>
            <div class="full">
              <button id="saveUploadSettingsBtn" class="primary">Save Upload Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Notification Settings</h3>
          <div class="form-grid">
            <div class="full">
              <label><input type="checkbox" id="soundNotifications" /> Sound Notifications</label>
            </div>
            <div class="full">
              <label><input type="checkbox" id="emailNotifications" /> Email Notifications (future)</label>
            </div>
            <div>
              <label for="popupDuration">Popup Duration (seconds)</label>
              <input id="popupDuration" type="number" min="1" step="1" />
            </div>
            <div class="full">
              <button id="saveNotificationSettingsBtn" class="primary">Save Notification Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Security Settings</h3>
          <div class="form-grid">
            <div>
              <label for="sessionTimeout">Session Timeout (minutes)</label>
              <input id="sessionTimeout" type="number" min="1" step="1" />
            </div>
            <div>
              <label for="loginAttemptLimit">Login Attempt Limit</label>
              <input id="loginAttemptLimit" type="number" min="1" step="1" />
            </div>
            <div class="full">
              <label><input type="checkbox" id="enableAdminLock" /> Enable Admin Lock Screen</label>
            </div>
            <div class="full">
              <button id="saveSecuritySettingsBtn" class="primary">Save Security Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Appearance Settings</h3>
          <div class="form-grid">
            <div>
              <label for="themeMode">Theme Mode</label>
              <select id="themeMode"><option value="dark">Dark</option><option value="light">Light</option></select>
            </div>
            <div>
              <label for="primaryColor">Primary Color</label>
              <input id="primaryColor" type="color" />
            </div>
            <div>
              <label for="fontSize">Font Size</label>
              <input id="fontSize" type="text" placeholder="16px" />
            </div>
            <div class="full">
              <button id="saveAppearanceSettingsBtn" class="primary">Save Appearance Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Analytics Settings</h3>
          <div class="form-grid">
            <div class="full">
              <label><input type="checkbox" id="enableTracking" /> Enable Tracking</label>
            </div>
            <div>
              <label for="autoClearOldDataDays">Auto-clear Old Data (days)</label>
              <input id="autoClearOldDataDays" type="number" min="0" step="1" />
            </div>
            <div class="full">
              <button id="resetAnalyticsBtn" class="secondary">Reset Analytics Data</button>
            </div>
            <div class="full">
              <button id="saveAnalyticsSettingsBtn" class="primary">Save Analytics Settings</button>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>Data Management</h3>
          <div class="form-grid">
            <div class="full">
              <button id="clearAllContentBtn" class="secondary">Clear All Content</button>
            </div>
            <div class="full">
              <button id="backupDatabaseBtn" class="secondary">Backup Database</button>
            </div>
            <div class="full">
              <button id="restoreDatabaseBtn" class="secondary">Restore Backup</button>
              <input id="restoreBackupFile" type="file" accept="application/json" style="display:none;" />
            </div>
          </div>
        </div>

        <div class="panel">
          <h3>System Settings</h3>
          <div class="form-grid">
            <div>
              <label for="autoRefreshInterval">Auto Refresh Interval (seconds)</label>
              <input id="autoRefreshInterval" type="number" min="5" step="1" />
            </div>
            <div class="full">
              <button id="clearCacheBtn" class="secondary">Clear Cache</button>
            </div>
            <div class="full">
              <button id="resetDashboardBtn" class="secondary">Reset Dashboard</button>
            </div>
            <div class="full">
              <button id="saveSystemSettingsBtn" class="primary">Save System Settings</button>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script src="content-data.js"></script>
  <script>
  // Utilities
  const adminState = { selectedItemId: null, selectedType: null, autoRefresh: true, notifyUploads: true, settings: {} };
  const hackSections = [
    { value: 'phone', label: '📱 Phone Hacking Tutorials' },
    { value: 'computer', label: '💻 Computer Hacking Module' },
    { value: 'latest', label: '🆕 Latest Tutorial Videos' }
  ];
  const newsCategories = [
    { value: 'sports', label: 'Sports' },
    { value: 'school', label: 'School News' },
    { value: 'other', label: 'Other categories' }
  ];

  function currentTimestamp() { return Date.now(); }

  async function hashPassword(value) {
    const encoder = new TextEncoder();
    const data = encoder.encode(value || '');
    const hashBuffer = await crypto.subtle.digest('SHA-256', data);
    return Array.from(new Uint8Array(hashBuffer)).map((b) => b.toString(16).padStart(2, '0')).join('');
  }

  function saveSettingsGroup(groupKey, values) {
    const db = getAdminDb();
    db.settings = ensureSettingsDefaults({
      ...db.settings,
      [groupKey]: {
        ...db.settings[groupKey],
        ...values
      }
    });
    saveAdminDb(db);
    adminState.settings = db.settings;
    return db.settings;
  }

  function applyAdminAppearance(settings) {
    if (!settings || !settings.appearance) return;
    const root = document.documentElement;
    root.style.setProperty('--primary', settings.appearance.primaryColor || '#00d4ff');
    root.style.fontSize = settings.appearance.fontSize || '16px';
    if (settings.appearance.theme === 'light') {
      root.style.setProperty('--bg', '#f6f8ff');
      root.style.setProperty('--card', '#ffffff');
      root.style.setProperty('--text', '#111827');
      root.style.setProperty('--muted', '#6b7280');
    } else {
      root.style.setProperty('--bg', '#0f172a');
      root.style.setProperty('--card', '#141f36');
      root.style.setProperty('--text', '#e9edf7');
      root.style.setProperty('--muted', '#b4c5e0');
    }
  }

  function isServerFileUrl(url) {
    return typeof url === 'string' && url.startsWith('server://');
  }

  function getServerFileUrl(url) {
    return isServerFileUrl(url) ? url.replace(/^server:\/\//, '') : url;
  }

  async function uploadWebsiteLogo(file, currentLogoUrl) {
    if (!file) return currentLogoUrl || '';
    const allowedTypes = ['image/jpeg', 'image/png', 'image/svg+xml'];
    const maxSize = 2 * 1024 * 1024;
    if (file.size > maxSize) {
      notification('⚠️ Logo file must be 2MB or smaller', 'warn');
      return '';
    }
    if (!allowedTypes.includes(file.type) && !file.name.match(/\.(jpe?g|png|svg)$/i)) {
      notification('⚠️ Logo must be JPG, PNG, or SVG', 'warn');
      return '';
    }

    const formData = new FormData();
    formData.append('action', 'uploadLogo');
    formData.append('logoFile', file);
    if (currentLogoUrl) {
      formData.append('oldLogoPath', currentLogoUrl);
    }

    const response = await fetch('admin.php', {
      method: 'POST',
      body: formData
    });

    if (!response.ok) {
      notification('⚠️ Logo upload request failed', 'warn');
      return '';
    }

    const result = await response.json();
    if (result.status !== 'success') {
      notification(`⚠️ ${result.message || 'Logo upload failed'}`, 'warn');
      return '';
    }

    return result.url || '';
  }

  async function populateSettingsPanel() {
    const settings = getAdminSettings();
    adminState.settings = settings;

    document.getElementById('adminName').value = settings.profile.name || '';
    document.getElementById('adminEmail').value = settings.profile.email || '';
    const avatar = document.getElementById('adminAvatar');
    if (settings.profile.pictureUrl) {
      const resolvedAvatarUrl = await resolveSavedFileUrl(settings.profile.pictureUrl);
      const preview = document.getElementById('adminProfilePreview');
      preview.src = resolvedAvatarUrl;
      preview.style.display = 'block';
      avatar.src = resolvedAvatarUrl;
      avatar.style.display = 'inline-block';
    } else {
      avatar.style.display = 'none';
    }

    document.getElementById('websiteName').value = settings.site.websiteName || '';
    document.getElementById('footerText').value = settings.site.footerText || '';
    document.getElementById('contactEmail').value = settings.site.contactEmail || '';
    if (settings.site.logoUrl) {
      const logoPreview = document.getElementById('websiteLogoPreview');
      logoPreview.src = await resolveSavedFileUrl(settings.site.logoUrl);
      logoPreview.style.display = 'block';
    }

    document.getElementById('contactEmailGlobal').value = settings.contact?.email || '';
    document.getElementById('contactPhone').value = settings.contact?.phone || '';
    document.getElementById('contactAddress').value = settings.contact?.address || '';

    renderTeamMembers();

    document.getElementById('maxVideoSize').value = settings.upload.maxVideoMB || 50;
    document.getElementById('allowedFormats').value = (settings.upload.allowedFormats || ['mp4','webm']).join(', ');
    document.getElementById('autoThumbnailGeneration').checked = !!settings.upload.autoThumbnail;

    document.getElementById('soundNotifications').checked = !!settings.notifications.sound;
    document.getElementById('emailNotifications').checked = !!settings.notifications.email;
    document.getElementById('popupDuration').value = settings.notifications.popupDuration || 4;
    adminState.notifyUploads = settings.notifications.enabled !== false;

    document.getElementById('sessionTimeout').value = settings.auth.sessionTimeoutMinutes || 30;
    document.getElementById('loginAttemptLimit').value = settings.auth.loginAttemptLimit || 5;
    document.getElementById('enableAdminLock').checked = settings.auth.enableLockScreen !== false;

    document.getElementById('themeMode').value = settings.appearance.theme || 'dark';
    document.getElementById('primaryColor').value = settings.appearance.primaryColor || '#00d4ff';
    document.getElementById('fontSize').value = settings.appearance.fontSize || '16px';

    document.getElementById('enableTracking').checked = !!settings.analytics.trackingEnabled;
    document.getElementById('autoClearOldDataDays').value = settings.analytics.autoClearOldDataDays || 90;

    document.getElementById('autoRefreshInterval').value = settings.system.autoRefreshInterval || 20;
    applyAdminAppearance(settings);
    document.getElementById('adminDisplayName').textContent = settings.profile.name || 'Admin';
  }

  async function saveProfileSettings() {
    const pictureInput = document.getElementById('adminProfilePicture');
    let pictureUrl = adminState.settings.profile.pictureUrl || '';
    if (pictureInput.files.length > 0) {
      pictureUrl = await saveFile('uploads/profiles', pictureInput);
    }
    saveSettingsGroup('profile', {
      name: document.getElementById('adminName').value.trim() || 'Admin',
      email: document.getElementById('adminEmail').value.trim() || 'admin@csdream.com',
      pictureUrl
    });
    if (pictureUrl) {
      const resolvedPictureUrl = await resolveSavedFileUrl(pictureUrl);
      const preview = document.getElementById('adminProfilePreview');
      const avatar = document.getElementById('adminAvatar');
      preview.src = resolvedPictureUrl;
      preview.style.display = 'block';
      avatar.src = resolvedPictureUrl;
      avatar.style.display = 'inline-block';
    }
    document.getElementById('adminDisplayName').textContent = document.getElementById('adminName').value.trim() || 'Admin';
    notification('✅ Admin profile saved');
  }

  async function saveWebsiteSettings() {
    const logoInput = document.getElementById('websiteLogo');
    let logoUrl = adminState.settings.site.logoUrl || '';
    if (logoInput.files.length > 0) {
      const uploadedLogoUrl = await uploadWebsiteLogo(logoInput.files[0], logoUrl);
      if (!uploadedLogoUrl) {
        return;
      }
      logoUrl = uploadedLogoUrl;
    }
    saveSettingsGroup('site', {
      websiteName: document.getElementById('websiteName').value.trim() || 'CS DREAM',
      logoUrl,
      footerText: document.getElementById('footerText').value.trim() || 'Empowering Tech Innovators Worldwide',
      contactEmail: document.getElementById('contactEmail').value.trim() || 'support@csdream.com'
    });
    notification('✅ Website settings updated');
  }

  async function saveContactSettings() {
    saveSettingsGroup('contact', {
      email: document.getElementById('contactEmailGlobal').value.trim() || '',
      phone: document.getElementById('contactPhone').value.trim() || '',
      address: document.getElementById('contactAddress').value.trim() || ''
    });
    try {
      await syncAdminDbToServer(getAdminDb());
      notification('✅ Contact settings saved');
    } catch (err) {
      console.warn('Contact save failed', err);
      notification('⚠️ Failed to save contact settings to server', 'warn');
    }
  }

  function renderTeamMembers() {
    const team = getAdminDb().team || [];
    const list = document.getElementById('teamMembersList');
    list.innerHTML = '';
    team.forEach((member, index) => {
      const div = document.createElement('div');
      div.className = 'team-member-item';
      div.style.cssText = 'border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:10px;margin-bottom:10px;background:rgba(0,0,0,0.2);';
      div.innerHTML = `
        <div style="display:flex; align-items:center; gap:10px;">
          <img src="${member.image || ''}" style="width:50px; height:50px; border-radius:50%; object-fit:cover;" alt="Profile" />
          <div style="flex:1;">
            <strong>${member.name}</strong> - ${member.role}
            <div style="font-size:12px; color:#888;margin-top:4px;">${member.description}</div>
          </div>
          <button class="action-btn edit" onclick="editTeamMember(${index})">Edit</button>
          <button class="action-btn delete" onclick="deleteTeamMember(${index})">Delete</button>
        </div>
      `;
      list.appendChild(div);
    });
  }

  function addTeamMember() {
    document.getElementById('teamMemberId').value = '';
    document.getElementById('teamName').value = '';
    document.getElementById('teamRole').value = '';
    document.getElementById('teamDescription').value = '';
    document.getElementById('teamImage').value = '';
    document.getElementById('teamImagePreview').style.display = 'none';
    document.getElementById('teamSocialLinks').value = '';
    document.getElementById('teamForm').style.display = 'grid';
  }

  function editTeamMember(index) {
    const team = getAdminDb().team || [];
    const member = team[index];
    document.getElementById('teamMemberId').value = index;
    document.getElementById('teamName').value = member.name || '';
    document.getElementById('teamRole').value = member.role || '';
    document.getElementById('teamDescription').value = member.description || '';
    document.getElementById('teamImage').value = '';
    const preview = document.getElementById('teamImagePreview');
    if (member.image) {
      preview.src = member.image;
      preview.style.display = 'block';
    } else {
      preview.style.display = 'none';
    }
    document.getElementById('teamSocialLinks').value = JSON.stringify(member.socialLinks || {}, null, 2);
    document.getElementById('teamForm').style.display = 'grid';
  }

  function deleteTeamMember(index) {
    if (!confirm('Delete this team member?')) return;
    const db = getAdminDb();
    db.team = db.team || [];
    db.team.splice(index, 1);
    saveAdminDb(db);
    renderTeamMembers();
    notification('🗑️ Team member deleted');
  }

  async function saveTeamMember() {
    const id = document.getElementById('teamMemberId').value;
    const name = document.getElementById('teamName').value.trim();
    const role = document.getElementById('teamRole').value.trim();
    const description = document.getElementById('teamDescription').value.trim();
    const imageInput = document.getElementById('teamImage');
    let image = '';
    if (imageInput.files.length > 0) {
      image = await saveFile('uploads/profiles', imageInput);
    }
    let socialLinks = {};
    try {
      socialLinks = JSON.parse(document.getElementById('teamSocialLinks').value || '{}');
    } catch (e) {
      notification('⚠️ Invalid JSON for social links', 'warn');
      return;
    }
    const member = { name, role, description, image, socialLinks };
    const db = getAdminDb();
    db.team = db.team || [];
    if (id === '') {
      db.team.push(member);
    } else {
      db.team[parseInt(id)] = member;
    }
    saveAdminDb(db);
    try {
      await syncAdminDbToServer(db);
    } catch (err) {
      console.warn('Failed to sync team data to server', err);
    }
    document.getElementById('teamForm').style.display = 'none';
    renderTeamMembers();
    notification('✅ Team member saved');
  }

  async function saveCodingImages() {
    const heroImageInput = document.getElementById('codingHeroImage');
    const htmlCssInput = document.getElementById('htmlCssImage');
    const pythonInput = document.getElementById('pythonImage');
    const javaInput = document.getElementById('javaImage');
    const cppInput = document.getElementById('cppImage');

    let heroImage = '';
    let htmlCssImage = '';
    let pythonImage = '';
    let javaImage = '';
    let cppImage = '';

    if (heroImageInput.files.length > 0) {
      heroImage = await saveFile('uploads/images', heroImageInput);
    }
    if (htmlCssInput.files.length > 0) {
      htmlCssImage = await saveFile('uploads/images', htmlCssInput);
    }
    if (pythonInput.files.length > 0) {
      pythonImage = await saveFile('uploads/images', pythonInput);
    }
    if (javaInput.files.length > 0) {
      javaImage = await saveFile('uploads/images', javaInput);
    }
    if (cppInput.files.length > 0) {
      cppImage = await saveFile('uploads/images', cppInput);
    }

    const db = getAdminDb();
    db.coding = db.coding || { heroImage: '', courses: {} };
    db.coding.heroImage = heroImage || db.coding.heroImage;
    db.coding.courses = db.coding.courses || {};
    if (htmlCssImage) db.coding.courses['html-css'] = htmlCssImage;
    if (pythonImage) db.coding.courses.python = pythonImage;
    if (javaImage) db.coding.courses.java = javaImage;
    if (cppImage) db.coding.courses.cpp = cppImage;

    saveAdminDb(db);
    try {
      await syncAdminDbToServer(db);
    } catch (err) {
      console.warn('Failed to sync coding images to server', err);
    }
    notification('✅ Coding page images saved');
  }

  function saveUploadSettings() {
    saveSettingsGroup('upload', {
      maxVideoMB: Number(document.getElementById('maxVideoSize').value) || 50,
      allowedFormats: document.getElementById('allowedFormats').value.split(',').map((item) => item.trim()).filter(Boolean),
      autoThumbnail: document.getElementById('autoThumbnailGeneration').checked
    });
    notification('✅ Upload settings saved');
  }

  function saveNotificationSettings() {
    saveSettingsGroup('notifications', {
      enabled: true,
      sound: document.getElementById('soundNotifications').checked,
      email: document.getElementById('emailNotifications').checked,
      popupDuration: Number(document.getElementById('popupDuration').value) || 4
    });
    notification('✅ Notification settings saved');
  }

  function resetAnalyticsData() {
    const db = getAdminDb();
    db.videos = db.videos.map((video) => ({ ...video, views: 0, likes: 0, comments: [], shares: 0 }));
    saveAdminDb(db);
    updateDashboard();
    renderAnalytics();
    notification('🔄 Analytics data reset');
  }

  function saveSecuritySettings() {
    saveSettingsGroup('auth', {
      sessionTimeoutMinutes: Number(document.getElementById('sessionTimeout').value) || 30,
      loginAttemptLimit: Number(document.getElementById('loginAttemptLimit').value) || 5,
      enableLockScreen: document.getElementById('enableAdminLock').checked
    });
    notification('✅ Security settings saved');
  }

  function saveAppearanceSettings() {
    const settings = saveSettingsGroup('appearance', {
      theme: document.getElementById('themeMode').value,
      primaryColor: document.getElementById('primaryColor').value || '#00d4ff',
      fontSize: document.getElementById('fontSize').value.trim() || '16px'
    });
    applyAdminAppearance(settings);
    notification('✅ Appearance settings saved');
  }

  function saveAnalyticsSettings() {
    saveSettingsGroup('analytics', {
      trackingEnabled: document.getElementById('enableTracking').checked,
      autoClearOldDataDays: Number(document.getElementById('autoClearOldDataDays').value) || 90
    });
    notification('✅ Analytics settings saved');
  }

  function saveSystemSettings() {
    saveSettingsGroup('system', {
      autoRefreshInterval: Number(document.getElementById('autoRefreshInterval').value) || 20
    });
    notification('✅ System settings saved');
    restartPeriodicRefresh();
  }

  async function clearAllContent() {
    if (!confirm('This will permanently delete all uploaded videos and news content. Continue?')) return;
    const db = getAdminDb();
    db.videos = [];
    db.news = [];
    saveAdminDb(db);
    updateDashboard();
    renderManageTable();
    renderAnalytics();
    notification('🗑️ All content cleared');
  }

  function downloadBackup() {
    const data = getAdminDb();
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `cs_dream_backup_${Date.now()}.json`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    notification('💾 Backup file is downloading');
  }

  function restoreDatabaseBackup(file) {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (event) => {
      try {
        const parsed = JSON.parse(event.target.result);
        if (!parsed || typeof parsed !== 'object') throw new Error('Invalid backup file');
        const db = ensureAdminDbDefaults(parsed);
        saveAdminDb(db);
        populateSettingsPanel();
        updateDashboard();
        renderManageTable();
        renderAnalytics();
        notification('🔄 Backup restored successfully');
      } catch (err) {
        notification('⚠️ Failed to restore backup', 'warn');
        console.error(err);
      }
    };
    reader.readAsText(file);
  }

  async function changeAdminPassword() {
    const oldPassword = document.getElementById('oldPassword').value.trim();
    const newPassword = document.getElementById('newPassword').value.trim();
    const confirmPassword = document.getElementById('confirmPassword').value.trim();
    const feedback = document.getElementById('passwordFeedback');
    feedback.textContent = '';

    if (!oldPassword || !newPassword || !confirmPassword) {
      feedback.textContent = 'Please fill all password fields.';
      return;
    }
    if (newPassword !== confirmPassword) {
      feedback.textContent = 'New password and confirmation do not match.';
      return;
    }
    if (newPassword.length < 8) {
      feedback.textContent = 'New password must be at least 8 characters.';
      return;
    }

    const storedHash = getAdminSettings().auth.passwordHash;
    const oldHash = await hashPassword(oldPassword);
    if (storedHash !== oldHash) {
      feedback.textContent = 'Old password is incorrect.';
      return;
    }

    const newHash = await hashPassword(newPassword);
    saveSettingsGroup('auth', { passwordHash: newHash });
    feedback.textContent = 'Password updated successfully.';
    document.getElementById('oldPassword').value = '';
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    notification('🔐 Admin password changed');
  }

  function clearCache() {
    if (!confirm('Clear browser cache and local storage data for the app?')) return;
    try {
      localStorage.removeItem(CSDREAM_ADMIN_KEY);
      if ('caches' in window) {
        caches.keys().then((keys) => keys.forEach((key) => caches.delete(key)));
      }
      notification('✅ Cache cleared. Reloading...');
      setTimeout(() => window.location.reload(true), 600);
    } catch (err) {
      console.warn(err);
      notification('⚠️ Could not clear cache cleanly', 'warn');
    }
  }

  let refreshIntervalId = null;
  function restartPeriodicRefresh() {
    if (refreshIntervalId) {
      clearInterval(refreshIntervalId);
      refreshIntervalId = null;
    }
    const intervalSeconds = Number(getAdminSettings().system.autoRefreshInterval) || 20;
    refreshIntervalId = setInterval(() => {
      if (adminState.autoRefresh) { updateDashboard(); renderManageTable(); renderAnalytics(); }
    }, intervalSeconds * 1000);
  }

  async function verifyAdminPassword(value) {
    const settings = getAdminSettings();
    const auth = settings.auth;
    if (auth.lockedUntil && Number(auth.lockedUntil) > Date.now()) {
      return { valid: false, reason: 'Account temporarily locked due to repeated failures.' };
    }
    const enteredHash = await hashPassword(value);
    if (enteredHash === auth.passwordHash) {
      saveSettingsGroup('auth', { loginAttempts: 0, lockedUntil: 0 });
      return { valid: true };
    }
    const attempts = (Number(auth.loginAttempts) || 0) + 1;
    const update = { loginAttempts: attempts };
    if (attempts >= auth.loginAttemptLimit) {
      update.lockedUntil = Date.now() + 15 * 60 * 1000;
    }
    saveSettingsGroup('auth', update);
    return { valid: false, reason: attempts >= auth.loginAttemptLimit ? 'Too many attempts; account locked for 15 minutes.' : 'Incorrect password.' };
  }

  const ADMIN_AUTH_KEY = 'cs_dream_admin_auth_v1';

  function setAdminAuthenticated() {
    const expiryMinutes = Number(getAdminSettings().auth.sessionTimeoutMinutes) || 30;
    const expiry = Date.now() + expiryMinutes * 60 * 1000;
    localStorage.setItem(ADMIN_AUTH_KEY, JSON.stringify({ auth: true, expiry }));
  }

  function clearAdminAuthentication() {
    localStorage.removeItem(ADMIN_AUTH_KEY);
  }

  function isAdminAuthenticated() {
    const raw = localStorage.getItem(ADMIN_AUTH_KEY);
    if (!raw) return false;

    if (raw === 'true') {
      setAdminAuthenticated();
      return true;
    }

    try {
      const data = JSON.parse(raw);
      if (data && data.auth === true && Number(data.expiry) > Date.now()) {
        setAdminAuthenticated();
        return true;
      }
    } catch (err) {
      // ignore parsing errors
    }
    return false;
  }

  function lockAdminScreen(on) {
    const lock = document.getElementById('adminLockScreen');
    if (!lock) return;
    lock.style.display = on ? 'flex' : 'none';
  }

  function requireAdminAuth() {
    const authSettings = getAdminSettings().auth;
    if (authSettings.enableLockScreen === false) {
      lockAdminScreen(false);
      return true;
    }
    if (isAdminAuthenticated()) {
      lockAdminScreen(false);
      return true;
    }
    lockAdminScreen(true);
    return false;
  }

  document.getElementById('adminPasswordBtn').addEventListener('click', async () => {
    const input = document.getElementById('adminPasswordInput');
    const error = document.getElementById('adminPasswordError');
    const value = input.value.trim();
    if (!value) {
      error.textContent = 'Please enter your password.';
      return;
    }
    const result = await verifyAdminPassword(value);
    if (result.valid) {
      setAdminAuthenticated();
      error.textContent = '';
      input.value = '';
      lockAdminScreen(false);
      updateDashboard();
      renderManageTable();
      renderAnalytics();
    } else {
      error.textContent = result.reason;
      input.value = '';
      input.focus();
    }
  });

  async function loadDbFromServer() {
    try {
      const response = await fetch('admin.php?action=getDb');
      if (response.ok) {
        const serverDb = await response.json();
        const merged = ensureAdminDbDefaults(serverDb);
        localStorage.setItem(CSDREAM_ADMIN_KEY, JSON.stringify(merged));
      }
    } catch (err) {
      console.warn('Failed to load db from server', err);
    }
  }

  async function initAdminPage() {
    if (!requireAdminAuth()) return;
    await loadDbFromServer();
    await populateSettingsPanel();
    chooseSectionOptions(document.getElementById('videoPage').value);
    updateDashboard();
    renderManageTable();
    renderAnalytics();
    restartPeriodicRefresh();
  }

  window.addEventListener('DOMContentLoaded', initAdminPage);

  document.getElementById('saveProfileBtn').addEventListener('click', async (e) => { e.preventDefault(); await saveProfileSettings(); });
  document.getElementById('saveWebsiteSettingsBtn').addEventListener('click', async (e) => { e.preventDefault(); await saveWebsiteSettings(); });
  document.getElementById('saveContactSettingsBtn').addEventListener('click', async (e) => { e.preventDefault(); await saveContactSettings(); });
  document.getElementById('addTeamMemberBtn').addEventListener('click', addTeamMember);
  document.getElementById('saveTeamMemberBtn').addEventListener('click', async (e) => { e.preventDefault(); await saveTeamMember(); });
  document.getElementById('cancelTeamMemberBtn').addEventListener('click', () => { document.getElementById('teamForm').style.display = 'none'; });
  document.getElementById('saveCodingImagesBtn').addEventListener('click', async (e) => { e.preventDefault(); await saveCodingImages(); });
  document.getElementById('saveUploadSettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveUploadSettings(); });

  // Team image preview
  document.getElementById('teamImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('teamImagePreview').src = e.target.result;
        document.getElementById('teamImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('teamImagePreview').style.display = 'none';
    }
  });

  // Coding image previews
  document.getElementById('codingHeroImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('codingHeroImagePreview').src = e.target.result;
        document.getElementById('codingHeroImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('codingHeroImagePreview').style.display = 'none';
    }
  });

  document.getElementById('htmlCssImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('htmlCssImagePreview').src = e.target.result;
        document.getElementById('htmlCssImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('htmlCssImagePreview').style.display = 'none';
    }
  });

  document.getElementById('pythonImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('pythonImagePreview').src = e.target.result;
        document.getElementById('pythonImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('pythonImagePreview').style.display = 'none';
    }
  });

  document.getElementById('javaImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('javaImagePreview').src = e.target.result;
        document.getElementById('javaImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('javaImagePreview').style.display = 'none';
    }
  });

  document.getElementById('cppImage').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        document.getElementById('cppImagePreview').src = e.target.result;
        document.getElementById('cppImagePreview').style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      document.getElementById('cppImagePreview').style.display = 'none';
    }
  });
  document.getElementById('saveNotificationSettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveNotificationSettings(); });
  document.getElementById('saveSecuritySettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveSecuritySettings(); });
  document.getElementById('saveAppearanceSettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveAppearanceSettings(); });
  document.getElementById('saveAnalyticsSettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveAnalyticsSettings(); });
  document.getElementById('resetAnalyticsBtn').addEventListener('click', (e) => { e.preventDefault(); if (confirm('Reset analytics data? This cannot be undone.')) resetAnalyticsData(); });
  document.getElementById('saveSystemSettingsBtn').addEventListener('click', (e) => { e.preventDefault(); saveSystemSettings(); });
  document.getElementById('changePasswordBtn').addEventListener('click', async (e) => { e.preventDefault(); await changeAdminPassword(); });
  document.getElementById('backupDatabaseBtn').addEventListener('click', (e) => { e.preventDefault(); downloadBackup(); });
  document.getElementById('clearAllContentBtn').addEventListener('click', (e) => { e.preventDefault(); clearAllContent(); });
  document.getElementById('restoreDatabaseBtn').addEventListener('click', (e) => { e.preventDefault(); document.getElementById('restoreBackupFile').click(); });
  document.getElementById('restoreBackupFile').addEventListener('change', (e) => { const file = e.target.files[0]; if (file) restoreDatabaseBackup(file); });
  document.getElementById('clearCacheBtn').addEventListener('click', (e) => { e.preventDefault(); clearCache(); });
  document.getElementById('resetDashboardBtn').addEventListener('click', (e) => { e.preventDefault(); if (confirm('Reset dashboard view and reload page?')) window.location.reload(); });

  document.getElementById('websiteLogo').addEventListener('change', (e) => {
    const file = e.target.files[0];
    const preview = document.getElementById('websiteLogoPreview');
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (event) => {
      preview.src = event.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  document.getElementById('adminProfilePicture').addEventListener('change', (e) => {
    const file = e.target.files[0];
    const preview = document.getElementById('adminProfilePreview');
    if (!file) { preview.style.display = 'none'; return; }
    const reader = new FileReader();
    reader.onload = (event) => {
      preview.src = event.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  document.getElementById('passwordFeedback').textContent = '';

  async function chooseSectionOptions(page) {
    const el = document.getElementById('videoSection');
    el.innerHTML = '';
    if (page === 'hack') {
      hackSections.forEach((item) => el.insertAdjacentHTML('beforeend', `<option value="${item.value}">${item.label}</option>`));
    } else if (page === 'news') {
      newsCategories.forEach((item) => el.insertAdjacentHTML('beforeend', `<option value="${item.value}">${item.label}</option>`));
    } else {
      el.insertAdjacentHTML('beforeend', `<option value="latest">Latest</option><option value="featured">Featured</option><option value="general">General</option>`);
    }
  }

  function notification(message, type = 'info') {
    if (!adminState.notifyUploads) return;
    const toast = document.createElement('div');
    toast.style.cssText = 'position:fixed;bottom:18px;right:18px;background:rgba(11,18,35,0.92);color:#fff;padding:10px 14px;border:1px solid rgba(0,212,255,0.4);border-radius:10px;box-shadow:0 6px 15px rgba(0,0,0,0.45);z-index:999;';
    toast.innerText = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2800);
  }

  function _adminNotificationStorageKey() { return 'cs_dream_new_content_notifications'; }
  function _adminNotificationSeenKey() { return 'cs_dream_new_content_seen'; }

  function registerNewContentNotification(item) {
    try {
      const existing = JSON.parse(localStorage.getItem(_adminNotificationStorageKey()) || '[]');
      const normalized = existing.filter((n) => n && n.id);
      const updated = normalized.concat(item).slice(-40); // keep recent 40
      localStorage.setItem(_adminNotificationStorageKey(), JSON.stringify(updated));
    } catch (err) { console.warn('Notification register failed', err); }
  }

  function markNewContentSeen(id) {
    try {
      const seen = new Set(JSON.parse(localStorage.getItem(_adminNotificationSeenKey()) || '[]'));
      if (id) seen.add(id);
      localStorage.setItem(_adminNotificationSeenKey(), JSON.stringify(Array.from(seen)));
    } catch (err) { console.warn('Mark notification seen failed', err); }
  }

  function updateDashboard() {
    const db = getAdminDb();
    const totalVideos = db.videos.length;
    const totalImages = db.news.length;
    const data = [
      {label:'Total videos', value:totalVideos, icon:'fas fa-film'},
      {label:'Total images', value:totalImages, icon:'fas fa-image'},
      {label:'All content', value:totalVideos + totalImages, icon:'fas fa-layer-group'},
      {label:'Latest activity', value:db.videos.length? 'Video':'Idle', icon:'fas fa-history'}
    ];

    const cardsContainer = document.getElementById('statCards');
    cardsContainer.innerHTML = '';
    data.forEach(item => {
      const card = document.createElement('article');
      card.className = 'stat-card';
      card.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;"><span class="label">${item.label}</span><i class="${item.icon}" style="color:var(--primary);"></i></div><div class="value">${item.value}</div>`;
      cardsContainer.appendChild(card);
    });

    const latestContainer = document.getElementById('latestUploads');
    latestContainer.innerHTML = '';
    const latest = [...db.videos, ...db.news].sort((a,b)=>b.uploadTimestamp-a.uploadTimestamp).slice(0,8);
    latest.forEach(item => {
      const type = item.videoUrl ? 'Video' : 'News/Image';
      const el = document.createElement('div');
      el.className='realtime-item';
      el.innerHTML = `<span>${type} • ${item.title || item.title || 'Untitled'}</span><small>${new Date(item.uploadTimestamp).toLocaleString()}</small>`;
      latestContainer.appendChild(el);
    });

    const activity = document.getElementById('recentActivity');
    activity.innerHTML='';
    [...db.videos, ...db.news].sort((a,b)=>b.uploadTimestamp-a.uploadTimestamp).slice(0,6).forEach(item => {
      const type = item.videoUrl ? '📹' : '📰';
      const line = document.createElement('div');
      line.className='realtime-item';
      line.innerHTML = `<span>${type} ${item.title || item.name || 'Untitled'} (${item.page || item.category || 'N/A'})</span><small>${getAgo(item.uploadTimestamp)}</small>`;
      activity.appendChild(line);
    });
  }

  async function saveFile(pathFolder, fileInput) {
    if (!fileInput || fileInput.files.length === 0) return '';

    const file = fileInput.files[0];
    const formData = new FormData();
    let action = 'uploadLogo'; // default
    if (pathFolder.includes('images')) {
      action = 'uploadImage';
    } else if (pathFolder.includes('profiles')) {
      action = 'uploadImage'; // profiles are also images
    }
    formData.append('action', action);
    formData.append(action === 'uploadImage' ? 'imageFile' : 'logoFile', file);

    try {
      const response = await fetch('admin.php', {
        method: 'POST',
        body: formData
      });

      if (!response.ok) {
        throw new Error(`Upload failed with status ${response.status}`);
      }

      const result = await response.json();
      if (result.status !== 'success') {
        throw new Error(result.message || 'Upload failed');
      }

      return result.url;
    } catch (err) {
      console.error('File upload failed:', err);
      notification('❌ File upload failed: ' + err.message, 'error');
      return '';
    }
  }

  async function runUploadVideo() {
    const videoFileInput = document.getElementById('videoFile');
    const url = await saveFile('uploads/videos', videoFileInput);
    const videoThumbnailInput = document.getElementById('videoThumbnail');
    const thumbPath = await saveFile('uploads/images', videoThumbnailInput);

    const entry = {
      title:document.getElementById('videoTitleField').value.trim() || 'Untitled Video',
      description:document.getElementById('videoDescription').value.trim() || 'No description',
      page:document.getElementById('videoPage').value,
      section:document.getElementById('videoSection').value || 'latest',
      videoUrl: url || '',
      thumbnailUrl: thumbPath || '',
      uploadTimestamp: Date.now(),
      views:0,likes:0,comments:[],shares:0,
      category: document.getElementById('videoCategory').value.trim() || document.getElementById('videoSection').value || 'general',
      status:'Published'
    };

    if (!entry.videoUrl) {
      notification('⚠️ Select a video file before upload', 'warn');
      return;
    }

    const saved = addVideoEntry(entry);
    notification(`✅ Video uploaded: ${saved.title}`);
    registerNewContentNotification({
      id: `video_${saved.id || Date.now()}`,
      contentType: 'video',
      title: saved.title,
      message: 'New tutorial video uploaded',
      thumbnailUrl: saved.thumbnailUrl || saved.videoUrl || '',
      page: saved.page,
      section: saved.section,
      url: `video-player-2.php?video=${encodeURIComponent(saved.videoUrl)}&title=${encodeURIComponent(saved.title)}`,
      timestamp: Date.now(),
    });
    clearUploadFields('video');
    updateDashboard();
    renderManageTable();
  }

  async function runUploadImage() {
    const imageFileInput = document.getElementById('imageFile');
    const path = await saveFile('uploads/images', imageFileInput);

    if (!path) { notification('⚠️ Select an image file', 'warn'); return; }

    const entry = {
      title:document.getElementById('imageTitle').value.trim() || 'Untitled Image',
      description:document.getElementById('imageDescription').value.trim() || 'No description available',
      imageUrl:path,
      category:document.getElementById('imageCategory').value,
      page:'news', // force news section only to avoid home/all videos picks
      uploadTimestamp:Date.now(),
      status:'Published'
    };

    addNewsEntry(entry);
    notification(`✅ Image uploaded: ${entry.title}`);
    registerNewContentNotification({
      id: `image_${Date.now()}`,
      contentType: 'image',
      title: entry.title,
      message: 'New image added to news section',
      thumbnailUrl: entry.imageUrl,
      page: entry.page,
      section: entry.category || '',
      url: entry.page === 'news' ? 'news-section.php' : (entry.page === 'home' ? 'home.php' : 'news-section.php'),
      timestamp: Date.now(),
    });
    clearUploadFields('image');
    updateDashboard();
    renderManageTable();
  }

  function clearUploadFields(type) {
    if (type === 'video') {
      document.getElementById('videoFile').value=''; document.getElementById('videoTitleField').value='';
      document.getElementById('videoThumbnail').value=''; document.getElementById('videoDescription').value='';
      document.getElementById('videoCategory').value='';
    } else {
      document.getElementById('imageFile').value=''; document.getElementById('imageTitle').value='';
      document.getElementById('imageDescription').value='';
    }
  }

  function previewItem(item) {
    if (item.videoUrl) {
      const url = item.videoUrl;
      const player = 'video-player-2.php';
      const params = new URLSearchParams({ video: url, title: item.title, category: item.category || '', description: item.description || '', uploadDate: formatUploadTime(item.uploadTimestamp), views: item.views||0, duration: item.duration || '00:00', page: item.page });
      window.open(`${player}?${params.toString()}`,'_blank');
    } else {
      alert('Preview for image content is available on target pages where image cards are shown.');
    }
  }

  function populateEditFields(item, type) {
    if (type === 'video') {
      document.getElementById('videoTitleField').value = item.title;
      document.getElementById('videoDescription').value = item.description;
      document.getElementById('videoPage').value = item.page;
      document.getElementById('videoSection').value = item.section;
      document.getElementById('videoCategory').value = item.category || item.section || '';
      adminState.selectedItemId = item.id;
      adminState.selectedType = 'video';
      document.getElementById('uploadVideoBtn').textContent = 'Update Video';
    } else {
      document.getElementById('imageTitle').value = item.title;
      document.getElementById('imageDescription').value = item.description || '';
      document.getElementById('imagePage').value = item.page;
      document.getElementById('imageCategory').value = item.category;
      adminState.selectedItemId = item.id;
      adminState.selectedType = 'news';
      document.getElementById('uploadImageBtn').textContent = 'Update Image';
    }
  }

  async function applyUpdate() {
    const type = adminState.selectedType;
    const id = adminState.selectedItemId;
    if (!type || !id) return;

    if (type === 'video') {
      const existing = getAdminDb().videos.find(v=>v.id===id);
      if (!existing) return;
      const updated = {
        title:document.getElementById('videoTitleField').value.trim() || existing.title,
        description:document.getElementById('videoDescription').value.trim() || existing.description,
        page:document.getElementById('videoPage').value,
        section:document.getElementById('videoSection').value,
        category:document.getElementById('videoCategory').value.trim() || document.getElementById('videoSection').value || existing.category,
        uploadTimestamp:existing.uploadTimestamp,
      };
      updateVideoEntry(id, updated);
      notification('🛠️ Video updated successfully');
      adminState.selectedItemId = null; adminState.selectedType = null;
      document.getElementById('uploadVideoBtn').textContent = 'Upload Video';
    } else {
      const existing = getAdminDb().news.find(n=>n.id===id);
      if (!existing) return;
      updateNewsEntry(id, {
        title:document.getElementById('imageTitle').value.trim() || existing.title,
        category:document.getElementById('imageCategory').value,
        page:document.getElementById('imagePage').value,
        imageUrl:existing.imageUrl,
      });
      notification('🛠️ Image metadata updated');
      adminState.selectedItemId = null; adminState.selectedType = null;
      document.getElementById('uploadImageBtn').textContent = 'Upload Image';
    }

    updateDashboard();
    renderManageTable();
  }

  function deleteEntry(id, type) {
    if (!confirm('Delete this content?')) return;
    if (type === 'video') deleteVideoEntry(id); else deleteNewsEntry(id);
    renderManageTable();
    updateDashboard();
    notification('🗑️ Content deleted');
  }

  function renderManageTable() {
    const db = getAdminDb();
    const query = document.getElementById('searchInput').value.toLowerCase();
    const filterType = document.getElementById('filterType').value;
    const order = document.getElementById('filterOrder').value;

    let entries = [];
    if (filterType !== 'news') entries = entries.concat(db.videos.map(v=>({ ...v, contentType:'video' })));
    if (filterType !== 'videos') entries = entries.concat(db.news.map(n=>({ ...n, contentType:'news' })));

    entries = entries.filter(item => {
      if (!query) return true;
      return (item.title && item.title.toLowerCase().includes(query)) ||
             (item.page && item.page.toLowerCase().includes(query)) ||
             (item.category && item.category.toLowerCase().includes(query));
    });

    entries.sort((a,b)=> order==='newest' ? b.uploadTimestamp-a.uploadTimestamp : a.uploadTimestamp-b.uploadTimestamp);

    const body = document.getElementById('contentTableBody');
    body.innerHTML = '';

    if (entries.length === 0) {
      body.innerHTML = '<tr><td colspan="9" style="text-align:center;opacity:.8;">No content found.</td></tr>';
      return;
    }

    entries.forEach(item => {
      const row = document.createElement('tr');
      const type = item.contentType === 'video' ? 'Video' : 'Image';
      const section = item.section || item.category || '-';
      const uploaded = new Date(item.uploadTimestamp).toLocaleString();
      const views = item.views || '-';
      const likes = item.likes || '-';
      const comments = item.comments ? item.comments.length : '-';

      row.innerHTML = `
        <td>${type}</td>
        <td>${item.title || 'Untitled'}</td>
        <td>${item.page || '-'}</td>
        <td>${section}</td>
        <td>${uploaded}</td>
        <td>${views}</td>
        <td>${likes}</td>
        <td>${comments}</td>
        <td>
          <button class="action-btn preview" data-id="${item.id}">Preview</button>
          <button class="action-btn edit" data-id="${item.id}">Edit</button>
          <button class="action-btn update" data-id="${item.id}">Update</button>
          <button class="action-btn delete" data-id="${item.id}">Delete</button>
        </td>
      `;

      body.appendChild(row);

      row.querySelector('.preview').addEventListener('click', () => previewItem(item));
      row.querySelector('.edit').addEventListener('click', () => populateEditFields(item, item.contentType));
      row.querySelector('.update').addEventListener('click', () => { adminState.selectedItemId = item.id; adminState.selectedType = item.contentType; applyUpdate(); });
      row.querySelector('.delete').addEventListener('click', () => deleteEntry(item.id, item.contentType));
    });
  }

  function renderAnalytics() {
    const db = getAdminDb();
    const totalVideos = db.videos.length;
    const totalNews = db.news.length;
    const totalViews = db.videos.reduce((sum,v)=>sum+(Number(v.views)||0),0);
    const topVideo = [...db.videos].sort((a,b)=> Number(b.views||0) - Number(a.views||0))[0] || null;

    const summary = document.getElementById('analyticsSummary');
    summary.innerHTML = '';
    const items = [
      { label:'Total videos', value:totalVideos },
      { label:'Total images', value:totalNews },
      { label:'Total views', value:totalViews },
      { label:'Top video', value:topVideo ? topVideo.title : 'N/A' }
    ];
    items.forEach(item => {
      const c = document.createElement('div'); c.className='stat-card'; c.innerHTML = `<div class="label">${item.label}</div><div class="value">${item.value}</div>`;
      summary.appendChild(c);
    });

    const trends = document.getElementById('analyticsTrends');
    trends.innerHTML = '';

    const newest = [...db.videos, ...db.news].sort((a,b)=>b.uploadTimestamp-a.uploadTimestamp).slice(0,5);
    newest.forEach(item => {
      const it = document.createElement('div'); it.className='realtime-item'; it.innerHTML=`<span>${item.title || 'Untitled'} <span class="tag">${item.contentType=== 'video' ? 'Video' : 'News'}</span></span><small>${getAgo(item.uploadTimestamp)}</small>`;
      trends.appendChild(it);
    });
  }

  function switchTab(tabId) {
    document.querySelectorAll('.layer').forEach(layer => layer.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    document.querySelectorAll('.sidebar .nav-link').forEach(link => link.classList.toggle('active', link.dataset.tab === tabId));
    if (tabId === 'analytics') renderAnalytics();
  }

  document.querySelectorAll('.sidebar .nav-link').forEach(link => {
    link.addEventListener('click', () => switchTab(link.dataset.tab));
  });

  document.getElementById('videoPage').addEventListener('change', (e)=>chooseSectionOptions(e.target.value));
  document.getElementById('uploadVideoBtn').addEventListener('click', async (e) => {
    e.preventDefault();
    if (adminState.selectedItemId && adminState.selectedType === 'video') {
      await applyUpdate();
    } else {
      await runUploadVideo();
    }
  });
  document.getElementById('imageFile').addEventListener('change', (e) => {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    if (file) {
      const reader = new FileReader();
      reader.onload = (e) => {
        preview.src = e.target.result;
        preview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      preview.style.display = 'none';
    }
  });

  document.getElementById('uploadImageBtn').addEventListener('click', async (e) => {
    e.preventDefault();
    if (adminState.selectedItemId && adminState.selectedType === 'news') {
      await applyUpdate();
    } else {
      await runUploadImage();
    }
  });

  ['searchInput','filterType','filterOrder'].forEach(id => {
    document.getElementById(id).addEventListener('input', renderManageTable);
  });


  // Logout button handler
  document.getElementById('logoutBtn').addEventListener('click', () => {
    clearAdminAuthentication();
    window.location.href = 'home.php';
  });
  </script>
</body>
</html>
