<?php
declare(strict_types=1);

namespace HackersShikkhok\Core\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Deactivator {
    public static function deactivate(): void {
        CronManager::clear_events();
        if ( class_exists( '\\HackersShikkhok\\Core\\LiteSpeed\\Manager' ) ) {
            \HackersShikkhok\Core\LiteSpeed\Manager::clear_cron_schedules();
        }
        if ( class_exists( '\\HackersShikkhok\\Core\\LiteSpeed\\SiteHealthHardening' ) ) {
            \HackersShikkhok\Core\LiteSpeed\SiteHealthHardening::uninstall_object_cache_dropin();
        }
        flush_rewrite_rules();
    }
}
