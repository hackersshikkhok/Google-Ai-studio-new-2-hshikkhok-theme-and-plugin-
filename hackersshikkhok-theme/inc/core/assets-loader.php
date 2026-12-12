<?php
/**
 * Conditional & Performance-Optimized Asset Enqueue Engine.
 * Loads CSS and JS strictly on templates/pages where each module is active,
 * inlines Critical Above-the-Fold CSS on homepage for 0ms render-blocking paint,
 * and emits responsive LCP image preload with imagesrcset/imagesizes.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'hs_get_homepage_critical_css' ) ) {
    function hs_get_homepage_critical_css(): string {
        $dynamic_vars = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' )
            ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_inline_css_variables()
            : '';

        if ( '' === $dynamic_vars ) {
            $primary      = sanitize_hex_color( (string) hs_get_setting( 'primary_color', '#2563EB' ) ) ?: '#2563EB';
            $secondary    = sanitize_hex_color( (string) hs_get_setting( 'secondary_color', '#4F46E5' ) ) ?: '#4F46E5';
            $accent       = sanitize_hex_color( (string) hs_get_setting( 'accent_color', '#0F766E' ) ) ?: '#0F766E';
            $dynamic_vars = ":root{--hs-neon:{$primary};--hs-secondary:{$secondary};--hs-neon-blue:{$accent};}";
        }

        $critical = <<<'CSS'
:root{--hs-bg:#E2E8F4;--hs-bg-elevated:#D8E2F0;--hs-card-bg:#FFFFFF;--hs-card-hover:#F8FAFC;--hs-border-line:#D4DCE8;--hs-text-main:#0F172A;--hs-text:#0F172A;--hs-text-muted:#475569;--hs-primary-accent:#1D4ED8;--hs-accent-primary:#1D4ED8;--hs-accent-primary-hover:#1E40AF;--hs-btn-primary-bg:#1D4ED8;--hs-btn-editorial-bg:#1D4ED8;--hs-btn-tools-bg:#0F766E;--hs-btn-academy-bg:#4338CA;--hs-btn-community-bg:#9A3412;--hs-platform-editorial:#1D4ED8;--hs-platform-editorial-soft:rgba(29,78,216,0.10);--hs-platform-tools:#0F766E;--hs-platform-tools-soft:rgba(15,118,110,0.11);--hs-platform-academy:#4338CA;--hs-platform-academy-soft:rgba(67,56,202,0.11);--hs-platform-community:#9A3412;--hs-platform-community-soft:rgba(154,52,18,0.11);--hs-surface-1:#FFFFFF;--hs-surface-2:#D8E2F0;--hs-radius-card:14px;--hs-card-pad:14px;--hs-radius-sm:9px;--hs-radius-lg:18px;--hs-accent-emerald:#047857;--hs-accent-red:#B91C1C;--hs-header-bg:rgba(255,255,255,0.96);--hs-footer-bg:#FFFFFF;--hs-notice-bg:#0F172A;--hs-shadow-card:0 2px 0 rgba(15,23,42,0.06),0 4px 12px rgba(15,23,42,0.05);--font-sans:'Plus Jakarta Sans','Inter','Hind Siliguri',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;--font-mono:'JetBrains Mono',ui-monospace,SFMono-Regular,monospace}
html[data-theme="dark"]{--hs-bg:#080C17;--hs-bg-elevated:#151E32;--hs-card-bg:#0F172A;--hs-card-hover:#182338;--hs-border-line:rgba(148,163,184,0.18);--hs-text-main:#F8FAFC;--hs-text:#F8FAFC;--hs-text-muted:#94A3B8;--hs-primary-accent:#60A5FA;--hs-accent-primary:#60A5FA;--hs-accent-primary-hover:#93C5FD;--hs-platform-editorial:#60A5FA;--hs-platform-editorial-soft:rgba(96,165,250,0.14);--hs-platform-tools:#2DD4BF;--hs-platform-tools-soft:rgba(45,212,191,0.14);--hs-platform-academy:#A5B4FC;--hs-platform-academy-soft:rgba(165,180,252,0.14);--hs-platform-community:#FBBF24;--hs-platform-community-soft:rgba(251,191,36,0.14);--hs-surface-1:#0F172A;--hs-surface-2:#151E32;--hs-accent-emerald:#34D399;--hs-accent-red:#F87171;--hs-header-bg:rgba(8,12,23,0.94);--hs-footer-bg:#0B111E;--hs-notice-bg:#111827;--hs-shadow-card:0 2px 0 rgba(0,0,0,0.5),0 6px 18px rgba(0,0,0,0.32)}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0;line-height:1.6;min-height:100vh;overflow-x:hidden;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}
html,body,body.hs-theme-body,.site-main,.hs-front-page{background-color:var(--hs-bg);color:var(--hs-text-main);font-family:var(--font-sans)}
#wpadminbar{display:none!important;visibility:hidden!important;height:0!important}
html,body,body.admin-bar{margin-top:0!important;padding-top:0!important}
img{max-width:100%;height:auto;display:block}
a{color:var(--hs-accent-primary);text-decoration:none}
.screen-reader-text{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.skip-link:focus{position:fixed;top:8px;left:8px;z-index:100001;width:auto;height:auto;clip:auto;padding:8px 14px;border-radius:8px;background:#1D4ED8;color:#fff;font-weight:700}
.cyber-dropdown-menu,.cyber-noti-dropdown,.hs-create-dropdown,.hs-tools-mega-menu,.hs-cmdk-backdrop,.hs-auth-modal-backdrop{display:none}
.hs-surface-card{background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:var(--hs-radius-card,14px);padding:18px;box-shadow:var(--hs-shadow-card);color:var(--hs-text-main)}
header.hs-main-header{position:sticky;top:0;left:0;width:100%;z-index:9000;background:var(--hs-header-bg);box-shadow:0 2px 12px rgba(15,23,42,0.08)}
.hs-member-top-strip{background:#141923;border-bottom:1px solid rgba(255,255,255,0.09);width:100%}
.hs-member-top-strip-inner{max-width:1240px;margin:0 auto;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));min-height:30px}
.hs-util-link{display:inline-flex;align-items:center;justify-content:center;padding:5px 8px;font-size:12px;font-weight:700;color:#CBD5E1;border-right:1px solid rgba(255,255,255,0.08);white-space:nowrap}
.hs-util-link:last-child{border-right:none}
.header-top{display:grid;grid-template-columns:auto 1fr auto;align-items:center;margin:0 auto;max-width:1240px;min-height:60px;padding:10px 18px;gap:12px}
.hs-brand-cluster{display:inline-flex;align-items:center;gap:10px;min-width:0}
.hs-brand-logo-link{display:inline-flex;align-items:center;gap:9px;min-height:44px;padding:3px 8px 3px 2px;border-radius:9px;color:var(--hs-text-main)}
.hs-brand-mark{width:34px;height:38px;border-radius:10px;background:linear-gradient(155deg,#FF1E1E 0%,#DC2626 52%,#991B1B 100%);color:#fff;border:1px solid rgba(255,255,255,0.24);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(220,38,38,0.32),inset 0 1px 0 rgba(255,255,255,0.25)}
.hs-brand-mark--sm{width:28px;height:31px;border-radius:8px}
.hs-brand-accent{color:#DC2626}
html[data-theme="dark"] .hs-brand-accent{color:#F87171}
.hs-main-header .logo-text{justify-self:start;text-align:left;min-width:0}
.hs-main-header .logo-text a{color:var(--hs-text-main);font-size:1.05rem;font-weight:800;letter-spacing:-0.02em}
.hs-brand-wordmark{white-space:nowrap;color:var(--hs-text-main)}
.hs-primary-nav{display:flex;align-items:center;justify-content:center;gap:3px;min-width:0}
.hs-nav-link{padding:6px 10px;border-radius:9px;font-size:13px;font-weight:700;color:var(--hs-text-main);white-space:nowrap;display:inline-flex;align-items:center;gap:5px;border:1px solid transparent}
.hs-nav-link--btn{background:transparent;cursor:pointer;font-family:inherit}
.hs-nav-link svg{flex-shrink:0;opacity:0.84}
.hs-nav-pill-count{font-family:var(--font-mono);font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;background:var(--hs-bg-elevated);color:var(--hs-text-muted);border:1px solid var(--hs-border-line)}
.hs-header-right-actions{justify-self:end;display:flex;align-items:center;gap:8px;flex-shrink:0}
.tool-icon-wrapper,.hs-mobile-auth-wrap,.hs-create-btn-wrap{position:relative;display:inline-flex}
.tool-icon-btn,.hs-theme-toggle-btn,.hs-create-header-btn{background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:9px;height:34px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.tool-icon-btn,.hs-theme-toggle-btn{width:34px;padding:0}
.hs-auth-icon-btn{background:linear-gradient(145deg,rgba(37,99,235,0.11),rgba(79,70,229,0.17));border:1px solid rgba(37,99,235,0.28);color:#1D4ED8;border-radius:11px;box-shadow:0 2px 6px rgba(29,78,216,0.12)}
html[data-theme="dark"] .hs-auth-icon-btn{background:linear-gradient(145deg,rgba(59,130,246,0.20),rgba(99,102,241,0.24));border-color:rgba(96,165,250,0.36);color:#93C5FD}
.hs-three-dot-btn{background:var(--hs-card-bg);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:11px;box-shadow:0 2px 6px rgba(15,23,42,0.08)}
.hs-create-header-btn{padding:0 10px;gap:5px;font-size:12px;font-weight:700}
.hs-auth-actions-row{display:inline-flex;align-items:center;gap:6px}
.hs-btn-auth{height:34px;padding:0 11px;border-radius:8px;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:5px;cursor:pointer}
.hs-btn-login{background:#1D4ED8;color:#fff;border:1px solid #1D4ED8}
.hs-btn-register{background:var(--hs-bg-elevated);color:var(--hs-text-main);border:1px solid var(--hs-border-line)}
.hs-user-hi-chip{display:inline-flex;align-items:center;gap:5px;height:34px;padding:0 11px;border-radius:999px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);font-size:12.5px;white-space:nowrap;max-width:175px;overflow:hidden}
.hs-action-subbar{background:#232833;border-top:1px solid rgba(255,255,255,0.08);border-bottom:2.5px solid #DC2626;width:100%}
.hs-action-subbar-inner{max-width:1240px;margin:0 auto;display:flex;align-items:stretch;justify-content:space-between;min-height:42px;padding:0 10px;gap:6px}
.hs-subbar-left,.hs-subbar-noti-anchor{display:flex;align-items:stretch;min-width:0}
.hs-subbar-noti-anchor{position:relative}
.hs-subbar-item{display:inline-flex;align-items:center;gap:6px;min-height:42px;padding:0 13px;font-size:13px;font-weight:700;color:#E2E8F0;background:transparent;border:none;border-right:1px solid rgba(255,255,255,0.12);white-space:nowrap;font-family:inherit;cursor:pointer}
.hs-subbar-icon-btn{padding:0 11px;min-width:36px;justify-content:center;font-size:14px}
.hs-noti-bell-unit{position:relative;display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;flex-shrink:0}
.hs-noti-bell-red{color:#EF4444;display:inline-flex;align-items:center;justify-content:center}
.hs-noti-corner-badge{position:absolute;top:-4px;right:-6px;display:inline-flex;align-items:center;justify-content:center;min-width:15px;height:15px;padding:0 3px;border-radius:999px;background:#DC2626;color:#fff;font-size:9px;font-weight:800;line-height:1;border:1.5px solid #0F172A}
.hs-noti-corner-badge.is-zero{display:none}
.hs-subbar-search-flex{flex:1 1 auto;min-width:0;display:flex;align-items:center;justify-content:center;padding:5px 10px}
.hs-subbar-search-bar{width:100%;max-width:205px;min-width:0;height:34px;display:flex;align-items:center;gap:6px;padding:0 10px;border-radius:7px;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.22);color:#F1F5F9;font-size:12px;font-weight:600;font-family:inherit;cursor:pointer}
.hs-subbar-search-placeholder{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hs-subbar-kbd{margin-left:auto;font-family:var(--font-mono);font-size:10px;font-weight:700;padding:2px 6px;border-radius:5px;background:rgba(255,255,255,0.14);color:#CBD5E1;border:1px solid rgba(255,255,255,0.18);flex-shrink:0}
.hs-subbar-yt-link{border-left:1px solid rgba(255,255,255,0.12);border-right:none;color:#FCA5A5}
.hs-subbar-yt-pill{width:18px;height:14px;border-radius:4px;background:#DC2626;color:#fff;font-size:8.5px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
.hs-subbar-right{display:flex;align-items:stretch;margin-left:auto}
.hs-subbar-balance-btn{display:inline-flex;align-items:center;gap:6px;padding:0 12px;color:#fff;font-size:12.5px;font-weight:800;white-space:nowrap;border-left:1px solid rgba(255,255,255,0.12)}
.hs-taka-circle{width:22px;height:22px;border-radius:50%;background:#fff;color:#0F172A;font-size:13px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;line-height:1}
.hs-balance-amount-txt{color:#F8FAFC;font-family:var(--font-mono);font-size:12px;font-weight:700}
.hs-top-notice-bar{background:var(--hs-notice-bg);color:#F8FAFC;font-size:12.5px;padding:6px 36px 6px 14px;position:relative;z-index:1050}
.hs-top-notice-inner{max-width:1240px;margin:0 auto;display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap}
.hs-notice-live-badge{display:inline-flex;align-items:center;gap:5px;background:rgba(16,185,129,0.18);color:#34D399;font-family:var(--font-mono);font-size:10px;font-weight:800;padding:2px 7px;border-radius:999px}
.hs-live-pulse-dot{width:6px;height:6px;border-radius:50%;background:#10B981}
.hs-notice-cta-link{color:#38BDF8;font-weight:700;font-size:12px}
.hs-notice-close-btn{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:transparent;border:none;color:#94A3B8;cursor:pointer;font-size:16px;padding:4px}
.mobile-nav.hs-bottom-dock-5{position:fixed;bottom:0;left:0;right:0;width:100%;z-index:99995;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));align-items:center;padding:4px 6px calc(4px + env(safe-area-inset-bottom,0px));height:calc(58px + env(safe-area-inset-bottom,0px));background:var(--hs-header-bg);border-top:1px solid var(--hs-border-line)}
.mobile-nav.hs-bottom-dock-5 .m-nav-item{min-height:46px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;padding:4px 2px;border-radius:10px;color:var(--hs-text-muted);background:transparent;border:none;font-family:inherit}
.mobile-nav.hs-bottom-dock-5 .m-nav-item.active{color:var(--hs-accent-primary)}
.mobile-nav.hs-bottom-dock-5 .m-nav-svg-wrap{width:34px;height:24px;display:inline-flex;align-items:center;justify-content:center;border-radius:999px}
.mobile-nav.hs-bottom-dock-5 .m-nav-item small{font-size:10.5px;font-weight:700;line-height:1.1}
.hs-front-page{padding-top:8px;padding-bottom:24px}
.hs-editorial-full{display:block;width:100%}
.hs-hub-section{max-width:1240px;margin:0 auto 10px;padding:0 12px}
.hs-hero-cosmic-band{width:100%;padding:10px 0 14px;margin-bottom:18px}
.hs-hero-cosmic-inner{max-width:1240px;margin:0 auto;padding:0 14px}
.hs-hero-spotlight-card{position:relative;border-radius:16px;overflow:hidden;background:linear-gradient(118deg,#1b1749 0%,#3b1d70 40%,#652059 74%,#852642 100%);border:1px solid rgba(255,255,255,0.14);box-shadow:0 16px 38px rgba(8,6,26,0.45);color:#F8FAFC}
.hs-spotlight-slide{display:none;grid-template-columns:1.15fr minmax(0,0.85fr);grid-template-rows:auto auto auto auto auto;column-gap:28px;row-gap:9px;align-items:center;padding:26px 28px 18px;min-height:285px}
.hs-spotlight-slide.is-active{display:grid}
a.hs-slide-cat-badge{grid-column:1;grid-row:1;justify-self:start;display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;background:rgba(15,18,34,0.44);border:1px solid rgba(255,255,255,0.22);color:#fff;font-family:var(--font-mono);font-size:10.5px;font-weight:800;text-transform:uppercase}
.hs-slide-title{grid-column:1;grid-row:2;font-size:clamp(1.24rem,2.3vw,1.85rem);font-weight:800;color:#fff;margin:0;line-height:1.26;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.hs-slide-title a{color:inherit}
a.hs-slide-desc{grid-column:1;grid-row:3;color:rgba(255,255,255,0.88);font-size:13.5px;line-height:1.52;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hs-slide-meta-bar{grid-column:1;grid-row:4;display:flex;align-items:center;flex-wrap:wrap;gap:8px 12px;min-width:0}
.hs-slide-author-chip{display:inline-flex;align-items:center;gap:6px;padding:2px 9px 2px 3px;border-radius:999px;background:rgba(15,18,34,0.34);border:1px solid rgba(255,255,255,0.16);color:#fff;font-size:12px;font-weight:700;flex-shrink:0}
.hs-slide-author-avatar{width:21px;height:21px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1.5px solid rgba(255,255,255,0.5)}
.hs-slide-stat-chip{display:inline-flex;align-items:center;gap:4px;color:rgba(255,255,255,0.88);font-size:11.5px;font-weight:600;white-space:nowrap}
.hs-slide-read-btn{grid-column:1;grid-row:5;justify-self:start;display:inline-flex;align-items:center;gap:7px;padding:9px 20px;border-radius:999px;background:linear-gradient(135deg,#9333EA 0%,#7C3AED 100%);color:#fff;font-size:13px;font-weight:700}
.hs-slide-media-col{grid-column:2;grid-row:1/6;position:relative;border-radius:13px;overflow:hidden;aspect-ratio:16/9;background:#14182B;border:1px solid rgba(255,255,255,0.22);display:block}
.hs-slide-media-img{width:100%;height:100%;object-fit:cover;display:block}
.hs-hero-footer-bar{display:flex;align-items:center;justify-content:center;padding:0 20px 14px}
.hs-hero-top-controls{position:absolute;top:14px;right:14px;z-index:6;display:flex;align-items:center;gap:6px}
.hs-slide-counter-pill{font-family:var(--font-mono);font-size:11px;font-weight:700;color:#fff;background:rgba(15,18,34,0.65);border:1px solid rgba(255,255,255,0.22);padding:4px 10px;border-radius:999px}
.hs-slide-nav-btn{width:28px;height:28px;border-radius:999px;border:1px solid rgba(255,255,255,0.22);background:rgba(15,18,34,0.65);color:#fff;font-size:15px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.hs-spotlight-dots{display:flex;justify-content:center;align-items:center;gap:4px}
.hs-dot-btn{width:24px;height:24px;min-width:24px;min-height:24px;border:none;padding:0;background:transparent;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.hs-dot-btn::before{content:"";width:10px;height:8px;border-radius:999px;background:rgba(255,255,255,0.48);transform:scaleX(0.8)}
.hs-dot-btn.is-active::before{background:#fff;transform:scaleX(1.8)}
.hs-hero-mini-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-top:12px}
.hs-mini-slide-card{position:relative;display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:11px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);color:var(--hs-text-main);text-align:left;overflow:hidden;cursor:pointer}
.hs-mini-thumb{width:46px;height:34px;border-radius:7px;object-fit:cover;flex-shrink:0}
.hs-mini-title{font-size:11.5px;font-weight:700;color:var(--hs-text-main);line-height:1.32;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hs-mini-progress-track{position:absolute;left:0;right:0;bottom:0;height:2px;pointer-events:none}
.hs-mini-progress-fill{display:block;width:100%;height:100%;background:linear-gradient(90deg,#A855F7 0%,#EC4899 65%,#FB7185 100%);transform:scaleX(0);transform-origin:left center}
.hs-home-search-card{background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:14px;padding:10px 12px;box-shadow:var(--hs-shadow-card)}
.hs-hero-authority{background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-top:3px solid var(--hs-platform-editorial);border-radius:var(--hs-radius-card,16px);padding:18px 20px 16px;box-shadow:var(--hs-shadow-card);display:flex;flex-direction:column;gap:12px}
.hs-hero-auth-head{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px}
.hs-hero-auth-copy{max-width:740px;min-width:0}
.hs-hero-auth-kicker{font-family:var(--font-mono);font-size:10.5px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:var(--hs-platform-editorial);margin-bottom:4px}
.hs-hero-auth-title{margin:0 0 5px;font-size:clamp(1.22rem,2.5vw,1.72rem);font-weight:900;line-height:1.24;letter-spacing:-0.02em;color:var(--hs-text-main)}
.hs-hero-auth-sub{margin:0;font-size:13px;line-height:1.5;color:var(--hs-text-muted)}
.hs-hero-auth-stats,.hs-hero-quick-links{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.hs-hero-stat-chip,.hs-hero-qlink{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:8px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);font-size:11.5px;font-weight:700;white-space:nowrap}
.hs-search-box-wrapper{position:relative}
.hs-search-autocomplete[hidden]{display:none!important}
.hs-home-search-card .hs-search-form,.hs-hero-authority .hs-search-form{display:flex;align-items:center;gap:8px;height:44px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:12px;padding:4px 5px 4px 14px}
.hs-search-input{flex:1;min-width:0;height:100%;background:transparent;border:none;color:var(--hs-text-main);font-size:13.5px;font-family:inherit;outline:none}
.hs-voice-mic-btn{display:inline-flex;align-items:center;justify-content:center;height:32px;min-width:32px;padding:0 9px;border-radius:999px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-accent-primary);cursor:pointer}
.hs-voice-mic-svg{width:15px;height:15px}
.hs-soundwave{display:none}
.hs-search-submit-btn{height:34px;padding:0 16px;border:none;border-radius:999px;background:var(--hs-btn-primary-bg);color:#fff;font-weight:800;font-size:12.5px;font-family:inherit;cursor:pointer}
.hs-sec-shell{background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:14px;padding:12px;box-shadow:var(--hs-shadow-card)}
.hs-sec-shell--editorial{border-top:2.5px solid var(--hs-platform-editorial)}
.hs-sec-shell--categories{border-top:2.5px solid var(--hs-accent-primary)}
.hs-sec-shell--community{border-top:2.5px solid var(--hs-platform-community)}
.hs-sec-shell--tools{border-top:2.5px solid var(--hs-platform-tools);background:linear-gradient(180deg,color-mix(in srgb,var(--hs-platform-tools) 4%,var(--hs-card-bg)) 0%,var(--hs-card-bg) 42%)}
.hs-sec-shell--academy{border-top:2.5px solid var(--hs-platform-academy);background:linear-gradient(180deg,color-mix(in srgb,var(--hs-platform-academy) 4%,var(--hs-card-bg)) 0%,var(--hs-card-bg) 42%)}
.hs-sec-head-row{display:flex;justify-content:space-between;align-items:center;flex-wrap:nowrap;gap:8px;margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid var(--hs-border-line)}
.hs-sec-head-left{min-width:0;flex:1}
.hs-sec-title{display:flex;align-items:center;gap:6px;font-size:clamp(1rem,1.9vw,1.18rem);font-weight:800;color:var(--hs-text-main);margin:0;letter-spacing:-0.015em;line-height:1.22}
.hs-sec-title-icon{font-size:1em;line-height:1;flex-shrink:0}
.hs-sec-title-text{min-width:0}
.hs-sec-sub{font-size:12px;color:var(--hs-text-muted);margin:3px 0 0;line-height:1.38}
.hs-sec-view-link{font-size:12.5px;font-weight:700;color:var(--hs-accent-primary);white-space:nowrap;flex-shrink:0}
.hs-sec-head-count{margin-left:auto;padding:2px 8px;border-radius:6px;font-size:11px;font-family:var(--font-mono);font-weight:800;background:color-mix(in srgb,var(--hs-platform-tools) 12%,var(--hs-bg-elevated));color:#0B5E58;white-space:nowrap;flex-shrink:0}
.hs-sec-head-count--academy{background:color-mix(in srgb,var(--hs-platform-academy) 12%,var(--hs-bg-elevated));color:#3730A3}
html[data-theme="dark"] .hs-sec-head-count{color:#5EEAD4}
html[data-theme="dark"] .hs-sec-head-count--academy{color:#C7D2FE}
.hs-tab-pills-bar{display:flex;gap:7px;overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none;-webkit-overflow-scrolling:touch;padding-bottom:2px;margin-bottom:14px}
.hs-tab-pills-bar::-webkit-scrollbar{display:none}
.hs-filter-pill{padding:6px 13px;border-radius:999px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);color:var(--hs-text-muted);font-size:12px;font-weight:600;white-space:nowrap;flex-shrink:0;cursor:pointer}
.hs-filter-pill.is-active{background:var(--hs-btn-primary-bg,#1D4ED8);border-color:var(--hs-btn-primary-bg,#1D4ED8);color:#fff}
.hs-ds-grid{display:grid;grid-template-columns:repeat(var(--hs-grid-mobile,1),minmax(0,1fr));gap:10px}
.hs-ds-grid--3{display:grid;grid-template-columns:minmax(0,1fr);gap:12px}
.hs-ds-grid--tools{display:grid;grid-template-columns:repeat(var(--hs-tools-mobile,2),minmax(0,1fr));gap:10px}
.hs-ds-grid--academy{display:grid;grid-template-columns:repeat(var(--hs-academy-mobile,2),minmax(0,1fr));gap:10px}
.hs-3col-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.hs-featured-grid--wide{grid-template-columns:repeat(2,minmax(0,1fr))}
.hs-sec-shell .hs-ds-grid,.hs-sec-shell .hs-ds-grid--3,.hs-sec-shell .hs-ds-grid--tools,.hs-sec-shell .hs-ds-grid--academy,.hs-sec-shell .hs-3col-grid{gap:10px}
.hs-card:not(.hs-post-card){position:relative;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:var(--hs-radius-card);padding:var(--hs-card-pad);box-shadow:var(--hs-shadow-card);display:flex;flex-direction:column;justify-content:space-between;gap:10px;color:var(--hs-text-main);min-width:0}
.hs-sec-shell .hs-hub-card,.hs-sec-shell .hs-pro-tool-card,.hs-sec-shell .hs-pro-course-card{background:color-mix(in srgb,var(--hs-bg-elevated) 55%,var(--hs-card-bg));border:1px solid var(--hs-border-line);border-radius:11px;padding:10px;box-shadow:none;gap:5px;display:flex;flex-direction:column;justify-content:space-between}
.hs-pro-card-body{min-width:0}
.hs-pro-card-top{display:flex;align-items:center;justify-content:space-between;flex-wrap:nowrap;gap:6px;margin-bottom:5px;min-width:0}
.hs-icon-badge-box{width:36px;height:36px;border-radius:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);display:inline-flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0}
.hs-icon-badge-box--sm{width:28px;height:28px;border-radius:8px;font-size:14px}
.hs-pro-meta-label{flex:1;min-width:0;font-size:11px;line-height:1.2;font-family:var(--font-mono);font-weight:700;color:var(--hs-text-muted);text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hs-pro-foot-tag{font-size:10.5px;font-weight:700;color:var(--hs-text-muted);white-space:nowrap}
.hs-course-free-tag{font-size:11px;font-weight:800;color:var(--hs-accent-emerald);white-space:nowrap}
.hs-card-title{font-size:0.96rem;font-weight:700;color:var(--hs-text-main);margin:0 0 4px;line-height:1.35}
.hs-card-desc{font-size:12px;color:var(--hs-text-muted);margin:0;line-height:1.48;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hs-qa-card__meta{display:flex;justify-content:space-between;align-items:center;gap:5px;margin-bottom:5px;font-family:var(--font-mono);font-size:10.5px}
.hs-qa-status{font-weight:800;color:var(--hs-platform-community)}
.hs-qa-status.is-solved{color:var(--hs-accent-emerald)}
.hs-qa-counts{color:var(--hs-text-muted)}
.hs-qa-empty-banner{flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.hs-cat-cards-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.hs-cat-card{position:relative;display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:11px;background:color-mix(in srgb,var(--hs-bg-elevated) 55%,var(--hs-card-bg));border:1px solid var(--hs-border-line);border-left:3px solid var(--hs-cat-tint,var(--hs-accent-primary));color:var(--hs-text-main);min-width:0}
.hs-cat-card__icon{width:34px;height:34px;border-radius:9px;background:color-mix(in srgb,var(--hs-cat-tint,var(--hs-accent-primary)) 13%,var(--hs-bg-elevated));border:1px solid color-mix(in srgb,var(--hs-cat-tint,var(--hs-accent-primary)) 24%,var(--hs-border-line));display:inline-flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.hs-cat-card__body{flex:1;min-width:0}
.hs-cat-card__title{font-size:13px;font-weight:800;color:var(--hs-text-main);line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hs-cat-card__meta{font-size:10.5px;font-family:var(--font-mono);color:var(--hs-text-muted);margin-top:2px;line-height:1.2}
.hs-cat-card__arrow{font-size:12px;font-weight:800;color:var(--hs-text-muted);opacity:0.75;flex-shrink:0}
.hs-sec-footer-cta{margin-top:8px;display:flex;align-items:center;justify-content:center;gap:5px;flex-wrap:wrap}
.hs-sec-footer-btn{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:36px;padding:7px 16px;border-radius:9px;font-size:12.5px;font-weight:800;border:1px solid transparent;cursor:pointer;white-space:nowrap}
.hs-sec-footer-btn--editorial{background:var(--hs-btn-editorial-bg,#1D4ED8);color:#fff}
.hs-sec-footer-btn--tools{background:var(--hs-btn-tools-bg,#0F766E);color:#fff}
.hs-sec-footer-btn--academy{background:var(--hs-btn-academy-bg,#4338CA);color:#fff}
.hs-sec-footer-btn--community{background:var(--hs-btn-community-bg,#9A3412);color:#fff}
.hs-sec-footer-btn--outline{background:var(--hs-bg-elevated);border-color:var(--hs-border-line);color:var(--hs-text-main)}
.hs-card.hs-post-card{position:relative;overflow:hidden;background:radial-gradient(circle at 92% 8%,color-mix(in srgb,var(--hs-cat-tint,#6366F1) 18%,transparent),transparent 56%),linear-gradient(135deg,#FFFFFF 0%,#EEF2FF 52%,#E0E7FF 100%);border:1.5px solid color-mix(in srgb,var(--hs-cat-tint,#4F46E5) 28%,#C7D2FE);border-bottom:5px solid color-mix(in srgb,var(--hs-cat-tint,#4F46E5) 68%,#4338CA);border-radius:16px;padding:15px 14px 14px;box-shadow:0 5px 0 color-mix(in srgb,var(--hs-cat-tint,#4F46E5) 24%,#94A3B8),0 12px 26px rgba(15,23,42,0.11),inset 0 1px 0 rgba(255,255,255,0.98);display:flex;flex-direction:column;gap:10px;min-width:0}
html[data-theme="dark"] .hs-card.hs-post-card{background:radial-gradient(circle at 92% 10%,color-mix(in srgb,var(--hs-cat-tint,#8B5CF6) 24%,transparent),transparent 58%),linear-gradient(122deg,#16143D 0%,#271856 54%,#401A4F 100%);border-color:rgba(167,139,250,0.3);border-bottom:5px solid color-mix(in srgb,var(--hs-cat-tint,#8B5CF6) 72%,#4C1D95)}
html[data-theme="dark"] .hs-card.hs-post-card .hs-card__title{color:#fff}
html[data-theme="dark"] .hs-card.hs-post-card .hs-card__excerpt{color:rgba(241,245,249,0.86)}
html[data-theme="dark"] .hs-card.hs-post-card .hs-card__stat,html[data-theme="dark"] .hs-card.hs-post-card .hs-card__like-btn{color:rgba(241,245,249,0.88)}
.hs-featured-card-item{border-top:2px solid color-mix(in srgb,var(--hs-cat-tint,var(--hs-accent-primary)) 55%,var(--hs-border-line))}
.hs-card__media{display:block;position:relative;border-radius:10px;overflow:hidden;background:var(--hs-bg-elevated);aspect-ratio:16/9;flex-shrink:0}
.hs-post-card .hs-card__media{width:100%;border-radius:12px;border:1px solid rgba(148,163,184,0.24);box-shadow:0 6px 16px rgba(15,23,42,0.14)}
.hs-card__media img{width:100%;height:100%;object-fit:cover;display:block}
.hs-card__thumb-fallback{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:10px;text-align:center;background:linear-gradient(135deg,var(--hs-bg-elevated) 0%,color-mix(in srgb,var(--hs-cat-tint,#2563EB) 16%,var(--hs-card-bg)) 100%);color:var(--hs-text-main)}
.hs-card__thumb-fallback-icon{font-size:28px;line-height:1}
.hs-card__thumb-fallback-label{font-size:10px;font-weight:800;font-family:var(--font-mono);color:var(--hs-text-muted);text-transform:uppercase;letter-spacing:0.4px}
.hs-card__cat-overlay{position:absolute;top:8px;left:8px;z-index:2;display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;background:rgba(15,23,42,0.78);color:#fff;font-size:10.5px;font-weight:700;line-height:1.2;border:1px solid rgba(255,255,255,0.16);max-width:calc(100% - 16px);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hs-post-card .hs-card__main{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:space-between;gap:8px}
.hs-sec-shell .hs-post-card .hs-card__main{gap:6px}
.hs-card__content-top{min-width:0}
.hs-card__top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.hs-card__badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;font-family:var(--font-mono);background:var(--hs-platform-editorial-soft);color:var(--hs-platform-editorial)}
.hs-card__type-tag{font-size:10.5px;font-weight:600;color:var(--hs-text-muted);font-family:var(--font-mono)}
.hs-card__title{margin:4px 0 0;font-size:15px;font-weight:800;line-height:1.38;color:var(--hs-text-main);letter-spacing:-0.01em}
.hs-card__title a{color:inherit}
.hs-post-card .hs-card__title{margin:0;font-size:15px;font-weight:800;line-height:1.36;color:var(--hs-text-main);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hs-sec-shell .hs-card__title{margin:0;font-size:14px;line-height:1.32}
.hs-card__excerpt{margin:6px 0 0;font-size:12.5px;line-height:1.5;color:var(--hs-text-muted);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.hs-sec-shell .hs-card__excerpt{margin:4px 0 0;font-size:12px;line-height:1.42}
.hs-card__foot{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid var(--hs-border-line);font-size:11.5px;color:var(--hs-text-muted);font-family:var(--font-mono);flex-wrap:wrap;min-width:0}
.hs-post-card .hs-card__foot{gap:6px 8px;font-family:inherit}
.hs-sec-shell .hs-card__foot,.hs-sec-shell .hs-pro-card-foot{padding-top:5px;margin-top:3px;gap:5px;border-top:1px solid var(--hs-border-line)}
.hs-card__byline{display:inline-flex;align-items:center;gap:6px;min-width:0;flex:1 1 auto;flex-wrap:wrap}
.hs-card__author{display:inline-flex;align-items:center;gap:6px;color:var(--hs-text-main);font-weight:700;min-width:0;max-width:100%}
.hs-card__avatar{width:20px;height:20px;border-radius:50%;object-fit:cover;flex-shrink:0}
.hs-card__author-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hs-card__metrics{display:inline-flex;align-items:center;gap:8px;margin-left:auto;flex-shrink:0;font-size:11px;font-family:var(--font-mono)}
.hs-card__time,.hs-card__stat{display:inline-flex;align-items:center;gap:2px;white-space:nowrap;color:var(--hs-text-muted)}
.hs-card__like-btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;min-height:26px;min-width:40px;padding:3px 9px;border-radius:999px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-muted);font-size:11px;font-weight:700;font-family:var(--font-mono);cursor:pointer;line-height:1.2}
.hs-card__cta{font-size:12px;font-weight:700;color:var(--hs-accent-primary);white-space:nowrap}
.hs-card__cta-bar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex:0 0 100%;margin-top:2px}
.hs-card__cta-bar .hs-card__cta{display:inline-flex;align-items:center;gap:5px;padding:5px 14px;border-radius:999px;background:linear-gradient(135deg,#7E22CE 0%,#4F46E5 100%);color:#fff;font-size:11.5px;font-weight:800;white-space:nowrap;box-shadow:0 4px 12px rgba(124,58,237,0.34)}
.hs-card__top--spotlight-only,.hs-card__badge--spotlight-only,.hs-card__date--spotlight-only,.hs-card__cta--spotlight-only,.hs-card__media--spotlight-only,.hs-card__excerpt--spotlight-only{display:none}
.hs-lb-compact-shell{padding:12px 16px}
.hs-leaderboard-home-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.hs-leaderboard-home-card{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 11px;border-radius:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main)}
.hs-lb-home-left{display:flex;align-items:center;gap:9px;min-width:0;flex:1}
.hs-site-footer{background:var(--hs-footer-bg);border-top:1px solid var(--hs-border-line);color:var(--hs-text-main);padding:38px 20px 32px;margin:0;clear:both}
.hs-footer-container{max-width:1240px;margin:0 auto 24px;display:grid;grid-template-columns:1.45fr 1fr 1fr 1fr;gap:28px;align-items:start}
.hs-footer-links{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:2px}
.hs-footer-links li a{display:inline-flex;align-items:center;min-height:30px;padding:3px 2px;font-size:12.5px;color:var(--hs-text-muted)}
@media (min-width:901px){.mobile-nav,.hs-mobile-only,.hs-mobile-auth-wrap{display:none!important}.hs-subbar-search-bar{max-width:460px;padding:0 12px;gap:8px}}
@media (min-width:901px) and (max-width:1140px){.header-top{padding:10px 12px;gap:8px}.hs-primary-nav{gap:2px}.hs-nav-link{padding:6px 8px;font-size:12px;gap:4px}.hs-nav-link svg{width:14px;height:14px}.hs-nav-pill-count{padding:1px 5px;font-size:9.5px}.hs-subbar-hide-md{display:none!important}.hs-subbar-item{padding:0 10px;font-size:12px}}
@media (min-width:640px){.hs-ds-grid{grid-template-columns:repeat(var(--hs-grid-tablet,2),minmax(0,1fr));gap:14px}.hs-ds-grid--3{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (min-width:768px){.hs-ds-grid--tools,.hs-ds-grid--academy{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.hs-post-card[data-desktop-layout="vertical_top"]{flex-direction:column}.hs-post-card[data-desktop-layout="horizontal_left"]{flex-direction:row;align-items:stretch;gap:14px}.hs-post-card[data-desktop-layout="horizontal_left"] .hs-card__media{width:165px;min-width:165px;aspect-ratio:4/3;align-self:flex-start}.hs-post-card[data-desktop-layout="compact"] .hs-card__media,.hs-post-card[data-desktop-layout="compact"] .hs-card__excerpt,.hs-post-card[data-desktop-layout="minimal"] .hs-card__media,.hs-post-card[data-desktop-layout="minimal"] .hs-card__excerpt{display:none}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"],.hs-card.hs-post-card[data-desktop-layout="spotlight_right"]{display:grid;grid-template-columns:minmax(190px,37%) minmax(0,1fr);grid-template-rows:auto auto auto 1fr;column-gap:16px;row-gap:7px;align-items:start;padding:15px}.hs-card.hs-post-card[data-desktop-layout="spotlight_right"]{grid-template-columns:minmax(0,1fr) minmax(190px,37%)}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__main,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__main,.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__content-top,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__content-top{display:contents}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__media,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__media{display:block;grid-column:1;grid-row:1/4;align-self:center;width:100%;aspect-ratio:16/10;border-radius:12px}.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__media{grid-column:2}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__cat-overlay,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__cat-overlay{display:none}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__top,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__top{display:flex;grid-column:2;grid-row:1;justify-self:start;margin:0}.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__top{grid-column:1}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__badge,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:800;text-transform:uppercase;background:color-mix(in srgb,var(--hs-cat-tint,var(--hs-accent-primary)) 12%,var(--hs-bg-elevated));color:color-mix(in srgb,var(--hs-cat-tint,#1E40AF) 62%,#0F172A);border:1px solid color-mix(in srgb,var(--hs-cat-tint,var(--hs-accent-primary)) 28%,var(--hs-border-line))}.hs-post-card[data-desktop-layout="spotlight_left"].hs-card .hs-card__title,.hs-post-card[data-desktop-layout="spotlight_right"].hs-card .hs-card__title{grid-column:2;grid-row:2;margin:0;font-size:16.5px;font-weight:800;line-height:1.32;-webkit-line-clamp:3}.hs-post-card[data-desktop-layout="spotlight_right"].hs-card .hs-card__title{grid-column:1}.hs-post-card[data-desktop-layout="spotlight_left"].hs-card .hs-card__excerpt,.hs-post-card[data-desktop-layout="spotlight_right"].hs-card .hs-card__excerpt{display:-webkit-box;grid-column:2;grid-row:3;margin:0;font-size:13px;line-height:1.48;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.hs-post-card[data-desktop-layout="spotlight_right"].hs-card .hs-card__excerpt{grid-column:1}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__foot,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__foot{grid-column:1/-1;grid-row:4;align-self:end;margin-top:4px;padding-top:9px;border-top:1px solid var(--hs-border-line);gap:8px 10px}.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__date--spotlight-only,.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__date--spotlight-only{display:inline-flex;align-items:center;gap:3px;font-size:11px;color:var(--hs-text-muted);font-family:var(--font-mono);white-space:nowrap}.hs-card.hs-post-card[data-desktop-layout="spotlight_left"] .hs-card__cta-bar,.hs-card.hs-post-card[data-desktop-layout="spotlight_right"] .hs-card__cta-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex:0 0 100%;margin-top:2px}.hs-card__read-time{font-size:11px;font-family:var(--font-mono);color:var(--hs-text-muted);white-space:nowrap}}
@media (min-width:1024px){.hs-ds-grid{grid-template-columns:repeat(var(--hs-grid-desktop,2),minmax(0,1fr));gap:16px}.hs-ds-grid--3{grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.hs-ds-grid--tools,.hs-ds-grid--academy{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.hs-editorial-70-30{display:grid;grid-template-columns:minmax(0,6.8fr) minmax(0,3.2fr);gap:18px;align-items:start}}
@media (max-width:1024px){.hs-editorial-70-30{grid-template-columns:1fr}.hs-3col-grid,.hs-cat-cards-grid,.hs-leaderboard-home-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hs-cat-cards-grid{gap:8px}.hs-footer-container{grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}}
@media (max-width:900px){.hs-primary-nav{display:none}.hs-desktop-only,.hs-auth-actions-row.hs-desktop-only{display:none!important}.hs-site-footer{padding:26px 14px calc(76px + env(safe-area-inset-bottom,0px))}}
@media (max-width:768px){.hs-hub-section{margin-bottom:10px;padding:0}.hs-hero-cosmic-band{padding:0 0 8px;margin-bottom:8px}.hs-hero-cosmic-inner{padding:0}.hs-hero-spotlight-card{border-radius:0;border-left:none;border-right:none;border-top:none}.hs-spotlight-slide{grid-template-columns:minmax(0,1fr) 114px;grid-template-rows:auto auto auto;column-gap:12px;row-gap:7px;padding:12px 13px 6px;min-height:0}a.hs-slide-cat-badge{padding:2px 8px;font-size:9px;line-height:1.25}.hs-slide-title{font-size:0.94rem;line-height:1.3;-webkit-line-clamp:3}.hs-slide-media-col{grid-column:2;grid-row:1/3;width:114px;height:74px;aspect-ratio:auto;border-radius:10px}a.hs-slide-desc,.hs-slide-read-btn,.hs-stat-date{display:none}.hs-slide-meta-bar{grid-column:1/-1;grid-row:3;gap:5px 10px}.hs-hero-footer-bar{justify-content:space-between;padding:4px 13px 10px}.hs-hero-top-controls{position:static;gap:8px}.hs-hero-mini-strip{display:flex;overflow-x:auto;gap:8px;margin-top:9px;padding:0 6px 2px}.hs-mini-slide-card{flex:0 0 185px;padding:7px 9px}.hs-mini-thumb{width:40px;height:32px}.hs-3col-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.hs-hub-card{padding:12px;border-radius:12px;gap:8px}.header-top{min-height:67px;padding:12px 14px;gap:8px}.hs-brand-mark{width:32px;height:36px;border-radius:9px}.hs-brand-mark svg{width:19px;height:22px}.hs-main-header .logo-text a{font-size:0.96rem;gap:8px}.hs-header-right-actions{gap:10px;margin-right:4px}.tool-icon-btn,.hs-theme-toggle-btn,.hs-cmd-k-btn{width:34px;height:34px;padding:0;justify-content:center;border-radius:8px;font-size:14px}.hs-auth-icon-btn,.hs-three-dot-btn{width:42px;height:42px;border-radius:11px}.hs-action-subbar-inner{min-height:44px;padding:0 6px;gap:4px}.hs-subbar-item{min-height:44px;padding:0 10px;font-size:12px;gap:4px}.hs-subbar-icon-btn{padding:0 8px;min-width:36px}.hs-subbar-search-flex{padding:5px}.hs-subbar-search-bar{max-width:112px;height:34px;padding:0 8px;font-size:11.5px;gap:5px}.hs-noti-corner-badge{min-width:14px;height:14px;font-size:8.5px}.hs-subbar-balance-btn{min-height:44px;padding:0 10px;gap:5px}.hs-taka-circle{width:19px;height:19px;font-size:11.5px}.hs-balance-amount-txt{font-size:11px}.hs-site-footer{padding:24px 14px calc(76px + env(safe-area-inset-bottom,0px))}.hs-footer-container{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 14px;margin-bottom:18px}}
@media (max-width:767px){.hs-front-page{padding-top:0;padding-left:0;padding-right:0;overflow-x:clip}.hs-hub-section{margin:0 auto 8px;padding:0;width:100%;max-width:100%}.hs-sec-shell,.hs-sec-author_cta .hs-surface-card{padding:10px 0 8px;border-radius:0;border-left:none;border-right:none}.hs-sec-featured_spotlight .hs-sec-shell,.hs-sec-popular_posts .hs-sec-shell,.hs-sec-latest_split_hub .hs-sec-shell{background:transparent;border:none;box-shadow:none;padding:6px 0}.hs-sec-head-row{margin-bottom:0;padding:0 12px 8px}.hs-tab-pills-bar{padding:8px 12px 6px;margin-bottom:0}.hs-featured-grid--wide{grid-template-columns:minmax(0,1fr)}.hs-sec-shell .hs-ds-grid,.hs-sec-shell .hs-ds-grid--3,.hs-sec-shell .hs-popular-grid,.hs-sec-shell .hs-featured-grid,#hs-latest-feed-grid,.hs-sec-tech_hardware_pulse .hs-ds-grid,.hs-sec-tutorials_grid .hs-ds-grid{gap:10px;padding:0}.hs-sec-shell .hs-post-card,.hs-sec-tech_hardware_pulse .hs-post-card,.hs-sec-tutorials_grid .hs-post-card{width:100%;border-radius:16px;margin:0}.hs-post-card[data-mobile-layout="horizontal_left"],.hs-sec-shell .hs-post-card[data-mobile-layout="horizontal_left"],.hs-sec-tutorials_grid .hs-post-card[data-mobile-layout="horizontal_left"],.hs-sec-tech_hardware_pulse .hs-post-card[data-mobile-layout="horizontal_left"]{flex-direction:row;align-items:center;gap:12px;padding:13px 14px}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__media,.hs-sec-shell .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__media,.hs-sec-tutorials_grid .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__media,.hs-sec-tech_hardware_pulse .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__media{width:120px;min-width:120px;height:84px;aspect-ratio:auto;border-radius:10px;flex-shrink:0}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__thumb-fallback-label,.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__cat-overlay{display:none}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__main,.hs-sec-shell .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__main,.hs-sec-tutorials_grid .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__main,.hs-sec-tech_hardware_pulse .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__main{display:flex;flex-direction:column;justify-content:space-between;gap:5px;min-height:84px;min-width:0}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__top{display:flex;align-items:center;gap:6px;margin:0 0 2px;min-width:0}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__badge{display:inline-flex;align-items:center;gap:4px;padding:0;border:none;border-radius:0;background:transparent;color:color-mix(in srgb,var(--hs-cat-tint,#1E40AF) 62%,#0F172A);font-size:10.5px;font-weight:800;letter-spacing:0.02em;text-transform:uppercase;line-height:1.2;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}html[data-theme="dark"] .hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__badge{color:#E2E8F0}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__title{font-size:15px;font-weight:800;line-height:1.34;-webkit-line-clamp:2}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__excerpt,.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__avatar,.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__cta--spotlight-only{display:none}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__foot{border-top:none;padding-top:2px;margin-top:auto;font-size:11px;gap:6px;flex-wrap:nowrap;align-items:center}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__byline{gap:5px;flex:1 1 0%;min-width:0;flex-wrap:nowrap;overflow:hidden}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__author{max-width:96px;min-width:0;flex:0 1 auto;padding:0;border:none;background:transparent;font-size:11px;font-weight:700;color:var(--hs-text-main)}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__time{display:inline-flex;align-items:center;gap:2px;font-size:10.5px;color:var(--hs-text-muted);white-space:nowrap;flex-shrink:0}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__time-ico{font-size:9.5px;line-height:1}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__metrics{gap:6px;font-size:10.5px;flex-shrink:0;margin-left:auto}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__like-btn{min-height:24px;min-width:24px;padding:1px 5px;gap:3px;font-size:10.5px;background:transparent;border:none}.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__stat{gap:2px;font-size:10.5px}.hs-post-card[data-mobile-layout="vertical_top"]{flex-direction:column}.hs-post-card[data-mobile-layout="compact"] .hs-card__media,.hs-post-card[data-mobile-layout="compact"] .hs-card__excerpt,.hs-post-card[data-mobile-layout="minimal"] .hs-card__media,.hs-post-card[data-mobile-layout="minimal"] .hs-card__excerpt{display:none}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"],.hs-card.hs-post-card[data-mobile-layout="spotlight_right"]{display:grid;grid-template-columns:116px minmax(0,1fr);grid-template-rows:auto auto auto auto;column-gap:12px;row-gap:5px;align-items:start;padding:14px 13px 13px}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"]{grid-template-columns:minmax(0,1fr) 118px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__main,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__main,.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__content-top,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__content-top{display:contents}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__media,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__media{display:block;grid-column:1;grid-row:1/4;align-self:center;width:116px;min-width:116px;height:90px;aspect-ratio:auto;border-radius:12px}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__media{grid-column:2;width:118px;min-width:118px;height:92px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__thumb-fallback-label,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__thumb-fallback-label,.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__cat-overlay,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__cat-overlay,.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__date--spotlight-only,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__date--spotlight-only{display:none}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__top,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__top{display:flex;grid-column:2;grid-row:1;justify-self:start;margin:0;max-width:100%}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__top{grid-column:1}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__badge,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__badge{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;background:color-mix(in srgb,var(--hs-cat-tint,#4F46E5) 12%,#EEF2FF);border:1px solid color-mix(in srgb,var(--hs-cat-tint,#4F46E5) 30%,#C7D2FE);color:color-mix(in srgb,var(--hs-cat-tint,#1E40AF) 62%,#0F172A);font-size:9.5px;font-weight:800;text-transform:uppercase;line-height:1.25;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__title,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__title{grid-column:2;grid-row:2;align-self:start;margin:0;font-size:15px;font-weight:800;line-height:1.3;-webkit-line-clamp:3}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__title{grid-column:1}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__excerpt,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__excerpt{display:-webkit-box;grid-column:2;grid-row:3;margin:2px 0 0;font-size:12px;line-height:1.44;color:var(--hs-text-muted);-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__excerpt{grid-column:1}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__foot,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__foot{grid-column:1/-1;grid-row:4;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding-top:9px;margin-top:4px;border-top:1px solid rgba(99,102,241,0.16);font-size:11px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__byline,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__byline{display:inline-flex;align-items:center;flex-wrap:nowrap;gap:6px;flex:1 1 auto;min-width:0;overflow:hidden}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__author,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__author{display:inline-flex;align-items:center;gap:5px;padding:2px 8px 2px 2px;border-radius:999px;background:rgba(99,102,241,0.08);border:1px solid rgba(99,102,241,0.18);font-size:11px;font-weight:700;max-width:118px;min-height:24px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__avatar,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__avatar{display:block;width:18px;height:18px;border-radius:50%}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__like-btn,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__like-btn{min-height:24px;min-width:24px;padding:1px 5px;font-size:11px;background:transparent;border:none}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__cta-bar,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__cta-bar{display:flex;flex:0 0 100%;align-items:center;justify-content:space-between;gap:8px;margin-top:1px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__cta-bar .hs-card__cta,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__cta-bar .hs-card__cta{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:6px 16px;border-radius:999px;background:linear-gradient(135deg,#7E22CE 0%,#4F46E5 100%);color:#fff;font-size:11.5px;font-weight:800;white-space:nowrap}.hs-sec-shell .hs-ds-grid--tools,.hs-sec-shell .hs-ds-grid--academy,.hs-sec-shell .hs-3col-grid{gap:6px;padding:8px 8px 2px}.hs-sec-shell .hs-hub-card,.hs-sec-shell .hs-pro-tool-card,.hs-sec-shell .hs-pro-course-card{padding:9px 10px;gap:5px}.hs-pro-meta-label{font-size:10px}.hs-cat-cards-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;padding:8px 8px 2px}.hs-cat-card{padding:8px 9px;gap:7px}.hs-cat-card__icon{width:30px;height:30px;font-size:15px;border-radius:8px}.hs-cat-card__title{font-size:12px}.hs-cat-card__arrow{display:none}.hs-sec-footer-cta{margin-top:4px;padding:6px 12px 2px;gap:5px}.hs-sec-footer-btn{width:100%}.hs-sec-footer-cta--pair .hs-sec-footer-btn{flex:1 1 calc(50% - 3px);width:auto;padding:7px 10px;font-size:12px}.hs-leaderboard-home-grid{grid-template-columns:1fr;gap:6px}}
@media (max-width:400px){.header-top{min-height:65px;padding:11px 12px}.hs-main-header .logo-text a{font-size:0.90rem}.hs-subbar-item{padding:0 8px;font-size:11.5px;gap:3px}.hs-subbar-icon-btn{padding:0 6px;min-width:32px}.hs-subbar-search-flex{padding:5px 4px}.hs-subbar-search-bar{max-width:92px;height:34px;padding:0 7px;font-size:11px}.hs-subbar-balance-btn{padding:0 8px;gap:4px}.hs-balance-amount-txt{font-size:10.5px}}
@media (max-width:359px){.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__avatar,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__avatar{display:none}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"]{grid-template-columns:minmax(0,1fr) 106px}.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__media{width:106px;min-width:106px;height:82px}}
@media (min-width:390px) and (max-width:767px){.hs-post-card[data-mobile-layout="horizontal_left"] .hs-card__author{max-width:114px}.hs-card.hs-post-card[data-mobile-layout="spotlight_left"] .hs-card__author,.hs-card.hs-post-card[data-mobile-layout="spotlight_right"] .hs-card__author{max-width:124px}}
CSS;

        return trim( $dynamic_vars ) . "\n" . $critical;
    }
}

add_action( 'wp_head', static function (): void {
    if ( is_admin() || is_feed() || is_trackback() ) {
        return;
    }
    if ( is_front_page() ) {
        echo '<style id="hs-critical-css">' . hs_get_homepage_critical_css() . "</style>\n";
    }
}, 2 );

add_action( 'wp_enqueue_scripts', static function (): void {
    $conditional_only = (bool) hs_get_setting( 'conditional_assets_only', true );
    $defer_js         = (bool) hs_get_setting( 'defer_non_critical_js', true );

    $asset_ver = static function ( string $rel_path ): string {
        $full_path = HS_THEME_DIR . $rel_path;
        if ( file_exists( $full_path ) ) {
            $mtime = @filemtime( $full_path );
            if ( false !== $mtime ) {
                return HS_THEME_VERSION . '.' . (string) $mtime;
            }
        }
        return HS_THEME_VERSION;
    };

    $style_ver  = HS_THEME_VERSION;
    $style_file = HS_THEME_DIR . '/style.css';
    if ( file_exists( $style_file ) ) {
        $mtime = @filemtime( $style_file );
        if ( false !== $mtime ) {
            $style_ver = HS_THEME_VERSION . '.' . (string) $mtime;
        }
    }

    // Base Typography & Core Theme Styles
    wp_enqueue_style(
        'hs-google-fonts',
        'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap',
        array(),
        null
    );
    // Guest homepage uses critical CSS + hs-hub-2040 + hs-design-tokens exclusively; skip legacy theme.css/style.css (-14 KiB compressed CSS)
    if ( ! is_front_page() || is_user_logged_in() ) {
        wp_enqueue_style( 'hs-theme-style', get_stylesheet_uri(), array(), $style_ver );
        wp_enqueue_style( 'hs-theme-layout', HS_THEME_URI . '/assets/css/theme.css', array(), $asset_ver( '/assets/css/theme.css' ) );
    }
    wp_enqueue_style( 'hs-hub-2040', HS_THEME_URI . '/assets/css/hs-2040-hub.css', array(), $asset_ver( '/assets/css/hs-2040-hub.css' ) );
    wp_enqueue_style( 'hs-design-tokens', HS_THEME_URI . '/assets/css/hs-design-tokens.css', array( 'hs-hub-2040' ), $asset_ver( '/assets/css/hs-design-tokens.css' ) );

    // Strip unused WordPress Block / Global CSS bloat on custom hub & app templates
    $uses_block_content = is_singular( array( 'post', 'page', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'code', 'projects', 'hs_resource', 'hs_notice' ) )
        && ! is_front_page();
    if ( ! $uses_block_content ) {
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'wc-blocks-style' );
        wp_dequeue_style( 'classic-theme-styles' );
        wp_dequeue_style( 'global-styles' );
    }

    // Strip unused WordPress frontend JS overhead
    wp_deregister_script( 'wp-embed' );
    if ( ! is_singular() ) {
        wp_dequeue_script( 'comment-reply' );
    }
    if ( ! is_customize_preview() ) {
        $wp_scripts = wp_scripts();
        if ( isset( $wp_scripts->registered['jquery'] ) && is_array( $wp_scripts->registered['jquery']->deps ) ) {
            $wp_scripts->registered['jquery']->deps = array_diff(
                $wp_scripts->registered['jquery']->deps,
                array( 'jquery-migrate' )
            );
        }
    }

    // Inject dynamic theme & Design System variables on non-homepage routes (homepage receives them at 0ms in #hs-critical-css)
    if ( ! is_front_page() ) {
        if ( class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ) {
            wp_add_inline_style(
                'hs-hub-2040',
                \HackersShikkhok\Theme\Core\DesignSystemManager::get_inline_css_variables()
            );
        } else {
            $primary   = sanitize_hex_color( (string) hs_get_setting( 'primary_color', '#2563EB' ) ) ?: '#2563EB';
            $secondary = sanitize_hex_color( (string) hs_get_setting( 'secondary_color', '#4F46E5' ) ) ?: '#4F46E5';
            $accent    = sanitize_hex_color( (string) hs_get_setting( 'accent_color', '#0F766E' ) ) ?: '#0F766E';
            wp_add_inline_style(
                'hs-hub-2040',
                ":root{--hs-neon:{$primary};--hs-secondary:{$secondary};--hs-neon-blue:{$accent};}"
            );
        }
    }

    // Core Interactive Scripts (footer-loaded + deferred cleanly)
    wp_enqueue_script( 'hs-theme-script', HS_THEME_URI . '/assets/js/theme.js', array(), $asset_ver( '/assets/js/theme.js' ), true );
    wp_enqueue_script( 'hs-ui-script', HS_THEME_URI . '/assets/js/hs-ui.js', array(), $asset_ver( '/assets/js/hs-ui.js' ), true );
    wp_enqueue_script( 'hs-i18n-engine', HS_THEME_URI . '/assets/js/i18n-engine.js', array(), $asset_ver( '/assets/js/i18n-engine.js' ), true );

    // Conditional LMS Styles & Terminal Engine
    $is_lms_context = is_page_template( array( 'page-academy.php', 'page-dashboard.php', 'page-cyber-command.php', 'page-desktop.php' ) )
        || is_page( array( 'academy', 'dashboard', 'cyber-command', 'desktop' ) )
        || is_singular( array( 'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' ) )
        || is_post_type_archive( 'hs_course' )
        || is_tax( 'hs_faculty' );

    if ( ! $conditional_only || $is_lms_context ) {
        wp_enqueue_style( 'hs-cyber-lms', HS_THEME_URI . '/assets/css/cyber-lms.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/cyber-lms.css' ) );
        wp_enqueue_script( 'hs-theming-engine', HS_THEME_URI . '/assets/js/theming-engine.js', array(), $asset_ver( '/assets/js/theming-engine.js' ), true );
        wp_enqueue_script( 'hs-terminal-engine', HS_THEME_URI . '/assets/js/terminal-engine.js', array(), $asset_ver( '/assets/js/terminal-engine.js' ), true );
    }

    // Conditional Cyber Command Assets
    $is_command_context = is_page_template( 'page-cyber-command.php' ) || is_page( 'cyber-command' ) || (bool) get_query_var( 'hs_cyber_command' );
    if ( $is_command_context && hs_is_module_enabled( 'mod_security_saas' ) ) {
        wp_enqueue_style( 'hs-cyber-command', HS_THEME_URI . '/assets/css/cyber-command.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/cyber-command.css' ) );
        wp_enqueue_script( 'hs-cyber-command-js', HS_THEME_URI . '/assets/js/cyber-command.js', array(), $asset_ver( '/assets/js/cyber-command.js' ), true );
    }

    // Conditional Tools Engine Assets
    $req_path = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    $is_tools_context = is_page_template( array( 'page-tools-lab.php', 'page-platform-center.php', 'page-center.php' ) )
        || is_page( array( 'tools', 'tools-lab', 'platform-center', 'center' ) )
        || is_singular( 'tools' )
        || is_post_type_archive( 'tools' )
        || str_starts_with( ltrim( $req_path, '/' ), 'tools' );

    if ( $is_tools_context && hs_is_module_enabled( 'mod_tools_engine' ) ) {
        wp_enqueue_style( 'hs-tools-engine', HS_THEME_URI . '/assets/css/tools-engine.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/tools-engine.css' ) );
        wp_enqueue_script( 'hs-tools-engine', HS_THEME_URI . '/assets/js/tools-engine.js', array(), $asset_ver( '/assets/js/tools-engine.js' ), true );
        wp_enqueue_script( 'hs-verified-tools-runtime', HS_THEME_URI . '/assets/js/hs-verified-tools-runtime.js', array(), $asset_ver( '/assets/js/hs-verified-tools-runtime.js' ), true );
    }

    // Conditional Code Library & Editor Assets
    $is_code_context = is_singular( 'code' )
        || is_post_type_archive( 'code' )
        || is_page_template( array( 'page-tools-lab.php', 'page-app-maker.php', 'page-academy.php' ) )
        || is_page( array( 'tools-lab', 'app-maker', 'app-studio', 'academy' ) );

    if ( $is_code_context && hs_is_module_enabled( 'mod_code_library' ) ) {
        wp_enqueue_style( 'hs-code-library', HS_THEME_URI . '/assets/css/code-library.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/code-library.css' ) );
        wp_enqueue_script( 'hs-code-editor', HS_THEME_URI . '/assets/js/code-editor.js', array(), $asset_ver( '/assets/js/code-editor.js' ), true );
    }

    // Conditional Live Demo Sandbox Assets
    $is_demo_context = is_singular( array( 'projects', 'code' ) )
        || is_page_template( array( 'page-app-maker.php', 'page-platform-center.php', 'page-tools-lab.php' ) )
        || is_page( array( 'app-maker', 'app-studio', 'platform-center', 'tools-lab' ) );

    if ( $is_demo_context && hs_is_module_enabled( 'mod_live_demo' ) ) {
        wp_enqueue_style( 'hs-live-demo', HS_THEME_URI . '/assets/css/live-demo.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/live-demo.css' ) );
        wp_enqueue_script( 'hs-live-demo', HS_THEME_URI . '/assets/js/live-demo.js', array(), $asset_ver( '/assets/js/live-demo.js' ), true );
    }

    // Conditional Editorial Article Blocks CSS
    if ( is_singular( array( 'post', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'code', 'projects', 'hs_resource', 'hs_video', 'hs_cyber_lab' ) ) ) {
        wp_enqueue_style( 'hs-article-blocks', HS_THEME_URI . '/assets/css/hs-article-blocks.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/hs-article-blocks.css' ) );
    }

    // Unified Runtime Payload
    $payload = array(
        'ajax_url'          => admin_url( 'admin-ajax.php' ),
        'ajax_nonce'        => wp_create_nonce( 'hs_ajax_nonce' ),
        'rest_url'          => esc_url_raw( rest_url( 'hackersshikkhok/v1/' ) ),
        'rest_nonce'        => wp_create_nonce( 'wp_rest' ),
        'site_url'          => home_url( '/' ),
        'theme_url'         => HS_THEME_URI,
        'is_user_logged_in' => is_user_logged_in(),
        'current_user_id'   => get_current_user_id(),
        'official_brand'    => (string) hs_get_setting( 'brand_name', 'HackersShikkhok' ),
        'official_site_url' => 'https://hackersshikkhok.com',
    );

    wp_localize_script( 'hs-theme-script', 'hsThemeData', $payload );
    wp_localize_script( 'hs-i18n-engine', 'hsI18nData', $payload );
    if ( wp_script_is( 'hs-terminal-engine', 'enqueued' ) ) {
        wp_localize_script( 'hs-terminal-engine', 'hsTerminalData', $payload );
    }
    if ( wp_script_is( 'hs-cyber-command-js', 'enqueued' ) ) {
        wp_localize_script( 'hs-cyber-command-js', 'hsCommandData', $payload );
    }

    if ( $defer_js ) {
        $defer_handles = array(
            'hs-theme-script',
            'hs-ui-script',
            'hs-theming-engine',
            'hs-i18n-engine',
            'hs-terminal-engine',
            'hs-cyber-command-js',
            'hs-tools-engine',
            'hs-verified-tools-runtime',
            'hs-code-editor',
            'hs-live-demo',
        );
        foreach ( $defer_handles as $handle ) {
            if ( wp_script_is( $handle, 'enqueued' ) ) {
                wp_script_add_data( $handle, 'strategy', 'defer' );
            }
        }
    }
} );

// Load Admin Settings CSS & Control Center JS strictly on HackersShikkhok admin screens
add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
    if ( str_contains( $hook, 'hs-' ) || str_contains( $hook, 'hackersshikkhok' ) ) {
        $admin_css_ver = HS_THEME_VERSION . '.' . ( file_exists( HS_THEME_DIR . '/assets/css/admin-settings.css' ) ? (string) @filemtime( HS_THEME_DIR . '/assets/css/admin-settings.css' ) : '1' );
        $admin_js_ver  = HS_THEME_VERSION . '.' . ( file_exists( HS_THEME_DIR . '/assets/js/admin-control-center.js' ) ? (string) @filemtime( HS_THEME_DIR . '/assets/js/admin-control-center.js' ) : '1' );
        wp_enqueue_style( 'hs-admin-settings', HS_THEME_URI . '/assets/css/admin-settings.css', array(), $admin_css_ver );
        wp_enqueue_script( 'hs-admin-control-center', HS_THEME_URI . '/assets/js/admin-control-center.js', array(), $admin_js_ver, true );
        wp_localize_script( 'hs-admin-control-center', 'hsAdminControl', array(
            'rest_url' => esc_url_raw( rest_url( 'hackersshikkhok/v1/' ) ),
            'nonce'    => wp_create_nonce( 'wp_rest' ),
            'home_url' => home_url( '/' ),
        ) );
    }
} );

// Preload homepage hero (with responsive imagesrcset/imagesizes matching mobile/desktop) & singular LCP image early in <head>
add_action( 'wp_head', static function (): void {
    if ( is_admin() || is_feed() ) {
        return;
    }
    if ( is_front_page() ) {
        $ds_cfg      = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' )
            ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_active()
            : array();
        $ds_sections = is_array( $ds_cfg['sections'] ?? null ) ? $ds_cfg['sections'] : array();
        $ds_vis      = is_array( $ds_sections['visibility'] ?? null ) ? $ds_sections['visibility'] : array();
        $cache_ver   = md5( wp_json_encode( array( $ds_sections, $ds_cfg['hero'] ?? array() ) ) ?: 'v3' );

        $lcp_meta = function_exists( 'hs_cache_remember' )
            ? hs_cache_remember(
                'home_lcp_thumb_v3_' . $cache_ver,
                static function () use ( $ds_cfg, $ds_sections, $ds_vis ): array {
                    $default_order = array(
                        'featured_spotlight',
                        'popular_posts',
                        'latest_split_hub',
                        'pillars_directory',
                        'community_forum',
                        'tools_showcase',
                        'academy_showcase',
                        'community_leaderboard',
                        'stories_bar',
                        'hero_trending',
                        'search_bar',
                        'notice_bar',
                        'tech_hardware_pulse',
                        'tutorials_grid',
                        'video_hub',
                        'author_cta',
                    );
                    $order = ! empty( $ds_sections['order'] ) && is_array( $ds_sections['order'] )
                        ? $ds_sections['order']
                        : $default_order;
                    foreach ( $default_order as $dsec ) {
                        if ( ! in_array( $dsec, $order, true ) ) {
                            $order[] = $dsec;
                        }
                    }

                    $is_vis = static function ( string $key, string $legacy = '' ) use ( $ds_vis ): bool {
                        if ( array_key_exists( $key, $ds_vis ) ) {
                            return (bool) $ds_vis[ $key ];
                        }
                        return '' !== $legacy ? (bool) hs_get_setting( $legacy, true ) : true;
                    };

                    $first_id = 0;
                    $img_size = 'medium';
                    $img_sizes = '(max-width: 767px) 136px, 340px';
                    $editorial_pts = array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'tech_news', 'device_review' );

                    foreach ( $order as $sec_key ) {
                        if ( 'hero_trending' === $sec_key && $is_vis( 'hero_trending', 'home_show_trending_slider' ) && (bool) hs_get_setting( 'home_show_trending_slider', true ) ) {
                            $hero_cfg     = is_array( $ds_cfg['hero'] ?? null ) ? $ds_cfg['hero'] : array();
                            $pt_mode      = sanitize_key( (string) hs_get_setting( 'trending_slider_post_types', 'all_editorial' ) );
                            $post_types   = match ( $pt_mode ) {
                                'post_only'      => array( 'post' ),
                                'tutorials_only' => array( 'tutorials' ),
                                default          => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
                            };
                            $curated_raw  = (string) ( $hero_cfg['curated_ids'] ?? hs_get_setting( 'trending_slider_post_ids', '' ) );
                            $curated_ids  = array_values( array_filter( array_map( 'intval', explode( ',', $curated_raw ) ), static fn( int $id ): bool => $id > 0 ) );
                            $slide_source = sanitize_key( (string) ( $hero_cfg['source'] ?? hs_get_setting( 'trending_slider_source', 'curated_fallback' ) ) );
                            $sticky       = array_values( array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) ) );
                            $pool         = ! empty( $curated_ids ) ? $curated_ids : ( 'curated_fallback' === $slide_source ? $sticky : array() );
                            $pids         = ! empty( $pool ) ? get_posts( array(
                                'post__in'       => $pool,
                                'orderby'        => 'post__in',
                                'post_type'      => $post_types,
                                'post_status'    => 'publish',
                                'posts_per_page' => 1,
                                'fields'         => 'ids',
                                'no_found_rows'  => true,
                            ) ) : array();
                            if ( empty( $pids ) ) {
                                $pids = get_posts( array(
                                    'post_type'      => $post_types,
                                    'post_status'    => 'publish',
                                    'posts_per_page' => 1,
                                    'orderby'        => 'date',
                                    'order'          => 'DESC',
                                    'fields'         => 'ids',
                                    'no_found_rows'  => true,
                                ) );
                            }
                            if ( ! empty( $pids ) ) {
                                $first_id  = (int) $pids[0];
                                $img_size  = 'medium_large';
                                $img_sizes = '(max-width: 767px) 120px, 460px';
                                break;
                            }
                        } elseif ( 'featured_spotlight' === $sec_key && $is_vis( 'featured_spotlight' ) ) {
                            $spot_raw  = (string) ( $ds_sections['spotlight_ids'] ?? hs_get_setting( 'home_curated_post_ids', '' ) );
                            $spot_ids  = array_values( array_filter( array_map( 'intval', explode( ',', $spot_raw ) ), static fn( int $id ): bool => $id > 0 ) );
                            $f_cat     = sanitize_text_field( (string) ( $ds_sections['featured_category'] ?? hs_get_setting( 'featured_category', '' ) ) );
                            $pids      = ! empty( $spot_ids ) ? get_posts( array(
                                'post__in'       => $spot_ids,
                                'orderby'        => 'post__in',
                                'post_type'      => $editorial_pts,
                                'post_status'    => 'publish',
                                'posts_per_page' => 1,
                                'fields'         => 'ids',
                                'no_found_rows'  => true,
                            ) ) : array();
                            if ( empty( $pids ) && '' !== $f_cat && 'all' !== $f_cat ) {
                                $pids = get_posts( array(
                                    'post_type'           => $editorial_pts,
                                    'post_status'         => 'publish',
                                    'category_name'       => $f_cat,
                                    'posts_per_page'      => 1,
                                    'orderby'             => 'date',
                                    'order'               => 'DESC',
                                    'ignore_sticky_posts' => true,
                                    'fields'              => 'ids',
                                    'no_found_rows'       => true,
                                ) );
                            }
                            if ( empty( $pids ) ) {
                                $pids = get_posts( array(
                                    'post_type'           => $editorial_pts,
                                    'post_status'         => 'publish',
                                    'posts_per_page'      => 1,
                                    'orderby'             => 'date',
                                    'order'               => 'DESC',
                                    'ignore_sticky_posts' => true,
                                    'fields'              => 'ids',
                                    'no_found_rows'       => true,
                                ) );
                            }
                            if ( ! empty( $pids ) ) {
                                $first_id = (int) $pids[0];
                                break;
                            }
                        } elseif ( 'popular_posts' === $sec_key && $is_vis( 'popular_posts', 'home_show_popular_posts' ) ) {
                            $w_likes       = (float) hs_get_setting( 'popular_weight_likes', 1.0 );
                            $w_comms       = (float) hs_get_setting( 'popular_weight_comments', 1.5 );
                            $w_views       = (float) hs_get_setting( 'popular_weight_views', 0.5 );
                            $candidate_ids = get_posts( array(
                                'post_type'              => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
                                'posts_per_page'         => 35,
                                'post_status'            => 'publish',
                                'fields'                 => 'ids',
                                'no_found_rows'          => true,
                                'update_post_term_cache' => false,
                            ) );
                            if ( ! empty( $candidate_ids ) ) {
                                update_meta_cache( 'post', $candidate_ids );
                                $scores = array();
                                foreach ( $candidate_ids as $cid ) {
                                    $cid            = (int) $cid;
                                    $scores[ $cid ] = ( (int) get_post_meta( $cid, 'hs_likes_count', true ) * $w_likes )
                                        + ( (int) get_comments_number( $cid ) * $w_comms )
                                        + ( (int) get_post_meta( $cid, 'hs_views_count', true ) * $w_views );
                                }
                                arsort( $scores );
                                $top_ids = array_keys( $scores );
                                if ( ! empty( $top_ids ) ) {
                                    $first_id = (int) $top_ids[0];
                                    break;
                                }
                            }
                        } elseif ( 'latest_split_hub' === $sec_key && $is_vis( 'latest_split_hub', 'home_show_latest_feed' ) ) {
                            $sort = sanitize_key( (string) ( $ds_sections['latest_sort'] ?? 'date' ) );
                            $l_args = array(
                                'post_type'           => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'device_review', 'tech_news' ),
                                'post_status'         => 'publish',
                                'posts_per_page'      => 1,
                                'ignore_sticky_posts' => true,
                                'fields'              => 'ids',
                                'no_found_rows'       => true,
                            );
                            if ( 'views' === $sort ) {
                                $l_args['meta_key'] = 'hs_views_count';
                                $l_args['orderby']  = 'meta_value_num';
                            } elseif ( 'likes' === $sort ) {
                                $l_args['meta_key'] = 'hs_likes_count';
                                $l_args['orderby']  = 'meta_value_num';
                            } elseif ( 'comments' === $sort ) {
                                $l_args['orderby'] = 'comment_count';
                            } else {
                                $l_args['orderby'] = 'date';
                            }
                            $l_args['order'] = 'DESC';
                            $pids = get_posts( $l_args );
                            if ( ! empty( $pids ) ) {
                                $first_id = (int) $pids[0];
                                break;
                            }
                        } elseif ( 'tech_hardware_pulse' === $sec_key && $is_vis( 'tech_hardware_pulse' ) ) {
                            $pids = get_posts( array(
                                'post_type'      => array( 'tech_news', 'device_review', 'device_price' ),
                                'post_status'    => 'publish',
                                'posts_per_page' => 1,
                                'orderby'        => 'date',
                                'order'          => 'DESC',
                                'fields'         => 'ids',
                                'no_found_rows'  => true,
                            ) );
                            if ( ! empty( $pids ) ) {
                                $first_id = (int) $pids[0];
                                break;
                            }
                        } elseif ( 'tutorials_grid' === $sec_key && $is_vis( 'tutorials_grid', 'home_show_tutorials' ) ) {
                            $pids = get_posts( array(
                                'post_type'      => array( 'tutorials', 'post' ),
                                'post_status'    => 'publish',
                                'posts_per_page' => 1,
                                'fields'         => 'ids',
                                'no_found_rows'  => true,
                            ) );
                            if ( ! empty( $pids ) ) {
                                $first_id = (int) $pids[0];
                                break;
                            }
                        }
                    }

                    $thumb_id = $first_id > 0 ? (int) get_post_thumbnail_id( $first_id ) : 0;
                    if ( $thumb_id <= 0 ) {
                        return array( 'href' => '', 'srcset' => '', 'sizes' => $img_sizes );
                    }
                    return array(
                        'href'   => (string) ( wp_get_attachment_image_url( $thumb_id, $img_size ) ?: '' ),
                        'srcset' => (string) ( wp_get_attachment_image_srcset( $thumb_id, $img_size ) ?: '' ),
                        'sizes'  => $img_sizes,
                    );
                },
                600
            )
            : array();

        $lcp_url    = (string) ( $lcp_meta['href'] ?? '' );
        $lcp_srcset = (string) ( $lcp_meta['srcset'] ?? '' );
        $lcp_sizes  = (string) ( $lcp_meta['sizes'] ?? '(max-width: 767px) 136px, 340px' );
        if ( '' !== $lcp_url ) {
            echo '<link rel="preload" as="image" href="' . esc_url( $lcp_url ) . '"';
            if ( '' !== $lcp_srcset ) {
                echo ' imagesrcset="' . esc_attr( $lcp_srcset ) . '" imagesizes="' . esc_attr( $lcp_sizes ) . '"';
            }
            echo ' fetchpriority="high" />' . "\n";
        }
        return;
    }
    if ( ! is_singular() ) {
        return;
    }
    $pid      = (int) get_the_ID();
    $thumb_id = $pid ? (int) get_post_thumbnail_id( $pid ) : 0;
    if ( $thumb_id > 0 ) {
        $src    = wp_get_attachment_image_src( $thumb_id, 'large' );
        $srcset = wp_get_attachment_image_srcset( $thumb_id, 'large' );
        if ( is_array( $src ) && ! empty( $src[0] ) ) {
            echo '<link rel="preload" as="image" href="' . esc_url( (string) $src[0] ) . '"';
            if ( is_string( $srcset ) && '' !== $srcset ) {
                echo ' imagesrcset="' . esc_attr( $srcset ) . '" imagesizes="(max-width: 767px) 92vw, 760px"';
            }
            echo ' fetchpriority="high" />' . "\n";
        }
    }
}, 3 );

// Eliminate render-blocking CSS: fonts/legacy always async, and on homepage full stylesheets load async behind #hs-critical-css
add_filter( 'style_loader_tag', static function ( string $tag, string $handle, string $href ): string {
    if ( is_admin() ) {
        return $tag;
    }
    $async_handles = array( 'hs-google-fonts', 'hs-theme-style', 'hs-theme-layout', 'hs-cyber-lms' );
    if ( is_front_page() ) {
        $async_handles[] = 'hs-hub-2040';
        $async_handles[] = 'hs-design-tokens';
    }
    if ( in_array( $handle, $async_handles, true ) || str_contains( $href, 'fonts.googleapis.com' ) ) {
        if ( str_contains( $tag, 'onload=' ) ) {
            return $tag;
        }
        $async_tag = preg_replace( '/\bmedia=([\'"])[^\'"]*\1/i', 'media="print" onload="this.onload=null;this.media=\'all\'"', $tag );
        if ( ! is_string( $async_tag ) || $async_tag === $tag ) {
            $async_tag = str_replace( '<link ', '<link media="print" onload="this.onload=null;this.media=\'all\'" ', $tag );
        }
        $noscript_tag = preg_replace( '/\bid=([\'"])[^\'"]*\1\s*/i', '', $tag ) ?? $tag;
        return $async_tag . '<noscript>' . $noscript_tag . "</noscript>\n";
    }
    return $tag;
}, 10, 3 );
