<?php
// La extensión .webmanifest puede no estar configurada en el hosting compartido.
declare(strict_types=1);
header('Content-Type: application/manifest+json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');
readfile(__DIR__ . '/manifest.webmanifest');
