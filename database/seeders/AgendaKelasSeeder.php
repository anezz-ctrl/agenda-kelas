<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AgendaKelasSeeder extends Seeder
{
    public function run(): void
    {
        $sekarang = now();

        $buatAkun = function (string $nama, string $email, string $peran) use ($sekarang): User {
            $akun = User::firstOrNew(['email' => $email]);
            if (! $akun->exists) {
                $akun->forceFill([
                    'name' => $nama,
                    'email_verified_at' => $sekarang,
                    'password' => 'password',
                    'role' => $peran,
                ])->save();
            }

            return $akun;
        };

        // Akun Master Developer & Aktor Sampel (password semua: password)
        $buatAkun('Master Developer', 'dev@smkn1kawali.sch.id', 'master_developer');
        $akunWali1 = $buatAkun('Wali Kelas X RPL 1', 'wali.xrpl1@smkn1kawali.sch.id', 'wali_kelas');
        $akunWali2 = $buatAkun('Wali Kelas Belum Diplot', 'wali.cadangan@smkn1kawali.sch.id', 'wali_kelas');
        $akunGuru1 = $buatAkun('Guru Produktif RPL', 'guru.rpl@smkn1kawali.sch.id', 'guru');
        $akunKm = $buatAkun('KM X RPL 1', 'km.xrpl1@smkn1kawali.sch.id', 'siswa');
        $akunSekretaris = $buatAkun('Sekretaris X RPL 1', 'sekretaris.xrpl1@smkn1kawali.sch.id', 'siswa');
        $akunSiswaBiasa = $buatAkun('Siswa Biasa X RPL 1', 'siswa.xrpl1@smkn1kawali.sch.id', 'siswa');

        // 7 Program Keahlian SMKN 1 Kawali (Total: 1.636 peserta didik)
        $daftarProgram = [
            ['kode' => 'TO', 'nama' => 'Teknik Otomotif', 'jumlah_siswa_x' => 106, 'jumlah_siswa_xi' => 97, 'jumlah_siswa_xii' => 93],
            ['kode' => 'TJKT', 'nama' => 'Teknik Jaringan Komputer dan Telekomunikasi', 'jumlah_siswa_x' => 107, 'jumlah_siswa_xi' => 95, 'jumlah_siswa_xii' => 96],
            ['kode' => 'PPLG', 'nama' => 'Pengembangan Perangkat Lunak dan Gim', 'jumlah_siswa_x' => 102, 'jumlah_siswa_xi' => 105, 'jumlah_siswa_xii' => 102],
            ['kode' => 'MPLB', 'nama' => 'Manajemen Perkantoran dan Layanan Bisnis', 'jumlah_siswa_x' => 72, 'jumlah_siswa_xi' => 67, 'jumlah_siswa_xii' => 64],
            ['kode' => 'AKL', 'nama' => 'Akuntansi Keuangan Lembaga', 'jumlah_siswa_x' => 65, 'jumlah_siswa_xi' => 71, 'jumlah_siswa_xii' => 67],
            ['kode' => 'DPIB', 'nama' => 'Desain Pemodelan dan Informasi Bangunan', 'jumlah_siswa_x' => 70, 'jumlah_siswa_xi' => 62, 'jumlah_siswa_xii' => 65],
            ['kode' => 'SP', 'nama' => 'Seni Pertunjukan', 'jumlah_siswa_x' => 47, 'jumlah_siswa_xi' => 54, 'jumlah_siswa_xii' => 29],
        ];

        foreach ($daftarProgram as $prog) {
            DB::table('program_keahlian')->updateOrInsert(
                ['kode' => $prog['kode']],
                array_merge($prog, ['created_at' => $sekarang, 'updated_at' => $sekarang])
            );
        }

        $pplgId = DB::table('program_keahlian')->where('kode', 'PPLG')->value('id');

        // Contoh Konsentrasi Keahlian PPLG
        foreach ([
            ['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak'],
            ['kode' => 'GIM', 'nama' => 'Pengembangan Gim'],
        ] as $konsentrasi) {
            DB::table('konsentrasi_keahlian')->updateOrInsert(
                ['kode' => $konsentrasi['kode']],
                [
                    'program_keahlian_id' => $pplgId,
                    'nama' => $konsentrasi['nama'],
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]
            );
        }

        $rplId = DB::table('konsentrasi_keahlian')->where('kode', 'RPL')->value('id');
        $gimId = DB::table('konsentrasi_keahlian')->where('kode', 'GIM')->value('id');

        // Tahun Ajaran Aktif
        DB::table('tahun_ajaran')->updateOrInsert(
            ['nama' => '2026/2027', 'semester' => 'ganjil'],
            [
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-23',
                'aktif' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]
        );
        $tahunId = DB::table('tahun_ajaran')->where('nama', '2026/2027')->where('semester', 'ganjil')->value('id');

        // Periode Audit 3 Bulan (Triwulan)
        DB::table('periode_audit')->updateOrInsert(
            ['tahun_ajaran_id' => $tahunId, 'nama_periode' => 'Triwulan I (Oktober - Desember 2026)'],
            [
                'tanggal_mulai' => '2026-10-01',
                'tanggal_selesai' => '2026-12-31',
                'batas_verifikasi' => '2027-01-05',
                'status' => 'terbuka',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]
        );

        // Data Guru
        foreach ([
            ['pengguna_id' => $akunWali1->id, 'kode_guru' => 'GR001', 'nama_lengkap' => 'Budi Santoso, S.Kom.', 'nip' => '198501012010011001'],
            ['pengguna_id' => $akunWali2->id, 'kode_guru' => 'GR002', 'nama_lengkap' => 'Siti Aminah, S.Pd.', 'nip' => '198802022012012002'],
            ['pengguna_id' => $akunGuru1->id, 'kode_guru' => 'GR003', 'nama_lengkap' => 'Dedi Kurniawan, S.T.', 'nip' => '199003032015011003'],
        ] as $guru) {
            DB::table('guru')->updateOrInsert(
                ['kode_guru' => $guru['kode_guru']],
                array_merge($guru, ['status_aktif' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang])
            );
        }

        $guruWali1Id = DB::table('guru')->where('kode_guru', 'GR001')->value('id');
        $guruProduktifId = DB::table('guru')->where('kode_guru', 'GR003')->value('id');

        // Contoh Kelas PPLG (GR002 sengaja belum diberi kelas -> uji aturan wali kelas tanpa kelas)
        foreach ([
            ['nama_kelas' => 'X RPL 1', 'konsentrasi_keahlian_id' => $rplId, 'wali_kelas_id' => $guruWali1Id],
            ['nama_kelas' => 'X RPL 2', 'konsentrasi_keahlian_id' => $rplId, 'wali_kelas_id' => null],
            ['nama_kelas' => 'X GIM 1', 'konsentrasi_keahlian_id' => $gimId, 'wali_kelas_id' => null],
        ] as $kls) {
            DB::table('kelas')->updateOrInsert(
                ['tahun_ajaran_id' => $tahunId, 'nama_kelas' => $kls['nama_kelas']],
                [
                    'program_keahlian_id' => $pplgId,
                    'konsentrasi_keahlian_id' => $kls['konsentrasi_keahlian_id'],
                    'tingkat' => 'X',
                    'wali_kelas_id' => $kls['wali_kelas_id'],
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]
            );
        }

        $kelasRpl1Id = DB::table('kelas')->where('tahun_ajaran_id', $tahunId)->where('nama_kelas', 'X RPL 1')->value('id');

        // 3 Siswa Sampel X RPL 1 (KM, Sekretaris, Anggota biasa)
        foreach ([
            ['pengguna_id' => $akunKm->id, 'nis' => '262710001', 'nisn' => '0090000001', 'nama_lengkap' => 'Raka Pratama', 'jenis_kelamin' => 'L', 'jabatan_kelas' => 'km'],
            ['pengguna_id' => $akunSekretaris->id, 'nis' => '262710002', 'nisn' => '0090000002', 'nama_lengkap' => 'Nabila Putri', 'jenis_kelamin' => 'P', 'jabatan_kelas' => 'sekretaris'],
            ['pengguna_id' => $akunSiswaBiasa->id, 'nis' => '262710003', 'nisn' => '0090000003', 'nama_lengkap' => 'Fajar Nugroho', 'jenis_kelamin' => 'L', 'jabatan_kelas' => 'anggota'],
        ] as $sw) {
            DB::table('siswa')->updateOrInsert(
                ['nis' => $sw['nis']],
                array_merge($sw, [
                    'kelas_id' => $kelasRpl1Id,
                    'status_aktif' => true,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ])
            );
        }

        // Mata Pelajaran Sampel
        foreach ([
            ['kode_mapel' => 'PPLG-01', 'nama_mapel' => 'Dasar-Dasar PPLG', 'kelompok' => 'Kejuruan'],
            ['kode_mapel' => 'PPLG-02', 'nama_mapel' => 'Pemrograman Web & Perangkat Bergerak', 'kelompok' => 'Kejuruan'],
            ['kode_mapel' => 'UMUM-01', 'nama_mapel' => 'Bahasa Indonesia', 'kelompok' => 'Umum'],
        ] as $mapel) {
            DB::table('mata_pelajaran')->updateOrInsert(
                ['kode_mapel' => $mapel['kode_mapel']],
                array_merge($mapel, ['created_at' => $sekarang, 'updated_at' => $sekarang])
            );
        }

        $mapelDasarId = DB::table('mata_pelajaran')->where('kode_mapel', 'PPLG-01')->value('id');
        $mapelWebId = DB::table('mata_pelajaran')->where('kode_mapel', 'PPLG-02')->value('id');

        // Jadwal Mengajar Sampel (Ganjil & Genap)
        foreach ([
            ['jenis_jadwal' => 'ganjil', 'hari' => 'selasa', 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 4, 'guru_id' => $guruProduktifId, 'mata_pelajaran_id' => $mapelWebId, 'jam_mulai' => '07:00:00', 'jam_selesai' => '10:00:00', 'ruang' => 'Lab RPL 1'],
            ['jenis_jadwal' => 'genap', 'hari' => 'selasa', 'jam_ke_mulai' => 1, 'jam_ke_selesai' => 4, 'guru_id' => $guruWali1Id, 'mata_pelajaran_id' => $mapelDasarId, 'jam_mulai' => '07:00:00', 'jam_selesai' => '10:00:00', 'ruang' => 'Lab RPL 2'],
        ] as $jdw) {
            DB::table('jadwal_mengajar')->updateOrInsert(
                [
                    'tahun_ajaran_id' => $tahunId,
                    'kelas_id' => $kelasRpl1Id,
                    'jenis_jadwal' => $jdw['jenis_jadwal'],
                    'hari' => $jdw['hari'],
                    'jam_ke_mulai' => $jdw['jam_ke_mulai'],
                ],
                array_merge($jdw, ['created_at' => $sekarang, 'updated_at' => $sekarang])
            );
        }
    }
}