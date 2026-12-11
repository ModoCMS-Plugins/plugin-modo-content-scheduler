<?php
/**
 * Plugin Name: Modo Content Scheduler
 * Description: Bloki treści wyświetlane tylko w wybranych datach — shortcode, podgląd w panelu i czyszczenie cache.
 * Version: 1.0.1
 * Author: multicolor-rgb
 * Author URI: https://ko-fi.com/multicolorplugins
 * Plugin URI: https://github.com/ModoCMS-Plugins/plugin-modo-content-scheduler
 * Text Domain: modo-content-scheduler
 * Credits: DisplayOnDate by risingisland (functional inspiration).
 *
 * @package ModoContentScheduler
 */

declare(strict_types=1);

if (!defined('MODO_SCHED_VERSION')) {
    define('MODO_SCHED_VERSION', '1.0.1');
    define('MODO_SCHED_ID', 'modo-content-scheduler');
    define('MODO_SCHED_DIR', __DIR__);
}

if (!class_exists('ModoSched_I18n')) {
    final class ModoSched_I18n
    {
        /** @var array<string,array<string,string>> */
        private static array $dictionaries = [];
        /** @var array<string,bool> */
        private static array $loaded = [];

        public static function locale(): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true && class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getAdminLocale();
            }
            if (class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getLocale();
            }
            return 'en';
        }

        /** @return array<string,string> */
        private static function dictionary(string $locale): array
        {
            $locale = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', $locale));
            if ($locale === '') {
                $locale = 'en';
            }
            if (isset(self::$loaded[$locale])) {
                return self::$dictionaries[$locale] ?? [];
            }
            $data = [];
            $directories = [MODO_SCHED_DIR . '/assets/lang/', MODO_SCHED_DIR . '/lang/'];
            $candidates = [$locale];
            if (strlen($locale) > 2) {
                $candidates[] = substr($locale, 0, 2);
            }
            $candidates[] = 'en';
            foreach ($candidates as $candidate) {
                foreach ($directories as $directory) {
                    $file = $directory . $candidate . '.php';
                    if (!is_file($file)) {
                        continue;
                    }
                    $tmp = include $file;
                    if (is_array($tmp)) {
                        $data += $tmp;
                    }
                    break;
                }
            }
            self::$loaded[$locale] = true;
            self::$dictionaries[$locale] = $data;
            return $data;
        }

        /** @param array<int,string|int|float> $args */
        public static function t(string $key, array $args = []): string
        {
            $dictionary = self::dictionary(self::locale());
            $value = isset($dictionary[$key]) && is_string($dictionary[$key]) && $dictionary[$key] !== ''
                ? $dictionary[$key]
                : $key;
            if ($args !== []) {
                try {
                    $value = vsprintf($value, $args);
                } catch (\Throwable $e) {
                    $value = $key;
                }
            }
            return $value;
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoSched')) {
    final class ModoSched
    {
        public const ID = MODO_SCHED_ID;
        public const VERSION = MODO_SCHED_VERSION;
        public const TABLE = 'modo_schedule_blocks';
        public const SCHEMA_VERSION = '1';

        private static bool $booted = false;

        public static function init(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;
            ModoSched_Repo::ensureTables();

            if (function_exists('register_plugin')) {
                register_plugin(
                    self::ID,
                    'Modo Content Scheduler',
                    self::VERSION,
                    'multicolor-rgb',
                    'https://ko-fi.com/multicolorplugins',
                    self::t('Schedule content blocks by start and end date.'),
                    'settings',
                    'ModoSched_Admin::render'
                );
            }
            if (defined('IN_ADMIN') && IN_ADMIN === true
                && function_exists('createSideMenu')
                && class_exists('\Core\Auth')
                && \Core\Auth::can('manage_settings')) {
                createSideMenu(
                    self::ID,
                    self::t('Content Scheduler'),
                    self::ID,
                    '<svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zm3-7h2v2H8v-2zm4 0h2v2h-2v-2z"/></svg>'
                );
            }

            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                ModoSched_Admin::init();
            } elseif (class_exists('\Core\Hooks')) {
                \Core\Hooks::addFilter('the_content', [ModoSched_Frontend::class, 'filterContent'], 20);
            }
        }

        public static function assetUrl(string $file): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            return $base . '/plugins/' . self::ID . '/assets/' . ltrim($file, '/') . '?v=' . rawurlencode(self::VERSION);
        }

        public static function adminUrl(string $query = ''): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            $url = $base . '/admin/plugins.php?id=' . urlencode(self::ID);
            return $query !== '' ? $url . '&' . ltrim($query, '&') : $url;
        }

        public static function purgeCache(): void
        {
            if (class_exists('\Core\PageCache')) {
                try {
                    \Core\PageCache::purge();
                } catch (\Throwable $e) {
                    // Best effort.
                }
            }
        }

        public static function t(string $key, array $args = []): string
        {
            return ModoSched_I18n::t($key, $args);
        }

        public static function e(string $key, array $args = []): void
        {
            ModoSched_I18n::e($key, $args);
        }

        public static function log(\Throwable $e, string $context = ''): void
        {
            $message = trim($context . ' ' . $e->getMessage());
            if ($message !== '') {
                error_log('[Modo Content Scheduler] ' . $message);
            }
        }
    }
}

