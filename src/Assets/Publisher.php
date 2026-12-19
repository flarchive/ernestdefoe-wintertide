<?php

declare(strict_types=1);

namespace ErnestDefoe\Wintertide\Assets;

use ErnestDefoe\Wintertide\Config;
use Flarum\Foundation\Event\ClearingCache;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\Filesystem as Files;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Writes each look's stylesheet and the forum script to assets/, so a page links only the look it
 * shows and nothing at all outside the season (the script is not in forum.js). Names carry a hash of
 * the contents, so a browser never keeps a stale file. Like core's own assets, the files are written
 * on a cache clear and by the first page that finds them missing; the list of them is cached under
 * the installed version, so an update finds it missing too.
 */
class Publisher
{
    public const DIR = 'extensions/ernestdefoe-wintertide';

    private const ROOT = __DIR__.'/../..';

    private Cloud $assets;

    public function __construct(
        Factory $filesystems,
        private readonly Files $files,
        private readonly Cache $cache,
        private readonly LoggerInterface $log
    ) {
        /** @var Cloud $assets Flarum's disks are all cloud adapters, which know their public URL. */
        $assets = $filesystems->disk('flarum-assets');
        $this->assets = $assets;
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(ClearingCache::class, fn () => $this->publish());
    }

    /**
     * The public URL of each published file: "js" and one per look.
     *
     * @return array<string, string>
     */
    public function urls(): array
    {
        $published = $this->cache->get($this->key());
        if (! is_array($published)) {
            $published = $this->publish();
        }

        $urls = [];
        foreach ($published as $name => $path) {
            if (is_string($name) && is_string($path)) {
                $urls[$name] = $this->assets->url($path);
            }
        }

        return $urls;
    }

    /**
     * Writes every file and forgets the old ones. A failure is logged and leaves the season off for
     * the page (no URLs), never an error.
     *
     * @return array<string, string>
     */
    public function publish(): array
    {
        try {
            $files = ['js' => $this->script()];
            $base = $this->read('resources/css/base.css');
            foreach (Config::LOOKS as $look) {
                $files[$look] = $base."\n".$this->read("resources/css/$look.css");
            }

            $paths = [];
            foreach ($files as $name => $contents) {
                $ext = $name === 'js' ? 'js' : 'css';
                $path = self::DIR."/$name-".substr(md5($contents), 0, 10).".$ext";
                if (! $this->assets->exists($path)) {
                    $this->assets->put($path, $contents);
                }
                $paths[$name] = $path;
            }

            foreach (array_diff($this->assets->files(self::DIR), $paths) as $old) {
                $this->assets->delete($old);
            }

            $this->cache->forever($this->key(), $paths);

            return $paths;
        } catch (Throwable $e) {
            $this->log->error('[ernestdefoe/wintertide] Publishing the theme files failed: '.$e->getMessage(), ['exception' => $e]);
            // Tried again in five minutes, not on every page.
            $this->cache->put($this->key(), [], 300);

            return [];
        }
    }

    private function key(): string
    {
        return 'ernestdefoe-wintertide.published.'.md5(Config::version());
    }

    /** The built forum script, wrapped the way core wraps an extension's forum.js. */
    private function script(): string
    {
        $source = preg_replace('~\n//# sourceMappingURL=.*$~', '', $this->read('js/dist/forum.js')) ?? '';

        return "var module={};\n$source\nflarum.extensions['ernestdefoe-wintertide']=module.exports;";
    }

    private function read(string $file): string
    {
        return $this->files->get(self::ROOT.'/'.$file);
    }
}
