<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

final class SeoEngine {
    public static function register(): void {
        // Unified SEO & Schema emission delegated to GlobalTechnicalSeoEngine.
    }

    public static function has_external_seo_plugin(): bool {
        return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' );
    }
}