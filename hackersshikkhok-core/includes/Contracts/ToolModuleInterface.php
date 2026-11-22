<?php
declare(strict_types=1);

namespace HackersShikkhok\Core\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modular Tool Contract.
 * Allows future tools to register execution logic, SEO guide blocks, FAQs,
 * and schema cleanly without touching existing tools or templates.
 */
interface ToolModuleInterface {
    public static function get_slug(): string;

    /**
     * @return array{
     *   id:string,
     *   name:string,
     *   category:string,
     *   center:string,
     *   short_desc:string,
     *   mode:string,
     *   sample:string,
     *   guide_steps:array<int,string>,
     *   security_note:string,
     *   faqs:array<int,array{q:string,a:string}>
     * }
     */
    public static function get_definition(): array;

    /**
     * Deterministic server/client fallback processor.
     *
     * @return array{processed:bool, output:string, meta?:array<string,mixed>, error?:string}
     */
    public static function execute( string $input, array $options = array() ): array;
}
