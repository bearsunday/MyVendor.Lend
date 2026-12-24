<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the table loan.jsonl (rows of the database) and one response sample per schema
 * (<schema>.json). Deterministic: mt_srand(42) and a fixed "today".
 * var/fake/en/loan.jsonl is the same table with the names of var/fake/en/names.json.
 */

mt_srand(42);

const TODAY = '2026-12-15';
const PER_PAGE = 20;
const NOT_RETURNED = 18;
const RETURNED = 8;

$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);

$pick = static fn (array $arr) => $arr[mt_rand(0, count($arr) - 1)];
$day = static fn (int $offset): string => gmdate('Y-m-d', strtotime(TODAY . "T00:00:00Z {$offset} days"));

$uuid = static fn (): string => sprintf(
    '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff),
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
);

$items = [
    '傘', '文庫本「坊っちゃん」', 'キャンプ用の椅子', '電動ドリル', 'ゲームソフト', '折りたたみ自転車',
    'モバイルバッテリー', '漫画 1〜5 巻', 'たこ焼き器', 'スーツケース', '一眼レフのレンズ', 'ボードゲーム',
    '寝袋', 'DVD「ローマの休日」', '工具セット', 'ホットプレート', '脚立', '浴衣',
];
// Exactly 50 characters: the longest name the rules allow.
$longItem = 'キャンプ道具一式（テント・寝袋・ランタン・折りたたみ椅子・テーブル・焚き火台・クーラーボックスと薪）';
$borrowers = ['佐藤さん', '田中さん', '鈴木さん', '高橋さん', '伊藤さん', '渡辺さん', '山本さん', '中村さん'];

$loans = [];
for ($n = 0; $n < NOT_RETURNED + RETURNED; $n++) {
    $lentOffset = -mt_rand(0, 120);
    $returnedOffset = $n < NOT_RETURNED ? null : mt_rand($lentOffset, 0);
    $loans[] = [
        'loanId' => $uuid(),
        'itemName' => $items[$n % count($items)],
        'borrowerName' => $pick($borrowers),
        'lentOn' => $day($lentOffset),
        'returnedOn' => $returnedOffset === null ? null : $day($returnedOffset),
    ];
}

// Boundaries of the rules: a 50-character name, a loan made today, the same item lent twice to the same
// person on the same day, and an item returned on the day it was lent.
$loans[0]['itemName'] = $longItem;
$loans[1]['lentOn'] = TODAY;
$loans[3]['itemName'] = $loans[2]['itemName'];
$loans[3]['borrowerName'] = $loans[2]['borrowerName'];
$loans[3]['lentOn'] = $loans[2]['lentOn'];
$loans[NOT_RETURNED]['returnedOn'] = $loans[NOT_RETURNED]['lentOn'];

// -------- Projections --------
$ordered = $loans;
usort($ordered, static fn (array $a, array $b): int => [
    $a['returnedOn'] !== null,
    $a['returnedOn'] === null ? $a['lentOn'] : '',
    $b['returnedOn'] ?? '',
    $a['loanId'],
] <=> [
    $b['returnedOn'] !== null,
    $b['returnedOn'] === null ? $b['lentOn'] : '',
    $a['returnedOn'] ?? '',
    $b['loanId'],
]);
$loanSample = static fn (array $l): array => [
    'loanId' => $l['loanId'],
    'itemName' => $l['itemName'],
    'borrowerName' => $l['borrowerName'],
    'lentOn' => $l['lentOn'],
    'returned' => $l['returnedOn'] !== null,
    'returnedOn' => $l['returnedOn'],
];
$loanIndex = [
    'page' => 1,
    'lastPage' => max(1, (int) ceil(count($ordered) / PER_PAGE)),
    'loans' => array_map($loanSample, array_slice($ordered, 0, PER_PAGE)),
];

$write = static function (string $name, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
};
$writeTable = static function (string $name, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $name, $lines);
};
$writeTable('loan.jsonl', $loans);
$names = json_decode((string) file_get_contents($out . '/en/names.json'), true, 512, JSON_THROW_ON_ERROR);
$english = static fn (string $name): string => $names[$name] ?? throw new RuntimeException("{$name} is not in var/fake/en/names.json");
$writeTable('en/loan.jsonl', array_map(
    static fn (array $l): array => array_replace($l, ['itemName' => $english($l['itemName']), 'borrowerName' => $english($l['borrowerName'])]),
    $loans,
));
$write('loan.json', $loanSample($ordered[0]));
$write('loanIndex.json', $loanIndex);

printf("loans=%d returned=%d\n", count($loans), RETURNED);
