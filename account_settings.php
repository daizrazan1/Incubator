<?php
require_once 'db_config.php';
require_once 'includes/profile_helpers.php';
$pageTitle = 'Account Settings - PC Part Sniper';

if (!isLoggedIn()) {
    header('Location: /login.php?redirect=' . urlencode('/account_settings.php'));
    exit;
}

$user = getCurrentUser();

$error = $_GET['error'] ?? '';
$updated = isset($_GET['updated']) || isset($_GET['error']) === false && isset($_GET['updated']);

include 'includes/header.php';
?>

<div class="container">
    <div class="build-section" style="max-width: 640px; margin: 0 auto;">
        <h2>Account Settings</h2>

        <?php if ($error === 'username'): ?>
            <div class="alert alert-error" style="margin-bottom: 1rem;">That username is already taken. Please choose another.</div>
        <?php elseif ($error === '1'): ?>
            <div class="alert alert-error" style="margin-bottom: 1rem;">Something went wrong. Please try again.</div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success" style="margin-bottom: 1rem;">Your settings have been saved.</div>
        <?php endif; ?>

        <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem;">
            <img src="<?php echo htmlspecialchars(getProfileImageUrl($user ?? [])); ?>"
                 alt="Profile picture"
                 style="width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent);">
            <div>
                <strong style="font-size: 1.1rem;"><?php echo htmlspecialchars($user['username'] ?? ''); ?></strong><br>
                <span style="color: var(--text-secondary);"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span>
            </div>
        </div>

        <form method="POST" action="/save_account_settings.php">
            <div style="margin-bottom: 1.25rem;">
                <label style="display:block; margin-bottom: .5rem; font-weight: 500;">Username</label>
                <input type="text" name="username"
                       value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>"
                       required style="width:100%;">
            </div>
            <div style="margin-bottom: 1.25rem;">
                <label style="display:block; margin-bottom: .5rem; font-weight: 500;">Profile Picture URL</label>
                <input type="url" name="profile_image_url"
                       value="<?php echo htmlspecialchars($user['profile_image_url'] ?? ''); ?>"
                       placeholder="https://example.com/photo.jpg" style="width:100%;">
                <small style="color: var(--text-secondary);">Paste a direct link to any image. Leave blank to keep the current picture.</small>
            </div>
            <button type="submit" class="btn">Save Changes</button>
            <a href="/profile.php" class="btn btn-secondary" style="margin-left: 1rem;">Cancel</a>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
