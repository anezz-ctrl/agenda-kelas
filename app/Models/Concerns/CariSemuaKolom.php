<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait CariSemuaKolom
{
    public function scopeCariSemuaKolom(
        Builder $query,
        ?string $kataKunci = null,
        array $kolom = [],
        array $relasi = []
    ): Builder {
        $bersih = trim((string) $kataKunci);
        if ($bersih === '') {
            return $query;
        }

        $daftarKolom = $kolom !== [] ? $kolom : ($this->kolomCari ?? []);
        $daftarRelasi = $relasi !== [] ? $relasi : ($this->relasiCari ?? []);

        if ($daftarKolom === [] && $daftarRelasi === []) {
            return $query;
        }

        $pola = '%' . addcslashes($bersih, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($daftarKolom, $daftarRelasi, $pola): void {
            foreach ($daftarKolom as $namaKolom) {
                $q->orWhere($this->qualifyColumn($namaKolom), 'like', $pola);
            }

            foreach ($daftarRelasi as $namaRelasi => $kolomRelasi) {
                if (! is_array($kolomRelasi) || $kolomRelasi === []) {
                    continue;
                }

                $q->orWhereHas($namaRelasi, function (Builder $rq) use ($kolomRelasi, $pola): void {
                    $rq->where(function (Builder $sub) use ($rq, $kolomRelasi, $pola): void {
                        foreach ($kolomRelasi as $rk) {
                            $sub->orWhere($rq->getModel()->qualifyColumn($rk), 'like', $pola);
                        }
                    });
                });
            }
        });
    }
}