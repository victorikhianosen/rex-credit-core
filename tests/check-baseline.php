<?php

/*
 * Compares one or more PHPUnit JUnit reports against tests/baseline-failures.txt
 * (tests that were already failing when the regression suite was introduced).
 *
 *   php tests/check-baseline.php report.xml [more.xml ...]
 *   php tests/check-baseline.php --write report.xml [...]   # rewrite the baseline
 *
 * Exit 1 when a test that is NOT in the baseline fails — that is a regression.
 * Baseline tests that now pass are listed so they can be removed from the file;
 * they never fail the run. The baseline only ever shrinks: fix a test, delete
 * its line. Do not add new failures to it to make CI green.
 */

$baselinePath = __DIR__.'/baseline-failures.txt';
$args = array_slice($argv, 1);
$write = false;
if (($i = array_search('--write', $args, true)) !== false) {
    $write = true;
    unset($args[$i]);
}

if (! $args) {
    fwrite(STDERR, "usage: php tests/check-baseline.php [--write] report.xml [...]\n");
    exit(2);
}

$failing = [];
$passing = [];
foreach ($args as $report) {
    if (! is_file($report)) {
        fwrite(STDERR, "missing report: {$report}\n");
        exit(2);
    }
    $xml = simplexml_load_file($report);
    foreach ($xml->xpath('//testcase') as $case) {
        $id = $case['class'].'::'.$case['name'];
        if (isset($case->error) || isset($case->failure)) {
            $failing[$id] = true;
        } else {
            $passing[$id] = true;
        }
    }
}

if ($write) {
    $ids = array_keys($failing);
    sort($ids);
    file_put_contents($baselinePath, "# Tests already failing when the regression suite was introduced.\n"
        ."# Only ever delete lines from this file (when a test is fixed).\n"
        .implode("\n", $ids)."\n");
    echo 'Wrote '.count($ids)." baseline failures to {$baselinePath}\n";
    exit(0);
}

$baseline = [];
if (is_file($baselinePath)) {
    foreach (file($baselinePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] !== '#') {
            $baseline[trim($line)] = true;
        }
    }
}

$regressions = array_keys(array_diff_key($failing, $baseline));
$nowPassing = array_keys(array_intersect_key($passing, $baseline));
sort($regressions);
sort($nowPassing);

if ($nowPassing) {
    echo "Baseline tests that now pass — delete these lines from tests/baseline-failures.txt:\n  ".implode("\n  ", $nowPassing)."\n\n";
}

if ($regressions) {
    echo 'REGRESSIONS ('.count($regressions)."): failing tests not in the baseline:\n  ".implode("\n  ", $regressions)."\n";
    exit(1);
}

echo 'No regressions. '.count($failing).' failing, all in the baseline ('.count($baseline)." baseline entries).\n";
exit(0);
