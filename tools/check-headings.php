<?php
/**
 * check-headings.php — checks heading order (h1 to h6) in every page.
 *
 * Rules (see docs/2026-11-12_Conventions.md, "Heading levels"):
 *   1. Exactly one <h1> per page.
 *   2. The first heading on the page is the <h1>.
 *   3. A heading may go down only one level at a time (h2 -> h3 is fine, h2 -> h4 is not).
 *      Going back up any number of levels is fine (h3 -> h2).
 *
 * Usage (from the project root):
 *   php tools/check-headings.php                 checks pages/*.php
 *   php tools/check-headings.php templates       checks templates/*.html (the static copies)
 *   php tools/check-headings.php pages/team.php  checks one file
 *
 * Exit code: 0 = all good, 1 = at least one problem (so it can run before delivery).
 * It reads the source files; it does not run PHP, so headings that PHP prints
 * from variables are not seen. Headings written as plain HTML are always seen.
 */

$root = dirname(__DIR__);
$target = $argv[1] ?? 'pages';

// Build the list of files to check.
$path = $root . '/' . $target;
if (is_file($path)) {
    $files = [$path];
} elseif (is_dir($path)) {
    $files = array_merge(glob($path . '/*.php') ?: [], glob($path . '/*.html') ?: []);
} else {
    fwrite(STDERR, "Not found: $target\n");
    exit(2);
}
sort($files);

$problems = 0;

foreach ($files as $file) {
    $source = file_get_contents($file);

    // Remove things that are not page content, but keep line breaks so line numbers stay correct.
    $blank = static fn (array $m): string => str_repeat("\n", substr_count($m[0], "\n"));
    $source = preg_replace_callback('/<!--.*?-->/s', $blank, $source);   // HTML comments
    $source = preg_replace_callback('/<\?php.*?\?>/s', $blank, $source); // PHP code blocks (not the short echo tags)

    preg_match_all('/<h([1-6])\b/i', $source, $found, PREG_OFFSET_CAPTURE);

    $levels = [];
    foreach ($found[1] as $i => [$level, ]) {
        $offset = $found[0][$i][1];
        $line = substr_count($source, "\n", 0, $offset) + 1;
        $levels[] = [(int) $level, $line];
    }

    $name = basename($file);
    $errors = [];

    // Rule 1: exactly one h1.
    $h1Count = count(array_filter($levels, static fn ($h) => $h[0] === 1));
    if ($h1Count !== 1) {
        $errors[] = "has $h1Count <h1> (needs exactly 1)";
    }

    // Rule 2: the first heading is the h1.
    if ($levels && $levels[0][0] !== 1) {
        $errors[] = "line {$levels[0][1]}: first heading is <h{$levels[0][0]}>, it must be <h1>";
    }

    // Rule 3: no skipped levels when going down.
    for ($i = 1; $i < count($levels); $i++) {
        [$previous] = $levels[$i - 1];
        [$current, $line] = $levels[$i];
        if ($current > $previous + 1) {
            $errors[] = "line $line: <h$current> follows <h$previous> (a level is skipped)";
        }
    }

    if ($errors) {
        $problems += count($errors);
        echo "FAIL  $name\n";
        foreach ($errors as $error) {
            echo "        $error\n";
        }
    } else {
        echo "ok    $name (" . count($levels) . " headings)\n";
    }
}

echo $problems === 0 ? "\nAll pages pass.\n" : "\n$problems problem(s) found.\n";
exit($problems === 0 ? 0 : 1);
