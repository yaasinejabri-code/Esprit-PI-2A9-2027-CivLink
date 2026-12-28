<?php
/** Tests autonomes des intérêts et de la répartition, sans connexion MySQL. */
require_once __DIR__ . '/../Models/PaymentPlan.php';

function expectSame(string $expected, string $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "ÉCHEC — $label : attendu $expected, obtenu $actual\n");
        exit(1);
    }
}

$two = PaymentPlan::calculateAmounts('220.000', 2);
expectSame('11.000', $two['montantInterets'], 'Intérêt 5 % sur 220 DT');
expectSame('231.000', $two['montantTotal'], 'Total sur 2 échéances');
$twoSchedule = PaymentPlan::schedule($two['montantTotal'], 2, new DateTimeImmutable('2026-12-17'));
expectSame('231000', (string)array_sum(array_map(static fn(array $e): int => (int)round((float)$e['montant'] * 1000), $twoSchedule)), 'Somme des 2 échéances');

$three = PaymentPlan::calculateAmounts('220.000', 3);
expectSame('15.400', $three['montantInterets'], 'Intérêt 7 % sur 220 DT');
expectSame('235.400', $three['montantTotal'], 'Total sur 3 échéances');
$threeSchedule = PaymentPlan::schedule($three['montantTotal'], 3, new DateTimeImmutable('2026-12-17'));
expectSame('235400', (string)array_sum(array_map(static fn(array $e): int => (int)round((float)$e['montant'] * 1000), $threeSchedule)), 'Somme des 3 échéances');

try {
    PaymentPlan::calculateAmounts('220.000', 4);
    fwrite(STDERR, "ÉCHEC — 4 échéances auraient dû être refusées.\n");
    exit(1);
} catch (PaymentPlanException $e) {
    if ($e->httpCode !== 400) throw $e;
}

echo "OK — intérêts 5 % / 7 %, totaux et répartition des échéances vérifiés.\n";
