<?php
require_once 'db_config.php';
require_once 'compatibility.php';
$pageTitle = 'Build Your PC - PC Part Sniper';
$isLoggedInUser = isLoggedIn();

$buildId = $_GET['build_id'] ?? null;
$build = null;
$buildParts = [];
$totalPrice = 0;
$compatibilityResult = null;

if ($buildId && $buildId !== 'temp') {
    $build = fetchOne("SELECT * FROM builds WHERE build_id = ?", [$buildId]);
    if ($build) {
        $buildParts = fetchAll("SELECT bp.*, p.*, 
            (SELECT pp.price FROM part_prices pp WHERE pp.part_id = p.part_id ORDER BY pp.price ASC LIMIT 1) as best_price,
            (SELECT m.merchant_name FROM part_prices pp JOIN merchants m ON pp.merchant_id = m.merchant_id WHERE pp.part_id = p.part_id ORDER BY pp.price ASC LIMIT 1) as best_merchant
            FROM build_parts bp
            JOIN parts p ON bp.part_id = p.part_id
            WHERE bp.build_id = ?", [$buildId]);
        foreach ($buildParts as $part) {
            $totalPrice += $part['best_price'] ?? $part['price'] ?? 0;
        }
        if (!empty($buildParts)) {
            $compatibilityResult = checkCompatibility($buildParts);
        }
    }
}

if (!empty($_SESSION['temp_build_parts']) && is_array($_SESSION['temp_build_parts'])) {
    $tempIds = array_values($_SESSION['temp_build_parts']);
    if (!empty($tempIds)) {
        $tempParts = fetchAll("SELECT p.*, 
            (SELECT pp.price FROM part_prices pp WHERE pp.part_id = p.part_id ORDER BY pp.price ASC LIMIT 1) as best_price,
            (SELECT m.merchant_name FROM part_prices pp JOIN merchants m ON pp.merchant_id = m.merchant_id WHERE pp.part_id = p.part_id ORDER BY pp.price ASC LIMIT 1) as best_merchant
            FROM parts p WHERE p.part_id IN (" . implode(',', array_map('intval', $tempIds)) . ")");
        $buildParts = [];
        $totalPrice = 0;
        foreach ($_SESSION['temp_build_parts'] as $category => $partId) {
            foreach ($tempParts as $part) {
                if ((int) $part['part_id'] === (int) $partId) {
                    $part['category'] = $category;
                    $part['build_part_id'] = 0;
                    $buildParts[] = $part;
                    $totalPrice += $part['best_price'] ?? $part['price'] ?? 0;
                    break;
                }
            }
        }
        if (!empty($buildParts)) {
            $compatibilityResult = checkCompatibility($buildParts);
        }
    }
}

$categories = ['CPU', 'GPU', 'Motherboard', 'RAM', 'Storage', 'PSU', 'Case', 'Cooling'];

include 'includes/header.php';
?>

<div class="container">
    <h1 class="section-title"><?php echo __('build_pc'); ?></h1>

    <?php if ($isLoggedInUser): ?>
    <div class="build-section" style="margin-bottom: 2rem;">
        <h2>AI Build Helper</h2>
        <p style="color: var(--text-secondary); margin-bottom: 1rem;">Tell the assistant your budget and goal, and it will suggest a PC build.</p>
        <textarea id="aiPrompt" rows="4" style="width: 100%; margin-bottom: 1rem;" placeholder="Example: I want a $1200 gaming PC for 1440p gaming."></textarea>
        <button class="btn" onclick="askAiHelper()">Get AI Build Advice</button>
        <div id="aiResponse" style="margin-top: 1rem; white-space: pre-wrap; color: var(--text);"></div>
    </div>
    <?php else: ?>
    <div class="alert alert-error" style="margin-bottom: 2rem;">
        Please <a href="/login.php" style="text-decoration: underline; color: var(--highlight);">log in</a> to use the AI build helper.
    </div>
    <?php endif; ?>
    
    <div class="build-layout">
        <div class="build-main">
            <?php if ($build): ?>
                <div class="build-section">
                    <h2><?php echo htmlspecialchars($build['build_name']); ?></h2>
                    <p style="color: var(--text-secondary);"><?php echo htmlspecialchars($build['description'] ?? ''); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="build-section">
                <h3>Selected Components</h3>
                
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $categoryPart = null;
                    foreach ($buildParts as $part) {
                        if ($part['category'] === $cat) {
                            $categoryPart = $part;
                            break;
                        }
                    }
                    ?>
                    
                    <?php if ($categoryPart): ?>
                        <?php
                        $partCompat = $compatibilityResult['part_compatibility'][$categoryPart['part_id']] ?? ['compatible' => true, 'issues' => []];
                        $compatClass = $partCompat['compatible'] ? 'compatible' : 'incompatible';
                        $displayPrice = $categoryPart['best_price'] ?? $categoryPart['price'] ?? 0;
                        $displayMerchant = $categoryPart['best_merchant'] ?? 'N/A';
                        $isTemp = ((int)($categoryPart['build_part_id'] ?? 0)) === 0;
                        ?>
                        <div class="build-item-wide <?php echo $compatClass; ?>">
                            <div class="part-category"><strong><?php echo $cat; ?></strong></div>
                            <div class="part-image" style="width: 60px; height: 60px;">
                                <?php if (!empty($categoryPart['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($categoryPart['image_url']); ?>" alt="<?php echo htmlspecialchars($categoryPart['part_name']); ?>" style="width: 100%; height: 100%; object-fit: contain;">
                                <?php else: ?>
                                    <div class="no-image">📦</div>
                                <?php endif; ?>
                            </div>
                            <div class="part-info">
                                <div class="part-name"><strong><?php echo htmlspecialchars($categoryPart['part_name']); ?></strong></div>
                                <div class="part-brand"><?php echo htmlspecialchars($categoryPart['brand']); ?></div>
                                <?php if (!empty($partCompat['issues'])): ?>
                                    <div class="part-issues">
                                        <?php foreach ($partCompat['issues'] as $issue): ?>
                                            <div>⚠ <?php echo htmlspecialchars($issue); ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="part-price">
                                <div class="price-amount"><?php echo formatCurrency($displayPrice); ?></div>
                                <div class="price-vendor"><?php echo htmlspecialchars($displayMerchant); ?></div>
                            </div>
                            <div class="part-actions">
                                <a href="/parts.php?category=<?php echo urlencode($cat); ?><?php echo $buildId && $buildId !== 'temp' ? '&build_id=' . $buildId : ''; ?>" class="btn btn-secondary">Change</a>
                                <?php if ($isTemp): ?>
                                    <button type="button" onclick="removeTempPart('<?php echo htmlspecialchars($categoryPart['category']); ?>')" class="btn-remove" title="Remove part">✕</button>
                                <?php else: ?>
                                    <button type="button" onclick="removeSavedPart(<?php echo (int) $categoryPart['build_part_id']; ?>, '<?php echo htmlspecialchars($categoryPart['category']); ?>', <?php echo (int) $buildId; ?>)" class="btn-remove" title="Remove part">✕</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="build-item-compact">
                            <div style="min-width: 100px;"><strong style="color: var(--text-secondary);"><?php echo $cat; ?></strong></div>
                            <div style="flex: 1;"><span style="color: var(--text-secondary);">Not selected</span></div>
                            <div>
                                <a href="/parts.php?category=<?php echo urlencode($cat); ?><?php echo $buildId && $buildId !== 'temp' ? '&build_id=' . $buildId : ''; ?>" class="btn" style="padding: 0.5rem 1rem; font-size: 0.9rem;">Choose</a>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <div class="build-section">
                <button class="btn btn-secondary" type="button" onclick="clearAllParts()" style="width: 100%;">Clear All Parts</button>
            </div>
            
            <?php if (!empty($buildParts) && $compatibilityResult): ?>
                <div class="build-section">
                    <h3>Compatibility Check</h3>
                    <?php if ($compatibilityResult['overall_compatible']): ?>
                        <div class="alert alert-success"><strong>✓ All parts are compatible!</strong></div>
                    <?php else: ?>
                        <div class="alert alert-error">
                            <strong>⚠ Compatibility Issues Found:</strong>
                            <ul style="margin-top: 0.5rem; margin-left: 1.5rem;">
                                <?php foreach ($compatibilityResult['issues'] as $issue): ?>
                                    <li><?php echo htmlspecialchars($issue); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="build-sidebar">
            <div class="build-summary">
                <h3>Build Summary</h3>
                <div style="margin: 1.5rem 0;">
                    <p style="color: var(--text-secondary);">Total Components</p>
                    <p style="font-size: 1.5rem; font-weight: bold;"><?php echo count($buildParts); ?> / 8</p>
                </div>
                <div style="margin: 1.5rem 0;">
                    <p style="color: var(--text-secondary);">Estimated Total</p>
                    <div class="total-price"><?php echo formatCurrency($totalPrice); ?></div>
                </div>
                
                <?php if (!empty($buildParts) && $buildId && $buildId !== 'temp'): ?>
                    <a href="/checkout.php?build_id=<?php echo $buildId; ?>" class="btn" style="width: 100%; margin-bottom: 1rem;">Proceed to Checkout</a>
                <?php endif; ?>
                
                <?php if (!isLoggedIn()): ?>
                    <div class="alert alert-error" style="margin-top: 1rem; text-align: center;">
                        <a href="/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" style="color: var(--highlight); text-decoration: underline;">Login</a> to save your build
                    </div>
                <?php else: ?>
                <form method="POST" action="/api/save_build.php" style="margin-top: 1rem;">
                    <?php if ($buildId && $buildId !== 'temp'): ?>
                        <input type="hidden" name="build_id" value="<?php echo $buildId; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Build Name</label>
                        <input type="text" name="build_name" value="<?php echo htmlspecialchars($build['build_name'] ?? ''); ?>" placeholder="My Gaming PC" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3" placeholder="Build description..."><?php echo htmlspecialchars($build['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_public" value="1" <?php echo ($build['is_public'] ?? 0) ? 'checked' : ''; ?>>
                            Make build public
                        </label>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Save Build</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
async function askAiHelper() {
    const prompt = document.getElementById('aiPrompt').value.trim();
    const output = document.getElementById('aiResponse');
    if (!prompt) {
        output.textContent = 'Please enter what kind of PC you want to build.';
        return;
    }
    output.textContent = 'Thinking...';
    try {
        const response = await fetch('/api/groq_build_helper.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ prompt })
        });
        const data = await response.json();
        if (data.success && data.plan) {
            output.textContent = 'Applying build...';
            const apply = await fetch('/api/apply_ai_build.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ plan: data.plan, build_id: <?php echo json_encode($buildId); ?> })
            });
            const applyData = await apply.json();
            if (applyData.success) {
                window.location.href = '/build.php?build_id=' + applyData.build_id;
                return;
            }
            output.textContent = applyData.error || 'AI build could not be applied.';
            return;
        }
        output.textContent = data.error || 'AI request failed.';
    } catch (e) {
        output.textContent = 'AI request failed.';
    }
}
function removeTempPart(category) {
    fetch('/api/remove_from_build.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category: category })
    }).then(response => response.json()).then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Failed to remove part: ' + data.message);
        }
    }).catch(() => {
        alert('An error occurred while removing the part.');
    });
}
function removeSavedPart(buildPartId, category, buildId) {
    fetch('/api/remove_from_build.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ build_part_id: buildPartId, category: category, build_id: buildId })
    }).then(response => response.json()).then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Failed to remove part: ' + data.message);
        }
    }).catch(() => {
        alert('An error occurred while removing the part.');
    });
}
function clearAllParts() {
    fetch('/api/clear_build.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' }
    }).then(response => response.json()).then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Failed to clear build: ' + data.message);
        }
    }).catch(() => {
        alert('An error occurred while clearing the build.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>