if (!class_exists('ModoSched_Repo')) {
    final class ModoSched_Repo
    {
        private static bool $schemaChecked = false;

        public static function db(): ?\PDO
        {
            try {
                return \Core\Database::getConnection();
            } catch (\Throwable $e) {
                ModoSched::log($e, 'DB connection failed');
                return null;
            }
        }

        public static function ensureTables(): void
        {
            if (self::$schemaChecked) {
                return;
            }
            self::$schemaChecked = true;
            $db = self::db();
            if (!$db) {
                return;
            }
            try {
                $db->exec("CREATE TABLE IF NOT EXISTS " . ModoSched::TABLE . " (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    block_key TEXT NOT NULL UNIQUE,
                    title TEXT,
                    content TEXT,
                    start_at DATETIME,
                    end_at DATETIME,
                    status TEXT NOT NULL DEFAULT 'active',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");
                $db->exec("CREATE INDEX IF NOT EXISTS idx_msched_dates ON " . ModoSched::TABLE . "(status, start_at, end_at)");
            } catch (\Throwable $e) {
                ModoSched::log($e, 'Schema creation failed');
            }
        }

        /** @return array<int,array<string,mixed>> */
        public static function all(): array
        {
            $db = self::db();
            if (!$db) {
                return [];
            }
            try {
                return $db->query("SELECT * FROM " . ModoSched::TABLE . " ORDER BY id DESC")->fetchAll() ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        }

        /** @return array<string,mixed>|null */
        public static function find(int $id): ?array
        {
            $db = self::db();
            if (!$db || $id <= 0) {
                return null;
            }
            try {
                $stmt = $db->prepare("SELECT * FROM " . ModoSched::TABLE . " WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $id]);
                return $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        /** @return array<string,mixed>|null */
        public static function findByKey(string $key): ?array
        {
            $db = self::db();
            if (!$db || $key === '') {
                return null;
            }
            try {
                $stmt = $db->prepare("SELECT * FROM " . ModoSched::TABLE . " WHERE block_key = :k LIMIT 1");
                $stmt->execute([':k' => $key]);
                return $stmt->fetch() ?: null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        public static function save(int $id, string $key, string $title, string $content, string $start, string $end, string $status): int
        {
            $db = self::db();
            if (!$db) {
                return 0;
            }
            try {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE " . ModoSched::TABLE . " SET block_key = :k, title = :t, content = :c,
                        start_at = :s, end_at = :e, status = :st, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                    $stmt->execute([':k' => $key, ':t' => $title, ':c' => $content, ':s' => $start !== '' ? $start : null, ':e' => $end !== '' ? $end : null, ':st' => $status, ':id' => $id]);
                    return $id;
                }
                $stmt = $db->prepare("INSERT INTO " . ModoSched::TABLE . " (block_key, title, content, start_at, end_at, status)
                    VALUES (:k, :t, :c, :s, :e, :st)");
                $stmt->execute([':k' => $key, ':t' => $title, ':c' => $content, ':s' => $start !== '' ? $start : null, ':e' => $end !== '' ? $end : null, ':st' => $status]);
                return (int) $db->lastInsertId();
            } catch (\Throwable $e) {
                ModoSched::log($e, 'Save failed');
                return 0;
            }
        }

        public static function delete(int $id): bool
        {
            $db = self::db();
            if (!$db || $id <= 0) {
                return false;
            }
            try {
                $db->prepare("DELETE FROM " . ModoSched::TABLE . " WHERE id = :id")->execute([':id' => $id]);
                return true;
            } catch (\Throwable $e) {
                return false;
            }
        }

        public static function isActive(array $block, ?string $now = null): bool
        {
            if (($block['status'] ?? 'active') !== 'active') {
                return false;
            }
            $now = $now ?? date('Y-m-d H:i:s');
            $start = trim((string) ($block['start_at'] ?? ''));
            $end = trim((string) ($block['end_at'] ?? ''));
            if ($start !== '' && $now < $start) {
                return false;
            }
            if ($end !== '' && $now > $end) {
                return false;
            }
            return true;
        }
    }
}

if (!class_exists('ModoSched_Frontend')) {
    final class ModoSched_Frontend
    {
        public static function filterContent(string $content): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return $content;
            }
            if ($content === '' || stripos($content, '[modo_schedule') === false) {
                return $content;
            }

            // Inline ranged block: [modo_schedule from="..." to="..."]...[/modo_schedule]
            $content = (string) preg_replace_callback(
                '/\[modo_schedule\b(?=[^\]]*\b(?:from|to|start|end)\s*=)([^\]]*)\](.*?)\[\/modo_schedule\]/is',
                static function (array $m): string {
                    $attrs = self::parseAttributes((string) $m[1]);
                    if (self::rangeActive($attrs)) {
                        return (string) $m[2];
                    }
                    return (string) ($attrs['fallback'] ?? '');
                },
                $content
            );

            // Managed block: [modo_schedule id="promo"]
            $content = (string) preg_replace_callback(
                '/\[modo_schedule\b([^\]]*)\]/i',
                static function (array $m): string {
                    $attrs = self::parseAttributes((string) $m[1]);
                    $key = trim((string) ($attrs['id'] ?? $attrs['key'] ?? ''));
                    if ($key === '') {
                        return '';
                    }
                    $block = ModoSched_Repo::findByKey($key);
                    if ($block === null || !ModoSched_Repo::isActive($block)) {
                        return (string) ($attrs['fallback'] ?? '');
                    }
                    return (string) ($block['content'] ?? '');
                },
                $content
            );

            return $content;
        }

        /** @param array<string,string> $attrs */
        private static function rangeActive(array $attrs): bool
        {
            $now = time();
            $start = trim((string) ($attrs['from'] ?? $attrs['start'] ?? ''));
            $end = trim((string) ($attrs['to'] ?? $attrs['end'] ?? ''));
            if ($start !== '') {
                $ts = strtotime($start);
                if ($ts !== false && $now < $ts) {
                    return false;
                }
            }
            if ($end !== '') {
                $ts = strtotime($end);
                if ($ts !== false && $now > $ts + 86399) {
                    return false;
                }
            }
            return true;
        }

        /** @param array<string,string> $raw @return array<string,string> */
        private static function parseAttributes(string $raw): array
        {
            $attrs = [];
            if (preg_match_all('/([a-zA-Z0-9_\-]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s]+))/', $raw, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $value = $match[3] !== '' ? $match[3] : ($match[4] !== '' ? $match[4] : $match[5]);
                    $attrs[strtolower($match[1])] = $value;
                }
            }
            return $attrs;
        }
    }
}

if (!class_exists('ModoSched_Admin')) {
    final class ModoSched_Admin
    {
        public static function init(): void
        {
            ModoSched_Repo::ensureTables();
            self::handleActions();
            if (class_exists('\Core\Hooks')) {
                \Core\Hooks::addAction('admin_head', [self::class, 'headAssets']);
                \Core\Hooks::addAction('admin_footer', [self::class, 'footerAssets']);
            }
        }

        private static function handleActions(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::check()) {
                return;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['msched_action'])) {
                return;
            }
            if (($_GET['id'] ?? '') !== ModoSched::ID) {
                return;
            }
            if (!\Core\Auth::can('manage_settings')) {
                self::redirect('msched_view=list&msched_notice=capability');
            }
            if (!class_exists('\Core\Security') || !\Core\Security::verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
                self::redirect('msched_view=list&msched_notice=csrf');
            }

            $action = (string) $_POST['msched_action'];
            if ($action === 'save') {
                $id = (int) ($_POST['block_id'] ?? 0);
                $key = self::slug((string) ($_POST['block_key'] ?? ''));
                $title = trim(strip_tags((string) ($_POST['title'] ?? '')));
                $content = (string) ($_POST['content'] ?? '');
                $start = self::normalizeDate((string) ($_POST['start_at'] ?? ''));
                $end = self::normalizeDate((string) ($_POST['end_at'] ?? ''));
                $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                if ($key === '') {
                    self::redirect('msched_view=edit&msched_id=' . $id . '&msched_notice=key');
                }
                $existing = ModoSched_Repo::findByKey($key);
                if ($existing !== null && (int) $existing['id'] !== $id) {
                    self::redirect('msched_view=edit&msched_id=' . $id . '&msched_notice=exists');
                }
                $saved = ModoSched_Repo::save($id, $key, $title, $content, $start, $end, $status);
                if ($saved <= 0) {
                    self::redirect('msched_view=list&msched_notice=error');
                }
                self::audit('modo_sched.save', 'block:' . $saved);
                ModoSched::purgeCache();
                self::redirect('msched_view=list&msched_notice=saved');
            }
            if ($action === 'delete') {
                $id = (int) ($_POST['block_id'] ?? 0);
                ModoSched_Repo::delete($id);
                self::audit('modo_sched.delete', 'block:' . $id);
                ModoSched::purgeCache();
                self::redirect('msched_view=list&msched_notice=deleted');
            }
            if ($action === 'purge') {
                ModoSched::purgeCache();
                self::redirect('msched_view=list&msched_notice=purged');
            }
        }

        public static function headAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoSched::ID) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoSched::assetUrl('admin.css')) . '">' . PHP_EOL;
        }

        public static function footerAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoSched::ID) {
                return;
            }
            echo '<script src="' . self::esc(ModoSched::assetUrl('admin.js')) . '" defer></script>' . PHP_EOL;
        }

        public static function render(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                echo '<div class="card"><p>' . self::esc(ModoSched::t('You do not have permission to manage scheduled content.')) . '</p></div>';
                return;
            }
            $view = (string) ($_GET['msched_view'] ?? 'list');
            if (!in_array($view, ['list', 'edit', 'help'], true)) {
                $view = 'list';
            }

            echo '<div class="msched-admin">';
            echo '<div class="page-header"><div><h1 class="page-title">' . self::esc(ModoSched::t('Modo Content Scheduler')) . '</h1>';
            echo '<p style="color:var(--text-muted);font-size:13px;margin:4px 0 0;">' . self::esc(ModoSched::t('Show content blocks only between selected dates.')) . '</p></div></div>';
            echo '<nav class="msched-tabs">';
            foreach (['list' => 'Blocks', 'help' => 'Help'] as $key => $label) {
                $active = $view === $key || ($key === 'list' && $view === 'edit') ? ' is-active' : '';
                echo '<a class="msched-tab' . $active . '" href="' . self::esc(ModoSched::adminUrl('msched_view=' . $key)) . '">' . self::esc(ModoSched::t($label)) . '</a>';
            }
            echo '</nav>';
            self::notice();
            if ($view === 'edit') {
                self::renderEditor();
            } elseif ($view === 'help') {
                self::renderHelp();
            } else {
                self::renderList();
            }
            echo '</div>';
        }

        private static function notice(): void
        {
            $notice = (string) ($_GET['msched_notice'] ?? '');
            if ($notice === '') {
                return;
            }
            $map = [
                'saved' => ['success', ModoSched::t('Saved.')],
                'deleted' => ['success', ModoSched::t('Deleted.')],
                'purged' => ['success', ModoSched::t('Page cache purged.')],
                'key' => ['error', ModoSched::t('A key is required.')],
                'exists' => ['error', ModoSched::t('This key is already in use.')],
                'csrf' => ['error', ModoSched::t('Invalid security token. Refresh the page and try again.')],
                'capability' => ['error', ModoSched::t('You do not have permission to manage scheduled content.')],
                'error' => ['error', ModoSched::t('The change could not be saved.')],
            ];
            [$type, $text] = $map[$notice] ?? ['info', $notice];
            echo '<div class="msched-notice msched-notice--' . self::esc($type) . '">' . self::esc($text) . '</div>';
        }

        private static function renderList(): void
        {
            $blocks = ModoSched_Repo::all();
            $now = date('Y-m-d H:i:s');
            echo '<div class="msched-toolbar"><h2>' . self::esc(ModoSched::t('Scheduled blocks')) . '</h2>';
            echo '<div class="msched-actions-inline">';
            echo '<form method="post" action="' . self::esc(ModoSched::adminUrl('msched_view=list')) . '">';
            echo '<input type="hidden" name="csrf_token" value="' . self::esc(\Core\Security::generateCsrfToken()) . '">';
            echo '<input type="hidden" name="msched_action" value="purge">';
            echo '<button class="btn btn-secondary" type="submit">' . self::esc(ModoSched::t('Purge cache')) . '</button></form>';
            echo '<a class="btn btn-primary" href="' . self::esc(ModoSched::adminUrl('msched_view=edit&msched_id=0')) . '">+ ' . self::esc(ModoSched::t('New block')) . '</a>';
            echo '</div></div>';

            if ($blocks === []) {
                echo '<div class="card msched-empty">' . self::esc(ModoSched::t('No scheduled blocks yet.')) . '</div>';
                return;
            }
            echo '<div class="card msched-table-card"><div class="msched-table-wrap"><table class="msched-table"><thead><tr>';
            echo '<th>' . self::esc(ModoSched::t('Key')) . '</th><th>' . self::esc(ModoSched::t('Title')) . '</th><th>' . self::esc(ModoSched::t('Window')) . '</th><th>' . self::esc(ModoSched::t('Status')) . '</th><th></th></tr></thead><tbody>';
            foreach ($blocks as $block) {
                $id = (int) $block['id'];
                $active = ModoSched_Repo::isActive($block, $now);
                $window = trim((string) ($block['start_at'] ?? '')) . ' → ' . trim((string) ($block['end_at'] ?? ''));
                echo '<tr>';
                echo '<td><code>' . self::esc((string) $block['block_key']) . '</code></td>';
                echo '<td><strong>' . self::esc((string) ($block['title'] ?? '')) . '</strong></td>';
                echo '<td class="msched-muted">' . self::esc($window !== ' → ' ? $window : '—') . '</td>';
                echo '<td><span class="msched-badge ' . ($active ? 'msched-badge--on' : 'msched-badge--off') . '">' . self::esc($active ? ModoSched::t('Active now') : ModoSched::t('Inactive now')) . '</span>';
                if (($block['status'] ?? '') !== 'active') {
                    echo ' <span class="msched-badge msched-badge--off">' . self::esc(ModoSched::t('Disabled')) . '</span>';
                }
                echo '</td>';
                echo '<td class="msched-actions">';
                echo '<a class="btn btn-secondary msched-btn-xs" href="' . self::esc(ModoSched::adminUrl('msched_view=edit&msched_id=' . $id)) . '">' . self::esc(ModoSched::t('Edit')) . '</a> ';
                echo '<form method="post" action="' . self::esc(ModoSched::adminUrl('msched_view=list')) . '" class="msched-inline" data-msched-confirm="' . self::esc(ModoSched::t('Delete this block?')) . '">';
                echo '<input type="hidden" name="csrf_token" value="' . self::esc(\Core\Security::generateCsrfToken()) . '">';
                echo '<input type="hidden" name="msched_action" value="delete"><input type="hidden" name="block_id" value="' . $id . '">';
                echo '<button class="btn btn-danger-ghost msched-btn-xs" type="submit">' . self::esc(ModoSched::t('Delete')) . '</button></form>';
                echo '</td></tr>';
            }
            echo '</tbody></table></div></div>';
        }

        private static function renderEditor(): void
        {
            $id = (int) ($_GET['msched_id'] ?? 0);
            $block = $id > 0 ? ModoSched_Repo::find($id) : null;
            if ($id > 0 && $block === null) {
                echo '<div class="card msched-empty">' . self::esc(ModoSched::t('Block not found.')) . '</div>';
                return;
            }
            $value = static fn(string $key, string $default = ''): string => $block !== null ? (string) ($block[$key] ?? $default) : $default;
            ?>
            <form method="post" action="<?= self::esc(ModoSched::adminUrl('msched_view=edit&msched_id=' . $id)) ?>" class="card msched-form">
                <input type="hidden" name="csrf_token" value="<?= self::esc(\Core\Security::generateCsrfToken()) ?>">
                <input type="hidden" name="msched_action" value="save">
                <input type="hidden" name="block_id" value="<?= $id ?>">
                <h2><?= self::esc($block ? ModoSched::t('Edit block') : ModoSched::t('New block')) ?></h2>
                <div class="msched-grid">
                    <div class="form-group">
                        <label class="form-label" for="msched-key"><?php ModoSched::e('Key'); ?></label>
                        <input class="form-control" id="msched-key" name="block_key" required maxlength="64" value="<?= self::esc($value('block_key')) ?>" placeholder="promo-2026">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="msched-title"><?php ModoSched::e('Title'); ?></label>
                        <input class="form-control" id="msched-title" name="title" maxlength="200" value="<?= self::esc($value('title')) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="msched-content"><?php ModoSched::e('Content (HTML allowed)'); ?></label>
                    <textarea class="form-control msched-content" id="msched-content" name="content" rows="10"><?= self::esc($value('content')) ?></textarea>
                </div>
                <div class="msched-grid">
                    <div class="form-group">
                        <label class="form-label" for="msched-start"><?php ModoSched::e('Start (optional)'); ?></label>
                        <input class="form-control" type="datetime-local" id="msched-start" name="start_at" value="<?= self::esc(self::dateInput($value('start_at'))) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="msched-end"><?php ModoSched::e('End (optional)'); ?></label>
                        <input class="form-control" type="datetime-local" id="msched-end" name="end_at" value="<?= self::esc(self::dateInput($value('end_at'))) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="msched-status"><?php ModoSched::e('Status'); ?></label>
                    <select class="form-control" id="msched-status" name="status">
                        <option value="active"<?= $value('status', 'active') === 'active' ? ' selected' : '' ?>><?php ModoSched::e('Active'); ?></option>
                        <option value="inactive"<?= $value('status') === 'inactive' ? ' selected' : '' ?>><?php ModoSched::e('Disabled'); ?></option>
                    </select>
                </div>
                <div class="msched-form-actions">
                    <button type="submit" class="btn btn-primary"><?php ModoSched::e('Save block'); ?></button>
                    <a class="btn btn-secondary" href="<?= self::esc(ModoSched::adminUrl('msched_view=list')) ?>"><?php ModoSched::e('Cancel'); ?></a>
                </div>
            </form>
            <?php
        }

        private static function renderHelp(): void
        {
            ?>
            <div class="card msched-help">
                <h2><?php ModoSched::e('Managed block'); ?></h2>
                <pre><code>[modo_schedule id="promo-2026"]
[modo_schedule id="promo-2026" fallback="Oferta wkrótce"]</code></pre>
                <h2><?php ModoSched::e('Inline date range'); ?></h2>
                <pre><code>[modo_schedule from="2026-12-01" to="2026-12-31"]&lt;p&gt;Treść świąteczna&lt;/p&gt;[/modo_schedule]</code></pre>
                <h2><?php ModoSched::e('Template functions'); ?></h2>
                <pre><code>&lt;?php echo modo_schedule('promo-2026'); ?&gt;
&lt;?php if (modo_schedule_active('promo-2026')): ?&gt;…&lt;?php endif; ?&gt;</code></pre>
                <h2><?php ModoSched::e('Cache'); ?></h2>
                <p><?php ModoSched::e('Saving or deleting a block purges the page cache. A transition at start/end time can be delayed by the cache TTL; use “Purge cache” or a short cache TTL around campaign dates.'); ?></p>
            </div>
            <?php
        }

        private static function normalizeDate(string $value): string
        {
            $value = trim($value);
            if ($value === '') {
                return '';
            }
            foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
                $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
                if ($date instanceof \DateTimeImmutable) {
                    return $date->format('Y-m-d H:i:s');
                }
            }
            return '';
        }

        private static function dateInput(string $value): string
        {
            $value = trim($value);
            if ($value === '') {
                return '';
            }
            $timestamp = strtotime($value);
            return $timestamp !== false ? date('Y-m-d\TH:i', $timestamp) : '';
        }

        private static function slug(string $text): string
        {
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
            $text = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT', $text) : $text;
            $text = strtolower($text);
            $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
            return trim($text, '-');
        }

        private static function redirect(string $query): void
        {
            if (!headers_sent()) {
                header('Location: ' . ModoSched::adminUrl($query), true, 303);
            }
            exit;
        }

        private static function audit(string $action, string $target): void
        {
            if (class_exists('\Core\Audit')) {
                \Core\Audit::log($action, $target);
            }
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!function_exists('modo_schedule')) {
    /** @param array<string,mixed> $args */
    function modo_schedule(string $key, array $args = []): string
    {
        $block = ModoSched_Repo::findByKey(trim($key));
        if ($block === null || !ModoSched_Repo::isActive($block)) {
            return (string) ($args['fallback'] ?? '');
        }
        return (string) ($block['content'] ?? '');
    }
}

if (!function_exists('modo_schedule_active')) {
    function modo_schedule_active(string $key): bool
    {
        $block = ModoSched_Repo::findByKey(trim($key));
        return $block !== null && ModoSched_Repo::isActive($block);
    }
}

ModoSched::init();
