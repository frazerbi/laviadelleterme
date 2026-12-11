<?php

/**
 * Controllo del vendor/ appena costruito dal deploy, prima di caricarlo.
 *
 * Uso (dalla cartella del plugin): php ../../../.github/verifica-vendor.php
 *
 * Carica con l'autoload di Composer ogni classe di src/ e di config/, e le
 * classi delle librerie che quelle usano. Se una libreria cambia in modo
 * incompatibile (es. phpro/soap-client 4 non porta piu' php-soap/ext-soap-engine,
 * da cui le factory importano ExtSoapOptions), qui c'e' un errore fatale e il
 * deploy si ferma, invece di andare in produzione e rompere ogni chiamata a
 * TermeGest. Nessuna chiamata di rete: i WSDL non vengono scaricati.
 */

declare(strict_types=1);

$plugin = getcwd();
require $plugin . '/vendor/autoload.php';

$classi = [
    // Usate direttamente dalle factory e dal plugin.
    'Soap\\ExtSoapEngine\\ExtSoapOptions',
    'Soap\\ExtSoapEngine\\ExtSoapEngineFactory',
    'Phpro\\SoapClient\\Caller\\EngineCaller',
    'Phpro\\SoapClient\\Caller\\EventDispatchingCaller',
];

// Ogni file di src/ e i tipi di config/ (non i file di configurazione del
// generatore, soap-client-*.php, che servono solo a rigenerare src/).
$mappa = [
    'src/TermeGestGetReserv' => 'TermeGestGetReserv',
    'src/TermeGestSetInfo'   => 'TermeGestSetInfo',
    'config'                 => 'TermeGest\\Type',
];
foreach ($mappa as $cartella => $namespace) {
    $base = $plugin . '/' . $cartella;
    $file = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($file as $f) {
        if ('php' !== $f->getExtension() || str_starts_with($f->getFilename(), 'soap-client-')) {
            continue;
        }
        $relativo = substr($f->getPathname(), strlen($base) + 1, -4);
        $classi[] = $namespace . '\\' . str_replace('/', '\\', $relativo);
    }
}

$mancanti = [];
foreach ($classi as $classe) {
    if (! class_exists($classe) && ! interface_exists($classe) && ! trait_exists($classe)) {
        $mancanti[] = $classe;
    }
}

if ([] !== $mancanti) {
    fwrite(STDERR, "Classi non caricabili con questo vendor/:\n  " . implode("\n  ", $mancanti) . "\n");
    exit(1);
}

echo count($classi) . " classi caricate: vendor/ compatibile con src/.\n";
