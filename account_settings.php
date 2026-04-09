<?php
require_once 'db_config.php';
require_once 'includes/profile_helpers.php';
$pageTitle = 'Account Settings - PC Part Sniper';

if (!isLoggedIn()) {
    header('Location: /login.php?redirect=' . urlencode('/account_settings.php'));
    exit;
}

$user = getCurrentUser();
$currentImage = fetchOne("SELECT profile_image_url FROM users WHERE user_id = ?", [$_SESSION['user_id']]);

include 'includes/header.php';
?>

<div class="container">
    <div class="build-section" style="max-width: 640px; margin: 0 auto;">
        <h2>Account Settings</h2>
        <form method="POST" action="/save_account_settings.php" enctype="multipart/form-data">
            <div style="margin-bottom: 1rem;">
                <label style="display:block; margin-bottom: .5rem;">Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required style="width:100%;">
            </div>
            <div style="margin-bottom: 1rem;">
                <label style="display:block; margin-bottom: .5rem;">Image URL</label>
                <input type="url" name="profile_image_url" value="<?php echo htmlspecialchars($currentImage['profile_image_url'] ?? ''); ?>" placeholder="https://example.com/photo.jpg" style="width:100%;">
            </div>
            <div style="margin-bottom: 1rem;">
                <label style="display:block; margin-bottom: .5rem;">Profile Picture</label>
                <input type="file" name="profile_image" accept="image/*" style="width:100%;">
            </div>
            <div style="display:flex; align-items:center; gap:1rem; margin-bottom: 1rem;">
                <img src="<?php echo htmlspecialchars(getProfileImageUrl($user ?? [])); ?>" alt="Current profile picture" style="width:72px; height:72px; border-radius:50%; object-fit:cover;">
                <span style="color: var(--text-secondary);">Current picture</span>
            </div>
            <button type="submit" class="btn">Save Changes</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>