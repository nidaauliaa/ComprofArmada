<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan data (hasil QC BKD-023): nomor telepon ganda di plant/HQ dan label (nama sales) yang hilang
 * setelah penggabungan tabel sales_contacts ke HQ. Aman dijalankan berulang (idempoten):
 *  - nomor yang sama (walau penulisan beda: 0812... / +62 812...) digabung menjadi satu,
 *  - label kosong dilengkapi dari tabel sales_contacts bila nomornya sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plants') || ! Schema::hasColumn('plants', 'phones')) {
            return;
        }

        $hasNames = Schema::hasColumn('plants', 'phone_names');
        $sales = Schema::hasTable('sales_contacts') ? DB::table('sales_contacts')->get() : collect();
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        foreach (DB::table('plants')->get() as $plant) {
            $phones = json_decode((string) ($plant->phones ?? '[]'), true);
            $names = $hasNames ? json_decode((string) ($plant->phone_names ?? '[]'), true) : [];
            $phones = is_array($phones) ? $phones : [];
            $names = is_array($names) ? $names : [];

            $seen = [];
            $outPhones = [];
            $outNames = [];
            foreach ($phones as $i => $phone) {
                $phone = trim((string) $phone);
                if ($phone === '') {
                    continue;
                }
                $key = self::norm($phone);
                $label = trim((string) ($names[$i] ?? ''));

                if (isset($seen[$key])) {
                    if ($label !== '' && $outNames[$seen[$key]] === '') {
                        $outNames[$seen[$key]] = $label;
                    }

                    continue;
                }
                $seen[$key] = count($outPhones);
                $outPhones[] = $phone;
                $outNames[] = $label;
            }

            foreach ($outPhones as $i => $phone) {
                if ($outNames[$i] !== '') {
                    continue;
                }
                foreach ($sales as $s) {
                    if (self::norm((string) $s->phone) === self::norm($phone) && trim((string) $s->name) !== '') {
                        $outNames[$i] = trim((string) $s->name);
                        break;
                    }
                }
            }

            $update = ['phones' => json_encode($outPhones, $flags)];
            if ($hasNames) {
                $update['phone_names'] = json_encode($outNames, $flags);
            }

            $same = ($update['phones'] === json_encode($phones, $flags))
                && (! $hasNames || $update['phone_names'] === json_encode($names, $flags));
            if (! $same) {
                DB::table('plants')->where('id', $plant->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        // perbaikan data: tidak dikembalikan
    }

    private static function norm(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }
};
