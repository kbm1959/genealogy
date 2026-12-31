<?php

declare(strict_types=1);

/**
 * Compares the English language files with their translations. It needs PHP, but no TYPO3.
 *
 * Usage: php Tests/checkLanguageFiles.php [extension directory ...]
 * Without a directory, it checks this extension. The exit code is 1 if something is wrong.
 */

const LANGUAGES = ['de'];

/**
 * @return array<string, array{source:string, target:string|null}>
 */
function readLabels(string $file): array
{
    $xml = simplexml_load_file($file);
    if ($xml === false) {
        return [];
    }
    $labels = [];
    foreach ($xml->file->body->{'trans-unit'} as $unit) {
        $labels[(string)$unit['id']] = ['source' => trim((string)$unit->source), 'target' => isset($unit->target) ? trim((string)$unit->target) : null];
    }

    return $labels;
}

/**
 * @return list<string> For example ["%s", "%2$d"]
 */
function findPlaceholders(string $text): array
{
    preg_match_all('/%(?:\d+\$)?[sd]/', $text, $matches);
    // Numbered placeholders can be in any order.
    if (str_contains(implode('', $matches[0]), '$')) {
        sort($matches[0]);
    }

    return $matches[0];
}

/**
 * @param list<string> $extensions File extensions
 * @return list<string>
 */
function findFiles(string $directory, array $extensions): array
{
    $files = [];
    foreach (is_dir($directory) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) : [] as $file) {
        if (in_array($file->getExtension(), $extensions, true)) {
            $files[] = $file->getPathname();
        }
    }
    sort($files);

    return $files;
}

$problems = [];
$count = 0;
$directories = array_slice($argv, 1) ?: [dirname(__DIR__)];
$labelsByFile = [];
foreach ($directories as $directory) {
    $directory = rtrim($directory, '/');
    $extension = json_decode((string)@file_get_contents($directory . '/composer.json'), true)['extra']['typo3/cms']['extension-key'] ?? null;
    if ($extension === null) {
        fwrite(STDERR, $directory . " is not the directory of an extension.\n");
        exit(2);
    }

    $codeFiles = [];
    foreach (['Classes', 'Configuration', 'Resources'] as $folder) {
        array_push($codeFiles, ...findFiles($directory . '/' . $folder, ['php', 'html', 'txt', 'yaml', 'typoscript', 'tsconfig', 'xml']));
        foreach (findFiles($directory . '/' . $folder, ['xlf']) as $file) {
            $name = basename($file);
            $path = substr($file, strlen($directory) + 1);
            $labels = readLabels($file);
            if ($labels === []) {
                $problems[] = $path . ': no labels, or not a valid file';
            }
            if (in_array(strstr($name, '.', true), LANGUAGES, true)) {
                if (!is_file(dirname($file) . '/' . substr($name, 3))) {
                    $problems[] = $path . ': there is no English file';
                }
                continue;
            }

            $labelsByFile[$extension . '/' . $path] = $labels;
            foreach (LANGUAGES as $language) {
                $translationPath = dirname($path) . '/' . $language . '.' . $name;
                if (!is_file($directory . '/' . $translationPath)) {
                    $problems[] = $translationPath . ': the file is missing';
                    continue;
                }
                $translations = readLabels($directory . '/' . $translationPath);
                foreach ($labels as $id => ['source' => $source]) {
                    $count++;
                    $translation = $translations[$id] ?? null;
                    $problem = match (true) {
                        $translation === null => 'the label is missing',
                        ($translation['target'] ?? '') === '' => 'the translation is empty',
                        $translation['source'] !== $source => 'the English text was changed, please check the translation',
                        findPlaceholders($source) !== findPlaceholders($translation['target']) => 'the placeholders are different',
                        default => null,
                    };
                    if ($problem !== null) {
                        $problems[] = $translationPath . ', ' . $id . ': ' . $problem;
                    }
                }
                foreach (array_diff_key($translations, $labels) as $id => $translation) {
                    $problems[] = $translationPath . ', ' . $id . ': the label does not exist in the English file';
                }
            }
        }
    }

    // Labels the code refers to. If the last part of a key is added by the code, it can not be checked.
    foreach ($codeFiles as $file) {
        preg_match_all('#LLL:EXT:(\w+/[\w/]+\.xlf):([\w.]+)(?![\w.{])#', (string)file_get_contents($file), $matches, PREG_SET_ORDER);
        foreach ($matches as [, $languageFile, $id]) {
            $isKnownExtension = is_dir(dirname($directory) . '/' . strstr($languageFile, '/', true)) || str_starts_with($languageFile, $extension . '/');
            if (!$isKnownExtension || str_ends_with($id, '.') || str_ends_with($id, '_')) {
                continue;
            }
            [$otherExtension, $otherPath] = explode('/', $languageFile, 2);
            $labelsByFile[$languageFile] ??= is_file(dirname($directory) . '/' . $otherExtension . '/' . $otherPath)
                ? readLabels(dirname($directory) . '/' . $otherExtension . '/' . $otherPath)
                : [];
            if (!isset($labelsByFile[$languageFile][$id])) {
                $problems[] = substr($file, strlen($directory) + 1) . ': the label ' . $languageFile . ':' . $id . ' does not exist';
            }
        }
    }
}

echo implode("\n", array_unique($problems)), $problems === [] ? '' : "\n";
printf("%d labels checked, %d problems\n", $count, count(array_unique($problems)));
exit($problems === [] ? 0 : 1);
