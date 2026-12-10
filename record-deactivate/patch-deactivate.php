<?php

/**
 * patch-deactivate.php
 *
 * Wires the Deactivate / Activate feature into the project.
 * Run once from the project root:
 *
 *     php patch-deactivate.php
 *
 * It is safe to run more than once. Anything already done is reported
 * as SKIPPED and left alone. Every file it touches is backed up next to
 * itself with a .bak-deactivate extension.
 *
 * It edits:
 *   app/Models/Company.php, Driver.php, Vehicle.php   trait + cast
 *   routes/web.php                                     import + 3 routes
 *   resources/js/Pages/{Companies,Drivers,Vehicles}/Show.jsx
 *                                                      import + control,
 *                                                      Remove relabelled
 */

$root = __DIR__;
$results = [];
$failed = 0;

function report(string $file, string $what, string $status, string $note = ''): void
{
    global $results, $failed;

    if ($status === 'FAILED') {
        $failed++;
    }

    $results[] = [$status, $file, $what, $note];
}

function load(string $path): ?string
{
    if (! is_file($path)) {
        return null;
    }

    return file_get_contents($path);
}

function save(string $path, string $content): void
{
    $backup = $path.'.bak-deactivate';

    if (! is_file($backup)) {
        copy($path, $backup);
    }

    file_put_contents($path, $content);
}

/**
 * Insert a `use Something;` import after the last top level import
 * in a PHP file, i.e. before the class declaration.
 */
function addPhpImport(string $content, string $import): string
{
    if (str_contains($content, $import)) {
        return $content;
    }

    $classAt = preg_match('/^(abstract\s+|final\s+)?class\s/m', $content, $m, PREG_OFFSET_CAPTURE)
        ? $m[0][1]
        : strlen($content);

    $head = substr($content, 0, $classAt);

    if (preg_match_all('/^use\s[^;]+;$/m', $head, $all, PREG_OFFSET_CAPTURE)) {
        $last = end($all[0]);
        $at = $last[1] + strlen($last[0]);

        return substr($content, 0, $at)."\n".$import.substr($content, $at);
    }

    // No imports yet, put it after the namespace line.
    if (preg_match('/^namespace\s[^;]+;$/m', $content, $ns, PREG_OFFSET_CAPTURE)) {
        $at = $ns[0][1] + strlen($ns[0][0]);

        return substr($content, 0, $at)."\n\n".$import.substr($content, $at);
    }

    return $content;
}

// ---------------------------------------------------------------------
// 1. Models: trait import, trait use, datetime cast
// ---------------------------------------------------------------------

foreach (['Company', 'Driver', 'Vehicle'] as $model) {
    $path = $root.'/app/Models/'.$model.'.php';
    $content = load($path);

    if ($content === null) {
        report('app/Models/'.$model.'.php', 'trait', 'FAILED', 'file not found');
        continue;
    }

    $before = $content;

    // 1a. import
    $content = addPhpImport($content, 'use App\Models\Concerns\Deactivatable;');

    // 1b. in-class trait list
    $classAt = preg_match('/^(abstract\s+|final\s+)?class\s/m', $content, $m, PREG_OFFSET_CAPTURE)
        ? $m[0][1]
        : null;

    if ($classAt === null) {
        report('app/Models/'.$model.'.php', 'trait use', 'FAILED', 'class declaration not found');
    } elseif (preg_match('/^\s+use\s+[^;]*\bDeactivatable\b[^;]*;/m', substr($content, $classAt))) {
        report('app/Models/'.$model.'.php', 'trait use', 'SKIPPED', 'already present');
    } else {
        {
            $body = substr($content, $classAt);

            // First `use A, B;` inside the class body.
            if (preg_match('/\{\R(\s*)use\s+([A-Za-z0-9_,\s\\\\]+);/', $body, $u, PREG_OFFSET_CAPTURE)) {
                $traits = trim($u[2][0]);
                $replacement = '{'.PHP_EOL.$u[1][0].'use '.$traits.', Deactivatable;';
                $body = substr_replace(
                    $body,
                    $replacement,
                    $u[0][1],
                    strlen($u[0][0])
                );
                $content = substr($content, 0, $classAt).$body;
                report('app/Models/'.$model.'.php', 'trait use', 'OK', 'added to existing trait list');
            } elseif (preg_match('/\{\R/', $body, $b, PREG_OFFSET_CAPTURE)) {
                $at = $b[0][1] + strlen($b[0][0]);
                $body = substr_replace($body, '    use Deactivatable;'.PHP_EOL.PHP_EOL, $at, 0);
                $content = substr($content, 0, $classAt).$body;
                report('app/Models/'.$model.'.php', 'trait use', 'OK', 'added as first trait');
            } else {
                report('app/Models/'.$model.'.php', 'trait use', 'FAILED', 'could not find class body');
            }
        }
    }

    // 1c. cast
    if (str_contains($content, "'deactivated_at' => 'datetime'")) {
        report('app/Models/'.$model.'.php', 'cast', 'SKIPPED', 'already present');
    } elseif (preg_match('/function\s+casts\s*\(\s*\)\s*:\s*array\s*\{\s*return\s*\[/', $content, $c, PREG_OFFSET_CAPTURE)
        || preg_match('/\$casts\s*=\s*\[/', $content, $c, PREG_OFFSET_CAPTURE)) {
        $at = $c[0][1] + strlen($c[0][0]);

        // Match the indentation already used inside that array.
        $pad = '            ';
        if (preg_match('/\R(\s+)\S/', substr($content, $at, 200), $p)) {
            $pad = $p[1];
        }

        $content = substr_replace($content, PHP_EOL.$pad."'deactivated_at' => 'datetime',", $at, 0);
        report('app/Models/'.$model.'.php', 'cast', 'OK');
    } else {
        report('app/Models/'.$model.'.php', 'cast', 'FAILED',
            "no casts() method or \$casts array found, add 'deactivated_at' => 'datetime' yourself");
    }

    if ($content !== $before) {
        save($path, $content);
    }
}

