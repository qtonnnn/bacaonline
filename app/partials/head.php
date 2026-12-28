<?php
declare(strict_types=1);

$appName = (string) config('app_name', 'AryaBook');
$pageTitle = $title ?? ($appName . ' · ' . config('app_tagline', 'Baca Online Elegan'));
$metaDescription = $description ?? (string) config('default_description', '');
$metaOgType = $ogType ?? 'website';
$metaRobots = $robots ?? '';
$basePath = $basePath ?? '';
$fontsUrl = $fontsUrl ?? 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap';
$includeStyleCss = $includeStyleCss ?? true;
$includeAppJs = $includeAppJs ?? true;
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= e($metaDescription) ?>">
<?php if ($metaRobots !== ''): ?>
<meta name="robots" content="<?= e($metaRobots) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($metaOgType) ?>">
<meta property="og:locale" content="<?= e((string) config('locale', 'id_ID')) ?>">
<meta property="og:site_name" content="<?= e($appName) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription) ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDescription) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg', $basePath)) ?>">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= e($fontsUrl) ?>" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<?php if ($includeStyleCss): ?>
<link rel="stylesheet" href="<?= e(asset('style.css', $basePath)) ?>">
<?php endif; ?>
<?php if ($includeAppJs):
    $headUser = current_user();
    $headSession = $headUser !== null ? [
        'id' => (int) $headUser['id'],
        'name' => (string) $headUser['name'],
        'role' => (string) ($headUser['role'] ?? 'user'),
        'membership' => (string) ($headUser['membership_status'] ?? 'gratis'),
        'membershipExpiresAt' => $headUser['membership_expires_at'] ?? null,
    ] : null;
    $headCollection = [];
    if ($headUser !== null) {
        try {
            foreach (fetch_user_collections((int) $headUser['id']) as $collectionRow) {
                $headCollection[] = [
                    'id' => (string) ($collectionRow['slug'] ?? ''),
                    'dbId' => (int) ($collectionRow['book_id'] ?? 0),
                    'collectionStatus' => (string) ($collectionRow['collection_status'] ?? 'ingin'),
                    'progress' => (int) ($collectionRow['progress'] ?? 0),
                ];
            }
        } catch (Throwable $error) {
            $headCollection = [];
        }
    }
?>
<script>
window.ARYABOOK_SESSION = <?= json_encode($headSession, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.ARYABOOK_COLLECTION = <?= json_encode($headCollection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.ARYABOOK_CSRF = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= e(asset('app.js', $basePath)) ?>" defer></script>
<?php endif; ?>
