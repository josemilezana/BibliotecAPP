<?php
declare(strict_types=1);
// Ejecutar después de configurar config.php:
// php tests/isbn_test.php
require dirname(__DIR__) . '/src/bootstrap.php';
$cases = [
    ['9780140328721', ['9780140328721','0140328726']],
    ['0140328726', ['9780140328721','0140328726']],
    ['9780140328722', ['','']],
    ['0000000000', ['9780000000002','0000000000']],
    ['NO-ISBN', ['','']],
];
foreach ($cases as [$input, $expected]) {
    $received = isbn_parts($input);
    if ($received !== $expected) {
        fwrite(STDERR, "FALLO ISBN $input: " . json_encode($received) . "\n");
        exit(1);
    }
}
echo "OK · 5 pruebas de ISBN superadas\n";
