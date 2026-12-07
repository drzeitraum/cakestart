<?php
declare(strict_types=1);

namespace CakeStart\Service;

use Cake\Core\App;
use Cake\Core\Configure;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Table;
use CakeStart\Utility\PublicUrl;
use CakeStart\Model\Table\SectionsTable;
use DateTimeInterface;
use Generator;
use RuntimeException;

class SitemapService
{
    use LocatorAwareTrait;

    protected const MAX_URLS = 50000;
    protected const MAX_BYTES = 52428800;
    private const HEADER = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    private const NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public function generate(?string $baseUrl = null, ?string $basePath = null): array
    {
        $baseUrl = PublicUrl::siteBase($baseUrl, $basePath);

        $directory = rtrim(WWW_ROOT, '/\\') . DIRECTORY_SEPARATOR;
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Sitemap output directory is not writable: ' . $directory);
        }
        $lock = @fopen(TMP . 'cakestart-sitemap.lock', 'c');
        if ($lock === false) throw new RuntimeException('Cannot open sitemap lock file.');

        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Sitemap generation is already running.');
            return $this->publish($baseUrl, $directory);
        } finally {
            fclose($lock);
        }
    }

    private function publish(string $baseUrl, string $directory): array
    {
        $header = self::HEADER . '<urlset xmlns="' . self::NS . '">' . "\n";
        $footer = "</urlset>\n";
        $body = $header;
        $count = $total = 0;
        $chunks = [];

        foreach ($this->entries() as $row) {
            [$path, $modified] = $row;
            $entry = '  <url><loc>' . self::escape($baseUrl . $path) . '</loc>';
            if ($date = self::latestDate($modified)) $entry .= '<lastmod>' . $date . '</lastmod>';
            if (($freq = $row[2] ?? null) !== null) $entry .= '<changefreq>' . self::escape($freq) . '</changefreq>';
            if (($priority = $row[3] ?? null) !== null) $entry .= '<priority>' . self::escape($priority) . '</priority>';
            $entry .= "</url>\n";

            if (strlen($header . $entry . $footer) > static::MAX_BYTES) throw new RuntimeException('A sitemap entry exceeds the XML size limit.');
            if ($count >= static::MAX_URLS || strlen($body) + strlen($entry) + strlen($footer) > static::MAX_BYTES) {
                $chunks[] = $this->writeChunk($directory, $body . $footer);
                $body = $header;
                $count = 0;
            }
            $body .= $entry;
            $count++;
            $total++;
        }

        if ($chunks) {
            $chunks[] = $this->writeChunk($directory, $body . $footer);
            $xml = self::HEADER . '<sitemapindex xmlns="' . self::NS . '">' . "\n";
            foreach ($chunks as $name) $xml .= '  <sitemap><loc>' . self::escape($baseUrl . '/' . $name) . "</loc></sitemap>\n";
            $xml .= "</sitemapindex>\n";
            if (count($chunks) > 50000 || strlen($xml) > 52428800) throw new RuntimeException('The sitemap index exceeds the protocol limit.');
        } else {
            $xml = $body . $footer;
        }

        // Publish the index only after every referenced file is complete.
        $this->writeFile($directory . 'sitemap.xml', $xml);
        $this->cleanupChunks($directory, $chunks);

        return ['urls' => $total, 'files' => count($chunks) + 1];
    }

    protected function entries(): Generator
    {
        $sections = $this->fetchTable('CakeStart.Sections')->find()
            ->select(['id', 'parent_id', 'slug', 'locale', 'page_type', 'controller', 'action', 'prefix', 'item_suffix', 'is_enabled', 'is_indexable', 'is_in_sitemap', 'created', 'modified', 'sitemap_changefreq', 'sitemap_priority'])
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->all();
        $children = [];
        foreach ($sections as $section) $children[(int)$section->parent_id][] = $section;

        $defaults = [self::frequency(Configure::read('CakeStart.Sitemap.changefreq')), self::priority(Configure::read('CakeStart.Sitemap.priority'))];
        $cellDates = $this->cellDates();
        yield from $this->sectionEntries($children, $cellDates, $defaults);
    }

    private function sectionEntries(array $children, array $cellDates, array $inherited, int $parentId = 0, string $base = ''): Generator
    {
        foreach ($children[$parentId] ?? [] as $section) {
            if (!$section->is_enabled) {
                continue;
            }
            $slug = (string)$section->slug;
            if (!preg_match('/^[a-z0-9-]+$/D', $slug)) continue;
            if (($parentId === 0 && ($slug === '404' || SectionsTable::isReservedRootSlug($slug)))
                || (Configure::read('CakeStart.Localization.enabled', false) && $section->page_type === '404')) continue;

            $settings = $this->settings($section, $inherited);
            $path = $base . '/' . $slug;
            $publicPath = $parentId === 0 && $slug === 'home' ? '/' : $path . '/';
            if ($section->is_in_sitemap && $section->is_indexable) {
                $provider = $section->controller && !$section->action ? $this->resourceProvider($section) : null;
                $table = $provider === null && $section->controller && !$section->action
                    ? $this->resourceTable($section)
                    : null;
                $resourceDate = $table ? $this->resourceDate($table, $section) : null;
                $date = self::latestDate($section->modified, $section->created, $cellDates[(int)$section->id] ?? null, $resourceDate);
                yield [$publicPath, $date, ...$settings];
                if ($provider !== null) {
                    yield from $this->itemEntries($provider($section), $section, $path, $children[(int)$section->id] ?? [], $settings);
                } elseif ($table) {
                    yield from $this->resourceEntries($table, $section, $path, $children[(int)$section->id] ?? [], $settings);
                }
            }

            // SEO flags apply to a section and its own resource records, not its child sections.
            yield from $this->sectionEntries($children, $cellDates, $settings, (int)$section->id, $path);
        }
    }

    private function resourceProvider(object $section): ?callable
    {
        $controller = (string)$section->controller;
        $prefix = trim((string)$section->prefix, '/');
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/D', $controller)
            || ($prefix && !preg_match('#^[A-Z][A-Za-z0-9]*(?:/[A-Z][A-Za-z0-9]*)*$#D', $prefix))) {
            return null;
        }
        $key = $prefix === '' ? $controller : $prefix . '/' . $controller;
        $providers = Configure::read('CakeStart.Sitemap.providers', []);
        if (!is_array($providers)) {
            throw new RuntimeException('Invalid sitemap providers configuration.');
        }
        if (!array_key_exists($key, $providers)) {
            return null;
        }

        $provider = $providers[$key];
        if (!is_callable($provider)) {
            throw new RuntimeException('Invalid sitemap provider: ' . $key);
        }

        $class = App::className($controller, $prefix ? 'Controller/' . $prefix : 'Controller', 'Controller');
        if (!$class || !method_exists($class, 'view')) {
            throw new RuntimeException('Sitemap provider requires a resource controller: ' . $key);
        }

        return $provider;
    }

    private function resourceTable(object $section): ?Table
    {
        $controller = (string)$section->controller;
        $prefix = trim((string)$section->prefix, '/');
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/D', $controller)
            || ($prefix && !preg_match('#^[A-Z][A-Za-z0-9]*(?:/[A-Z][A-Za-z0-9]*)*$#D', $prefix))) return null;
        $class = App::className($controller, $prefix ? 'Controller/' . $prefix : 'Controller', 'Controller');
        if (!$class || !method_exists($class, 'view') || !App::className($controller, 'Model/Table', 'Table')) return null;
        $table = $this->fetchTable($controller);
        $schema = $table->getSchema();
        if (!$schema->hasColumn('slug')) return null;
        if (!$table->hasFinder('sitemap')) {
            foreach (['section_id', 'is_enabled', 'is_indexable', 'is_in_sitemap'] as $column) {
                if (!$schema->hasColumn($column)) return null;
            }
        }
        return $table;
    }

    private function resourceEntries(Table $table, object $section, string $path, array $children, array $inherited): Generator
    {
        $schema = $table->getSchema();
        // A custom finder can define resource ownership for non-standard tables.
        $query = $table->hasFinder('sitemap') ? $table->find('sitemap', section: $section)
            : $table->find()->where([$table->aliasField('section_id') => $section->id]);
        foreach (['is_enabled', 'is_indexable', 'is_in_sitemap'] as $column) {
            if ($schema->hasColumn($column)) $query->where([$table->aliasField($column) => true]);
        }
        $fields = ['slug'];
        foreach (['created', 'modified', 'sitemap_changefreq', 'sitemap_priority'] as $column) {
            if ($schema->hasColumn($column)) $fields[] = $column;
        }
        $query->select(array_map($table->aliasField(...), $fields), true)->orderBy([$table->aliasField('slug') => 'ASC'])->disableBufferedResults();

        yield from $this->itemEntries($query->all(), $section, $path, $children, $inherited);
    }

    private function itemEntries(iterable $items, object $section, string $path, array $children, array $inherited): Generator
    {
        $suffix = trim((string)$section->item_suffix);
        $childSlugs = [];
        foreach ($children as $child) $childSlugs[$child->slug] = true;
        foreach ($items as $item) {
            $item = (object)$item;
            if (!(bool)($item->is_enabled ?? true) || !(bool)($item->is_indexable ?? true) || !(bool)($item->is_in_sitemap ?? true)) {
                continue;
            }
            $slug = (string)($item->slug ?? '');
            if (!preg_match('/^[a-z0-9-]+$/D', $slug) || isset($childSlugs[$slug . $suffix])) continue;
            yield [$path . '/' . rawurlencode($slug . $suffix), self::latestDate($item->modified ?? null, $item->created ?? null), ...$this->settings($item, $inherited)];
        }
    }

    private function settings(object $row, array $inherited): array
    {
        return [self::frequency($row->sitemap_changefreq ?? null) ?? $inherited[0], self::priority($row->sitemap_priority ?? null) ?? $inherited[1]];
    }

    private static function frequency(mixed $value): ?string
    {
        return in_array($value, ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], true) ? $value : null;
    }

    private static function priority(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) return null;
        $value = (string)$value;
        return preg_match('/^(?:0(?:\.[0-9]+)?|1(?:\.0+)?)$/D', $value) ? $value : null;
    }

    private static function latestDate(mixed ...$values): ?string
    {
        $latest = null;
        foreach ($values as $value) {
            if ($value instanceof DateTimeInterface) $value = $value->format('Y-m-d');
            if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:$|[ T])/', $value, $match)) continue;
            if (!checkdate((int)$match[2], (int)$match[3], (int)$match[1])) continue;
            $date = substr($value, 0, 10);
            if ($latest === null || $date > $latest) $latest = $date;
        }
        return $latest;
    }

    private function cellDates(): array
    {
        $query = $this->fetchTable('CakeStart.SectionCells')->find();
        $query->select(['section_id', 'latest_created' => $query->func()->max('created', ['string']), 'latest_modified' => $query->func()->max('modified', ['string'])])
            ->groupBy(['section_id'])->disableHydration();
        $dates = [];
        foreach ($query->all() as $row) $dates[(int)$row['section_id']] = self::latestDate($row['latest_created'], $row['latest_modified']);
        return $dates;
    }

    private function resourceDate(Table $table, object $section): ?string
    {
        // Custom ownership must be reflected by touching the section when records change.
        if ($table->hasFinder('sitemap') || !$table->getSchema()->hasColumn('section_id')) return null;
        $query = $table->find();
        $fields = [];
        foreach (['created', 'modified'] as $field) {
            if ($table->getSchema()->hasColumn($field)) $fields[$field] = $query->func()->max($table->aliasField($field), ['string']);
        }
        if (!$fields) return null;
        $row = $query->select($fields)->where([$table->aliasField('section_id') => $section->id])->disableHydration()->first();
        return self::latestDate($row['created'] ?? null, $row['modified'] ?? null);
    }

    private function writeChunk(string $directory, string $xml): string
    {
        // Immutable names keep the previous index valid if a later write fails.
        $name = 'sitemap-' . hash('sha256', $xml) . '.xml';
        $this->writeFile($directory . $name, $xml);
        return $name;
    }

    private function writeFile(string $path, string $xml): void
    {
        $temp = @tempnam(dirname($path), '.sitemap-');
        if ($temp === false) throw new RuntimeException('Cannot create temporary sitemap file.');
        try {
            if (dirname($temp) !== dirname($path) || @file_put_contents($temp, $xml) !== strlen($xml)
                || !@chmod($temp, 0644) || !@rename($temp, $path)) {
                throw new RuntimeException('Cannot publish sitemap: ' . basename($path));
            }
        } finally {
            if (is_file($temp)) @unlink($temp);
        }
    }

    private function cleanupChunks(string $directory, array $current): void
    {
        $current = array_fill_keys($current, true);
        foreach (glob($directory . 'sitemap-*.xml') ?: [] as $path) {
            $name = basename($path);
            if (!preg_match('/^sitemap-[a-f0-9]{64}\.xml$/D', $name) || isset($current[$name])) continue;
            $modified = filemtime($path);
            if ($modified !== false && $modified < time() - 172800) @unlink($path);
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
