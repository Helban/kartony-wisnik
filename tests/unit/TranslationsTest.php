<?php

declare(strict_types=1);

namespace KartonyWisnik\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every wording of ours has a Polish translation and no translation is left without its wording. */
final class TranslationsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private const PHP_CALL = '/->trans\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'(?:(?!->trans\().)*?\'((?:Modules|Shop\.Theme)\.[A-Za-z.]+)\'/s';
    private const SMARTY_CALL = '/\{l\s+s=\'((?:[^\'\\\\]|\\\\.)*)\'[^{}]*?(?:\{[^{}]*\}[^{}]*?)*\bd=\'([A-Za-z.]+)\'/s';

    /** @return iterable<string, array{string, string}> */
    public static function sources(): iterable
    {
        foreach (glob(self::ROOT . '/modules/*', GLOB_ONLYDIR) ?: [] as $module) {
            yield basename($module) => [$module, 'Modules.' . ucfirst(basename($module)) . '.'];
        }
        yield 'theme' => [self::ROOT . '/themes/wisnik', 'Shop.Theme.Wisnik'];
    }

    #[DataProvider('sources')]
    public function testWordingsAndTranslationsMatch(string $directory, string $domainPrefix): void
    {
        $used = $this->wordingsInCode($directory, $domainPrefix);
        $translated = $this->wordingsInFiles($directory, str_replace('.', '', $domainPrefix));

        self::assertNotEmpty($used);
        self::assertSame([], array_values(array_diff($used, $translated)), 'without a translation');
        self::assertSame([], array_values(array_diff($translated, $used)), 'translations of nothing');
    }

    /** @return list<string> "Domain: wording" */
    private function wordingsInCode(string $directory, string $domainPrefix): array
    {
        $found = [];
        foreach ($this->files($directory, ['php', 'tpl']) as $file) {
            $pattern = str_ends_with($file, '.php') ? self::PHP_CALL : self::SMARTY_CALL;
            preg_match_all($pattern, (string) file_get_contents($file), $calls, PREG_SET_ORDER);
            foreach ($calls as [, $wording, $domain]) {
                if (str_starts_with($domain, $domainPrefix)) {
                    $found[] = str_replace('.', '', $domain) . ': ' . stripslashes($wording);
                }
            }
        }

        return array_values(array_unique($found));
    }

    /** @return list<string> "Domain: wording" */
    private function wordingsInFiles(string $directory, string $filePrefix): array
    {
        $found = [];
        foreach (glob("$directory/translations/pl-PL/$filePrefix*.xlf") ?: [] as $file) {
            $xliff = simplexml_load_file($file);
            self::assertNotFalse($xliff);
            foreach ($xliff->file->body->{'trans-unit'} as $unit) {
                self::assertNotSame('', trim((string) $unit->target), (string) $unit->source);
                $found[] = strstr(basename($file), '.', true) . ': ' . $unit->source;
            }
        }

        return $found;
    }

    /**
     * @param list<string> $extensions
     *
     * @return iterable<string>
     */
    private function files(string $directory, array $extensions): iterable
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (in_array($file->getExtension(), $extensions, true) && !str_contains($file->getPathname(), '/vendor/')) {
                yield $file->getPathname();
            }
        }
    }
}
