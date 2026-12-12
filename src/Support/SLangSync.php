<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

/**
 * Keeps sLang's default-language copy of a document in step with an MCP update.
 *
 * Once a document has sLang rows, sLang renders every language from them, the default one
 * included, so a change to site_content alone does not show. sLang's own form saves the default
 * language's row and copies it into site_content; this goes the other way for document saves that
 * do not come from that form. Only rows that already exist are updated: a new row holding only
 * the changed fields would replace the other fields of the page with empty values.
 */
final class SLangSync
{
    private const FACADE = 'Seiger\\sLang\\Facades\\sLang';
    private const CONTENT_MODEL = 'Seiger\\sLang\\Models\\sLangContent';
    private const TV_MODEL = 'Seiger\\sLang\\Models\\sLangTmplvarContentvalue';

    /** site_content columns sLang also keeps per language. */
    public const FIELDS = ['pagetitle', 'longtitle', 'description', 'introtext', 'content', 'menutitle'];

    /** sLang's default language, or null when sLang is not installed. */
    public static function defaultLanguage(): ?string
    {
        if (!class_exists(self::FACADE) || !class_exists(self::CONTENT_MODEL)) {
            return null;
        }

        try {
            $lang = trim((string)(self::FACADE)::langDefault());
        } catch (\Throwable) {
            return null;
        }

        return $lang !== '' ? $lang : null;
    }

    /**
     * Copy saved document fields and TV values into the default language's existing sLang rows.
     *
     * @param  array<string, mixed>  $fields  saved values of the document fields the call set
     * @param  array<string, string>  $tvs  saved TV values keyed by TV name
     * @param  array<string, int>  $tvIds  TV ids keyed by TV name
     */
    public static function syncDefault(string $lang, int $documentId, array $fields, array $tvs, array $tvIds): void
    {
        $fields = array_map(
            static fn(mixed $value): string => (string)$value,
            array_intersect_key($fields, array_flip(self::FIELDS))
        );

        if ($fields !== []) {
            $row = (self::CONTENT_MODEL)::query()
                ->withoutGlobalScope('language')
                ->where('resource', $documentId)
                ->where('lang', $lang)
                ->first();
            $row?->fill($fields)->save();
        }

        if (!class_exists(self::TV_MODEL)) {
            return;
        }

        foreach ($tvs as $name => $value) {
            if (!isset($tvIds[$name])) {
                continue;
            }

            (self::TV_MODEL)::query()
                ->where('contentid', $documentId)
                ->where('tmplvarid', $tvIds[$name])
                ->where('lang', $lang)
                ->update(['value' => (string)$value]);
        }
    }
}
