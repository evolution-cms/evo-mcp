<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/../../src/Support/SLangSync.php';

    function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    assertTrue(EvolutionCMS\eMCP\Support\SLangSync::defaultLanguage() === null, 'Without sLang there is no default language to sync');
}

/** Minimal stand-ins for sLang's facade and models that record what is written. */
namespace Seiger\sLang\Facades {
    if (!class_exists(sLang::class, false)) {
        final class sLang
        {
            public static string $default = 'sk';

            public static function langDefault(): string
            {
                return self::$default;
            }
        }
    }
}

namespace Seiger\sLang\Models {
    final class Store
    {
        /** @var array<string, array<string, mixed>> content rows keyed "resource:lang" */
        public static array $content = [];

        /** @var array<string, string> TV values keyed "contentid:tmplvarid:lang" */
        public static array $tvs = [];

        public static bool $scopeRemoved = false;
    }

    final class Query
    {
        /** @var array<string, mixed> */
        private array $where = [];

        public function withoutGlobalScope(string $scope): self
        {
            Store::$scopeRemoved = $scope === 'language';

            return $this;
        }

        public function where(string $column, mixed $value): self
        {
            $this->where[$column] = $value;

            return $this;
        }

        public function first(): ?sLangContent
        {
            $key = $this->where['resource'] . ':' . $this->where['lang'];

            return isset(Store::$content[$key]) ? new sLangContent($key) : null;
        }

        /** @param array<string, mixed> $values */
        public function update(array $values): int
        {
            $key = $this->where['contentid'] . ':' . $this->where['tmplvarid'] . ':' . $this->where['lang'];
            if (!isset(Store::$tvs[$key])) {
                return 0;
            }
            Store::$tvs[$key] = $values['value'];

            return 1;
        }
    }

    if (!class_exists(sLangContent::class, false)) {
        final class sLangContent
        {
            /** @var array<string, mixed> */
            private array $pending = [];

            public function __construct(private readonly string $key = '')
            {
            }

            public static function query(): Query
            {
                return new Query();
            }

            /** @param array<string, mixed> $values */
            public function fill(array $values): self
            {
                $this->pending = $values;

                return $this;
            }

            public function save(): bool
            {
                Store::$content[$this->key] = $this->pending + Store::$content[$this->key];

                return true;
            }
        }
    }

    if (!class_exists(sLangTmplvarContentvalue::class, false)) {
        final class sLangTmplvarContentvalue
        {
            public static function query(): Query
            {
                return new Query();
            }
        }
    }
}

namespace {
    use EvolutionCMS\eMCP\Support\SLangSync;
    use Seiger\sLang\Models\Store;

    assertTrue(SLangSync::defaultLanguage() === 'sk', 'The default language comes from sLang');

    Store::$content = [
        '7:sk' => ['pagetitle' => 'Old', 'content' => 'Old body', 'seotitle' => 'SEO'],
        '7:en' => ['pagetitle' => 'Old EN', 'content' => 'Old EN body'],
    ];
    Store::$tvs = ['7:3:sk' => 'old', '7:3:en' => 'old en', '7:4:sk' => 'other'];

    SLangSync::syncDefault('sk', 7, ['pagetitle' => 'New', 'introtext' => null, 'alias' => 'new', 'published' => 1], ['price' => '10', 'unknown' => 'x'], ['price' => 3]);

    assertTrue(Store::$scopeRemoved, 'The language scope must be lifted to find the default row');
    assertTrue(Store::$content['7:sk']['pagetitle'] === 'New', 'The default language row gets the new pagetitle');
    assertTrue(Store::$content['7:sk']['introtext'] === '', 'A null field is stored as an empty string');
    assertTrue(Store::$content['7:sk']['content'] === 'Old body', 'Fields the call did not set are kept');
    assertTrue(Store::$content['7:sk']['seotitle'] === 'SEO', 'sLang-only fields are kept');
    assertTrue(!isset(Store::$content['7:sk']['alias']) && !isset(Store::$content['7:sk']['published']), 'Only text fields sLang keeps are copied');
    assertTrue(Store::$content['7:en']['pagetitle'] === 'Old EN', 'Other languages are left alone');
    assertTrue(Store::$tvs['7:3:sk'] === '10', 'The default language TV value is updated');
    assertTrue(Store::$tvs['7:3:en'] === 'old en' && Store::$tvs['7:4:sk'] === 'other', 'Other languages and TVs are left alone');

    // A document without sLang rows renders from site_content; no row may be created for it.
    SLangSync::syncDefault('sk', 8, ['pagetitle' => 'Fresh'], ['price' => '5'], ['price' => 3]);
    assertTrue(!isset(Store::$content['8:sk']) && !isset(Store::$tvs['8:3:sk']), 'Missing rows are not created');

    echo "sLang sync checks passed.\n";
}