// ---------------------------------------------------------------------
// 2. routes/web.php
// ---------------------------------------------------------------------

$path = $root.'/routes/web.php';
$content = load($path);

if ($content === null) {
    report('routes/web.php', 'routes', 'FAILED', 'file not found');
} elseif (str_contains($content, 'RecordStatusController')) {
    report('routes/web.php', 'routes', 'SKIPPED', 'already present');
} else {
    $before = $content;
    $content = addPhpImport($content, 'use App\Http\Controllers\RecordStatusController;');

    // Anchor on the existing drivers route line so the new routes land
    // inside the same authenticated group.
    $anchor = null;

    foreach (explode("\n", $content) as $i => $line) {
        if (! str_contains($line, 'Route::')) {
            continue;
        }

        foreach (["'vehicles'", "'drivers'", "'companies'"] as $needle) {
            if (str_contains($line, $needle)) {
                $anchor = $i;
                break;
            }
        }
    }

    if ($anchor === null) {
        report('routes/web.php', 'routes', 'FAILED',
            'no companies, drivers or vehicles route line found to anchor to');
    } else {
        $lines = explode("\n", $content);
        preg_match('/^(\s*)/', $lines[$anchor], $ind);
        $pad = $ind[1] ?? '    ';

        $new = [
            '',
            $pad."Route::patch('companies/{company}/status', [RecordStatusController::class, 'company'])->name('companies.status');",
            $pad."Route::patch('drivers/{driver}/status', [RecordStatusController::class, 'driver'])->name('drivers.status');",
            $pad."Route::patch('vehicles/{vehicle}/status', [RecordStatusController::class, 'vehicle'])->name('vehicles.status');",
        ];

        array_splice($lines, $anchor + 1, 0, $new);
        $content = implode("\n", $lines);

        report('routes/web.php', 'routes', 'OK', 'added after line '.($anchor + 1));
    }

    if ($content !== $before) {
        save($path, $content);
    }
}

// ---------------------------------------------------------------------
// 3. The three Show.jsx pages
// ---------------------------------------------------------------------

$pages = [
    'Companies' => ['company', 'companies'],
    'Drivers' => ['driver', 'drivers'],
    'Vehicles' => ['vehicle', 'vehicles'],
];

foreach ($pages as $folder => [$prop, $routePrefix]) {
    $rel = 'resources/js/Pages/'.$folder.'/Show.jsx';
    $path = $root.'/'.$rel;
    $content = load($path);

    if ($content === null) {
        report($rel, 'control', 'FAILED', 'file not found');
        continue;
    }

    $before = $content;

    if (str_contains($content, 'RecordStatus')) {
        report($rel, 'control', 'SKIPPED', 'already present');
    } else {
        // 3a. import, after the last top level import line
        if (preg_match_all('/^import\s[^\n]*;$/m', $content, $all, PREG_OFFSET_CAPTURE)) {
            $last = end($all[0]);
            $at = $last[1] + strlen($last[0]);
            $content = substr($content, 0, $at)
                ."\nimport RecordStatus from '@/Components/Portal/RecordStatus';"
                .substr($content, $at);
        } else {
            $content = "import RecordStatus from '@/Components/Portal/RecordStatus';\n".$content;
        }

        // 3b. the control itself, immediately before the Edit link
        $anchor = "route('".$routePrefix.".edit'";
        $pos = strpos($content, $anchor);

        if ($pos === false) {
            report($rel, 'control', 'FAILED',
                "no ".$anchor." found, place <RecordStatus /> next to the Edit button yourself");
        } else {
            $tagStart = strrpos(substr($content, 0, $pos), '<');
            $lineStart = strrpos(substr($content, 0, $tagStart), "\n");
            $lineStart = $lineStart === false ? 0 : $lineStart + 1;

            preg_match('/^(\s*)/', substr($content, $lineStart, 80), $ind);
            $pad = $ind[1] ?? '                ';

            $block = $pad."<RecordStatus\n"
                .$pad."    statusUrl={route('".$routePrefix.".status', ".$prop.".id)}\n"
                .$pad."    record={".$prop."}\n"
                .$pad."    label=\"".$prop."\"\n"
                .$pad."/>\n";

            $content = substr_replace($content, $block, $lineStart, 0);
            report($rel, 'control', 'OK', 'inserted before the Edit button');
        }
    }

    // 3c. relabel Remove
    if (str_contains($content, '>Delete permanently<')) {
        report($rel, 'Remove label', 'SKIPPED', 'already relabelled');
    } elseif (str_contains($content, '>Remove<')) {
        $content = str_replace('>Remove<', '>Delete permanently<', $content);
        report($rel, 'Remove label', 'OK');
    } else {
        report($rel, 'Remove label', 'FAILED',
            'no >Remove< text found, relabel the delete button yourself');
    }

    if ($content !== $before) {
        save($path, $content);
    }
}

// ---------------------------------------------------------------------
// Output
// ---------------------------------------------------------------------

echo PHP_EOL;

foreach ($results as [$status, $file, $what, $note]) {
    printf("%-8s %-46s %-14s %s%s", $status, $file, $what, $note, PHP_EOL);
}

echo PHP_EOL;

if ($failed > 0) {
    echo $failed." item(s) need your attention, see the notes above.".PHP_EOL;
} else {
    echo "All items applied.".PHP_EOL;
}

echo "Backups were written alongside each edited file as *.bak-deactivate".PHP_EOL.PHP_EOL;
