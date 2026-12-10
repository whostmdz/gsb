<?php

use Modeles\PdoGsb;

require __DIR__ . '/../vendor/autoload.php';
chdir(__DIR__ . '/../public');

// Je reprends le même contrôle du mois que dans l’écran de validation.
$mois = $argv[1] ?? (new DateTimeImmutable('first day of last month'))->format('Ym');
try {
    $nombre = PdoGsb::getPdoGsb()->cloturerFichesMois($mois);
    echo "$nombre fiche(s) clôturée(s).\n";
} catch (DomainException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
