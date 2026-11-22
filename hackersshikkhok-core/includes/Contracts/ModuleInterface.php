<?php
declare(strict_types=1);

namespace HackersShikkhok\Core\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Standard Modular Architecture Contract.
 * Every self-contained feature module (LMS, SEO, AdSense, Tools, Admin Studio)
 * implements this contract for predictable boot, capabilities, and health reporting.
 */
interface ModuleInterface {
    public static function get_module_id(): string;

    public static function register(): void;

    /**
     * Return diagnostic health payload for WP-Admin Studio Overview.
     *
     * @return array{status:string, summary:string, metrics:array<string,mixed>}
     */
    public static function get_health_status(): array;
}
