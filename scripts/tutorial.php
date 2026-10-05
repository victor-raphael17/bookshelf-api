<?php

// Keep the beginner tutorial's final application examples identical to the source files.
$root = dirname(__DIR__);
$mode = $argv[1] ?? '--check';

if ($argc > 2 || ! in_array($mode, ['--check', '--write'], true)) {
    fwrite(STDERR, "Usage: php scripts/tutorial.php [--check|--write]\n");
    exit(2);
}

$required = [
    '.dockerignore', '.env.example',
    'Dockerfile', 'Dockerfile.dev', 'compose.yaml',
    'bootstrap/app.php', 'routes/api.php', 'routes/web.php',
    'app/Models/Book.php', 'app/Models/Genre.php', 'app/Providers/AppServiceProvider.php',
];

// Automated tests and maintenance tools remain in the repository, outside the tutorial.
foreach ([
    'app/Http/Controllers/Api/*.php', 'app/Http/Requests/*.php',
    'app/Http/Resources/*.php', 'app/Services/*.php',
    'database/migrations/*_create_genres_table.php',
    'database/migrations/*_create_books_table.php',
    'database/seeders/*.php',
] as $pattern) {
    foreach (glob($root.'/'.$pattern) as $path) {
        $required[] = substr($path, strlen($root) + 1);
    }
}

$tutorial = $root.'/laravel.html';
$html = file_get_contents($tutorial);
$seen = [];
$errors = [];
$pattern = '/<figure\b[^>]*\bdata-source="([^"]+)"[^>]*>.*?<pre><code>(.*?)<\/code><\/pre>.*?<\/figure>/s';

$updated = preg_replace_callback($pattern, function (array $match) use ($root, $mode, $required, &$seen, &$errors): string {
    $source = $match[1];

    if (! in_array($source, $required, true) || isset($seen[$source])) {
        $errors[] = "Unexpected or duplicate source: {$source}";

        return $match[0];
    }

    $seen[$source] = true;
    $contents = file_get_contents($root.'/'.$source);
    if ($contents === false) {
        $errors[] = "Cannot read source: {$source}";

        return $match[0];
    }

    if ($mode === '--write') {
        $code = htmlspecialchars($contents, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return str_replace('<pre><code>'.$match[2].'</code></pre>', '<pre><code>'.$code.'</code></pre>', $match[0]);
    }

    $example = html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($example !== $contents) {
        $errors[] = "Tutorial differs from {$source}";
    }

    return $match[0];
}, $html);

foreach (array_diff($required, array_keys($seen)) as $source) {
    $errors[] = "Missing final example: {$source}";
}

if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors)."\n");
    exit(1);
}

if ($mode === '--write' && file_put_contents($tutorial, $updated) === false) {
    fwrite(STDERR, "Cannot write laravel.html\n");
    exit(1);
}

echo count($seen).' final examples '.($mode === '--write' ? 'synchronized' : 'match the source files exactly').".\n";
