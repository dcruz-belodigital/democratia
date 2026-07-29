<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

/**
 * @return array<int, string>
 */
function flattenKeys(array $translations, string $prefix = ''): array
{
    $keys = [];

    foreach ($translations as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        $keys = is_array($value)
            ? array_merge($keys, flattenKeys($value, $path))
            : array_merge($keys, [$path]);
    }

    return $keys;
}

/**
 * The lang directory, resolved without the container so it is also usable from
 * dataset providers, which run before the application boots.
 */
function langDirectory(string $path = ''): string
{
    return dirname(__DIR__, 2).'/lang'.($path === '' ? '' : '/'.$path);
}

/**
 * @return array<int, string>
 */
function translationFiles(): array
{
    return collect(glob(langDirectory('en').'/*.php'))
        ->map(fn (string $file): string => basename($file, '.php'))
        ->sort()
        ->values()
        ->all();
}

it('ships the same locales the interface offers', function () {
    expect(array_keys(config('democratia.locales')))->toBe(['en', 'pt-PT'])
        ->and(File::isDirectory(langDirectory('en')))->toBeTrue()
        ->and(File::isDirectory(langDirectory('pt-PT')))->toBeTrue();
});

it('uses the European Portuguese locale rather than a generic or Brazilian one', function () {
    expect(File::isDirectory(langDirectory('pt-PT')))->toBeTrue()
        ->and(File::isDirectory(langDirectory('pt')))->toBeFalse()
        ->and(File::isDirectory(langDirectory('pt-BR')))->toBeFalse();
});

it('has a Portuguese file for every English one', function () {
    foreach (translationFiles() as $file) {
        expect(File::exists(langDirectory('pt-PT/'.$file.'.php')))
            ->toBeTrue("lang/pt-PT/{$file}.php is missing");
    }
});

it('keeps both locales at exactly the same key set', function (string $file) {
    $english = flattenKeys(require langDirectory('en/'.$file.'.php'));
    $portuguese = flattenKeys(require langDirectory('pt-PT/'.$file.'.php'));

    sort($english);
    sort($portuguese);

    expect(array_values(array_diff($english, $portuguese)))->toBe([], "keys missing from pt-PT/{$file}.php")
        ->and(array_values(array_diff($portuguese, $english)))->toBe([], "extra keys in pt-PT/{$file}.php");
})->with(fn () => array_map(fn (string $file): array => [$file], translationFiles()));

it('leaves no untranslated value in Portuguese', function (string $file) {
    $english = require langDirectory('en/'.$file.'.php');
    $portuguese = require langDirectory('pt-PT/'.$file.'.php');

    // Placeholders, punctuation and deliberate CSV column names may legitimately
    // match; everything with real prose must differ.
    $identical = collect(flattenKeys($english))
        ->filter(function (string $key) use ($english, $portuguese): bool {
            $source = data_get($english, $key);
            $target = data_get($portuguese, $key);

            return is_string($source)
                && $source === $target
                && str_word_count($source) > 2;
        })
        ->values()
        ->all();

    expect($identical)->toBe([], "untranslated strings in pt-PT/{$file}.php");
})->with(fn () => array_map(fn (string $file): array => [$file], translationFiles()));

it('uses structured keys rather than English sentences as keys', function (string $file) {
    $sentenceKeys = collect(flattenKeys(require langDirectory('en/'.$file.'.php')))
        ->filter(fn (string $key): bool => str_contains($key, ' ') || str_ends_with($key, '.'))
        ->values()
        ->all();

    expect($sentenceKeys)->toBe([], "sentence-shaped keys in lang/en/{$file}.php");
})->with(fn () => array_map(fn (string $file): array => [$file], translationFiles()));

it('pluralises correctly in both languages', function () {
    expect(trans_choice('options.count', 1, ['count' => 1], 'en'))->toBe('1 option')
        ->and(trans_choice('options.count', 4, ['count' => 4], 'en'))->toBe('4 options')
        ->and(trans_choice('options.count', 1, ['count' => 1], 'pt-PT'))->toBe('1 opção')
        ->and(trans_choice('options.count', 4, ['count' => 4], 'pt-PT'))->toBe('4 opções')
        ->and(trans_choice('polls.invitations.invited', 1, ['count' => 1], 'pt-PT'))->toBe('1 pessoa convidada.')
        ->and(trans_choice('polls.invitations.invited', 3, ['count' => 3], 'pt-PT'))->toBe('3 pessoas convidadas.');
});

it('keeps user-facing copy out of Blade templates and interactive JavaScript', function () {
    $offenders = [];

    foreach (File::allFiles(resource_path('views')) as $file) {
        $contents = File::get($file->getPathname());

        // Any run of three or more words between tags that is not a Blade echo
        // would be copy the language switcher could not translate.
        preg_match_all('/>\s*([A-Z][a-z]+(?:\s+[a-z]{2,}){2,})\s*</', $contents, $matches);

        foreach ($matches[1] ?? [] as $match) {
            $offenders[] = $file->getRelativePathname().': '.$match;
        }
    }

    $javascript = File::get(resource_path('js/app.js'));

    preg_match_all('/[\'"]([A-Z][a-z]+(?:\s+[a-z]{2,}){2,})[\'"]/', $javascript, $jsMatches);

    foreach ($jsMatches[1] ?? [] as $match) {
        $offenders[] = 'js/app.js: '.$match;
    }

    expect($offenders)->toBe([]);
});
