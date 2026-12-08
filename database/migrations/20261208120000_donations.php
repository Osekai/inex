<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Donations extends AbstractMigration
{
    public function up(): void
    {
        // one row per donation, a user can have lots, they get combined at query time
        $this->table('Home_Donations', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Amount', 'decimal', ['null' => false, 'precision' => 10, 'scale' => 2])
            ->addColumn('Currency', 'string', ['null' => false, 'limit' => 3])
            ->addColumn('Name_Fallback', 'string', ['null' => true, 'limit' => 100])
            ->addColumn('Note', 'text', ['null' => true])
            ->addColumn('Donated_At', 'date', ['null' => false])
            ->addColumn('Added_By', 'integer', ['null' => true])
            ->addColumn('Added_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex('User_ID')
            ->create();

        // from the old eclipse Donations table (checked ones only), all EUR, messages go in the note
        $donations = [
            [8923804, 'vexAkita', 20.00, '2020-05-21', null],
            [1699875, 'Remyria', 0.69, '2020-05-13', null],
            [2330619, 'Mr HeliX', 10.00, '2020-04-25', null],
            [8923804, 'vexAkita', 31.31, '2020-08-06', null],
            [8923804, 'vexAkita', 47.18, '2021-05-01', null],
            [8923804, 'vexAkita', 53.63, '2021-09-22', null],
            [8923804, 'vexAkita', 54.00, '2022-01-06', ':)'],
            [12433422, 'Hap', 5.00, '2022-04-17', 'cool site'],
            [10238680, 'chromb', 5.00, '2022-04-21', 'chomb'],
            [18152711, 'MegaMix_Craft', 4.66, '2022-05-15', 'puhuhu'],
            [18152711, 'MegaMix_Craft', 0.34, '2022-05-17', null],
            [8923804, 'vexAkita', 39.00, '2022-05-20', ':D'],
            [7671790, 'Komm', 10.10, '2022-06-16', null],
            [10504284, 'Wolfey-', 1.90, '2022-10-10', '+1 dollar'],
            [7279762, 'Coppertine', 10.00, '2022-10-12', 'I don\'t mind vanilla js..'],
            [17416390, 'DJMakerMusician', 1.00, '2022-10-14', 'Thanks for making such an awesome site <3'],
            [6291386, 'Tactic', 13.37, '2022-11-07', 'big bucc'],
            [11539225, '[HD]Urrk', 4.53, '2022-11-08', null],
            [11539225, '[HD]Urrk', 14.28, '2022-11-08', null],
            [11539225, '[HD]Urrk', 22.08, '2022-11-08', null],
            [11539225, '[HD]Urrk', 38.65, '2022-11-08', null],
            [13641450, 'CBT', 4.20, '2022-11-17', 'swanky'],
            [10491903, 'RaFaReAcH', 4.08, '2022-11-30', 'sans undertale, neco arc, mafia'],
            [14889628, 'Tomy', 5.73, '2022-12-04', 'CTB is good game mode. Also, Osekai is a blessing.'],
            [15716075, 'SSilvester', 5.00, '2022-12-14', 'osekai vewy cool'],
            [6403393, 'Kotoki1337', 5.07, '2022-12-19', null],
            [17058819, '2th', 20.00, '2023-01-10', 'this site is so useful and cool!'],
            [8511890, 'McSqueezy', 5.00, '2023-04-05', 'owo'],
            [1699875, 'Remyria', 6.58, '2023-04-05', 'nice => WYSI'],
            [12453848, 'Glassive', 12.34, '2023-07-17', 'amazing community <3'],
            [11954090, 'an3', 5.00, '2023-12-31', 'Great Website!'],
            [14125695, 'TheEggo', 5.00, '2024-01-18', 'snapshots > medals'],
            [12453848, 'Glassive', 17.27, '2024-01-26', 'what happened on Dec 28 2023???????'],
            [16849319, 'janmagtoast', 8.41, '2024-01-28', '(Yes, it is actually 8.41€, I do not know why lol)'],
            [14741282, 'Cyrius', 18.56, '2024-02-08', '<3'],
            [16196079, 'Romania', 7.27, '2024-02-18', 'Thanks for watching like subscribe'],
            [7111139, 'Chinoya', 7.77, '2024-02-18', null],
            [7111139, 'Chinoya', 5.00, '2024-02-18', null],
            [6291386, 'Tactic', 36.41, '2024-10-09', 'Tanza said its a funny number'],
            [25695490, 'W-108', 5.00, '2024-11-04', null],
            // not in the old table, date unknown
            [26263080, 'fredzio2006', 4.61, '2026-12-08', null],
        ];

        $data = [];
        foreach ($donations as $donation) {
            $data[] = [
                "User_ID" => $donation[0],
                "Name_Fallback" => $donation[1],
                "Amount" => $donation[2],
                "Currency" => "EUR",
                "Donated_At" => $donation[3],
                "Note" => $donation[4],
            ];
        }

        $this->table('Home_Donations')
            ->insert($data)
            ->saveData();
    }

    public function down(): void
    {
        $this->table('Home_Donations')->drop()->save();
    }
}
