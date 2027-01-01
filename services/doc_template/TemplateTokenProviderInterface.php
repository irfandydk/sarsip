<?php
declare(strict_types=1);

/**
 * Kontrak penyedia token & sumber repeater tabel untuk Shared Word-Canvas Template Engine.
 * Memungkinkan modul Pengadaan maupun Bank Template Dokumen Administrasi memakai editor,
 * importer .docx, renderer, dan asisten AI yang sama.
 */
interface TemplateTokenProviderInterface
{
    public function moduleKey(): string;

    /**
     * @return array<string, list<string>>
     */
    public function tokenGroups(): array;

    /**
     * @return array<string, string>
     */
    public function tokenDescriptions(): array;

    /**
     * @return list<string>
     */
    public function allowedTokens(): array;

    /**
     * @return array<string, array{label: string, columns: list<array{key: string, header: string, align: string, width_pct: float}>}>
     */
    public function repeaterSources(): array;

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $meta
     * @return array<string, string>
     */
    public function sampleTokens(array $settings, array $meta = []): array;
}
