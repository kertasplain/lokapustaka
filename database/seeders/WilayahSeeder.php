<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Provinsi;
use App\Support\Uppercase;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $provinsi = Provinsi::updateOrCreate(
            ['kode' => '33'],
            ['nama' => 'JAWA TENGAH'],
        );

        $kabupaten = Kabupaten::updateOrCreate(
            ['kode' => '3308'],
            [
                'provinsi_id' => $provinsi->id,
                'nama' => 'KABUPATEN MAGELANG',
                'tipe' => 'kabupaten',
            ],
        );

        $kecamatans = [
            ['kode' => '330801', 'nama' => 'Salaman'],
            ['kode' => '330802', 'nama' => 'Borobudur'],
            ['kode' => '330803', 'nama' => 'Ngluwar'],
            ['kode' => '330804', 'nama' => 'Salam'],
            ['kode' => '330805', 'nama' => 'Srumbung'],
            ['kode' => '330806', 'nama' => 'Dukun'],
            ['kode' => '330807', 'nama' => 'Muntilan'],
            ['kode' => '330808', 'nama' => 'Mungkid'],
            ['kode' => '330809', 'nama' => 'Sawangan'],
            ['kode' => '330810', 'nama' => 'Candimulyo'],
            ['kode' => '330811', 'nama' => 'Mertoyudan'],
            ['kode' => '330812', 'nama' => 'Tempuran'],
            ['kode' => '330813', 'nama' => 'Kajoran'],
            ['kode' => '330814', 'nama' => 'Kaliangkrik'],
            ['kode' => '330815', 'nama' => 'Bandongan'],
            ['kode' => '330816', 'nama' => 'Windusari'],
            ['kode' => '330817', 'nama' => 'Secang'],
            ['kode' => '330818', 'nama' => 'Tegalrejo'],
            ['kode' => '330819', 'nama' => 'Pakis'],
            ['kode' => '330820', 'nama' => 'Grabag'],
            ['kode' => '330821', 'nama' => 'Ngablak'],
        ];

        $kecamatanModels = [];

        foreach ($kecamatans as $kecamatan) {
            $namaUpper = Uppercase::text($kecamatan['nama']);
            $kecamatanModels[$kecamatan['nama']] = Kecamatan::updateOrCreate(
                ['kode' => $kecamatan['kode']],
                [
                    'kabupaten_id' => $kabupaten->id,
                    'nama' => $namaUpper,
                ],
            );
        }

        // 367 Desa + 5 Kelurahan = 372 wilayah desa/kelurahan resmi Kabupaten Magelang
        $desaPerKecamatan = [
            'Salaman' => [
                'desa' => ['Banjarharjo', 'Jebengsari', 'Kaliabu', 'Kalirejo', 'Kalisalak', 'Kebonrejo', 'Krasak', 'Margoyoso', 'Menoreh', 'Ngadirejo', 'Ngampeldento', 'Ngargoretno', 'Paripurno', 'Purwosari', 'Salaman', 'Sawangargo', 'Sidomulyo', 'Sidosari', 'Sriwedari', 'Tanjunganom'],
            ],
            'Borobudur' => [
                'desa' => ['Bigaran', 'Borobudur', 'Bumiharjo', 'Candirejo', 'Giripurno', 'Giritengah', 'Karanganyar', 'Karangrejo', 'Kebonsari', 'Kembanglimus', 'Kenalan', 'Majaksingi', 'Ngadiharjo', 'Ngargogondo', 'Sambeng', 'Tanjungsari', 'Tegalarum', 'Tuksongo', 'Wanurejo', 'Wringinputih'],
            ],
            'Ngluwar' => [
                'desa' => ['Bligo', 'Blongkeng', 'Jamuskauman', 'Karangtalun', 'Ngluwar', 'Pakunden', 'Plosogede', 'Somokaton'],
            ],
            'Salam' => [
                'desa' => ['Baturono', 'Gulon', 'Jumoyo', 'Kadiluwih', 'Mantingan', 'Salam', 'Seloboro', 'Sirahan', 'Somoketro', 'Sucen', 'Tersangede', 'Tirto'],
            ],
            'Srumbung' => [
                'desa' => ['Banyuadem', 'Bringin', 'Jerukagung', 'Kaliurang', 'Kamongan', 'Kemiren', 'Kradenan', 'Mranggen', 'Ngablak', 'Ngargosoko', 'Nglumut', 'Pandanretno', 'Polengan', 'Pucanganom', 'Srumbung', 'Sudimoro', 'Tegalrandu'],
            ],
            'Dukun' => [
                'desa' => ['Banyubiru', 'Banyudono', 'Dukun', 'Kalibening', 'Keningar', 'Ketunggeng', 'Krinjing', 'Mangunsoko', 'Ngadipuro', 'Ngargomulyo', 'Paten', 'Sengi', 'Sewukan', 'Sumber', 'Wates'],
            ],
            'Muntilan' => [
                'kelurahan' => ['Muntilan'],
                'desa' => ['Adikarto', 'Congkrang', 'Gondosuli', 'Gunungpring', 'Keji', 'Menayu', 'Ngawen', 'Pucungrejo', 'Sedayu', 'Sokorini', 'Sriwedari', 'Tamanagung', 'Tanjung'],
            ],
            'Mungkid' => [
                'kelurahan' => ['Mendut', 'Sawitan'],
                'desa' => ['Ambartawang', 'Blondo', 'Bojong', 'Bumirejo', 'Gondang', 'Mungkid', 'Ngrajek', 'Pabelan', 'Pagersari', 'Paremono', 'Progowati', 'Rambeanak', 'Senden', 'Treko'],
            ],
            'Sawangan' => [
                'desa' => ['Banyuroto', 'Butuh', 'Gantang', 'Gondowangi', 'Jati', 'Kapuhan', 'Ketep', 'Krogowanan', 'Mangunsari', 'Podosoko', 'Sawangan', 'Soronalan', 'Tirtosari', 'Wonolelo', 'Wulunggunung'],
            ],
            'Candimulyo' => [
                'desa' => ['Bateh', 'Candimulyo', 'Giyanti', 'Kebonrejo', 'Kembaran', 'Mejing', 'Podosoko', 'Purworejo', 'Sidomulyo', 'Sonorejo', 'Surodadi', 'Surojoyo', 'Tampirkulon', 'Tampirwetan', 'Tegalsari', 'Tembelang', 'Tempak', 'Tempursari', 'Trenten'],
            ],
            'Mertoyudan' => [
                'kelurahan' => ['Sumberrejo'],
                'desa' => ['Banjarnegoro', 'Banyurojo', 'Bondowoso', 'Bulurejo', 'Danurejo', 'Deyangan', 'Donorojo', 'Jogonegoro', 'Kalinegoro', 'Mertoyudan', 'Pasuruhan', 'Sukorejo'],
            ],
            'Tempuran' => [
                'desa' => ['Bawang', 'Girirejo', 'Growong', 'Jogomulyo', 'Kalisari', 'Kemutuk', 'Prajeksari', 'Pringombo', 'Ringinanom', 'Sidoagung', 'Sumberarum', 'Tanggulrejo', 'Temanggal', 'Tempurejo', 'Tugurejo'],
            ],
            'Kajoran' => [
                'desa' => ['Bambusari', 'Bangsri', 'Banjaragung', 'Banjaretno', 'Bumiayu', 'Kajoran', 'Krinjing', 'Krumpakan', 'Kwaderan', 'Lesanpuro', 'Madugondo', 'Madukoro', 'Mangunrejo', 'Ngargosari', 'Ngendrosari', 'Pandanretno', 'Pandansari', 'Pucungroto', 'Sambak', 'Sangen', 'Sidorejo', 'Sidowangi', 'Sukomakmur', 'Sukomulyo', 'Sukorejo', 'Sutopati', 'Wadas', 'Wonogiri', 'Wuwuharjo'],
            ],
            'Kaliangkrik' => [
                'desa' => ['Adipuro', 'Balekerto', 'Balerejo', 'Banjarejo', 'Beseran', 'Bumirejo', 'Girirejo', 'Giriwarno', 'Kaliangkrik', 'Kebonlegi', 'Ketangi', 'Maduretno', 'Mangli', 'Munggangsari', 'Ngargosoko', 'Ngawonggo', 'Ngendrokilo', 'Pengarengan', 'Selomoyo', 'Temanggung'],
            ],
            'Bandongan' => [
                'desa' => ['Bandongan', 'Banyuwangi', 'Gandusari', 'Kalegen', 'Kebonagung', 'Kedungsari', 'Ngepanrejo', 'Rejosari', 'Salamkanci', 'Sidorejo', 'Sukodadi', 'Sukosari', 'Tonoboyo', 'Trasan'],
            ],
            'Windusari' => [
                'desa' => ['Balesari', 'Bandarsedayu', 'Banjarsari', 'Candisari', 'Dampit', 'Genito', 'Girimulyo', 'Gondangrejo', 'Gunungsari', 'Kalijoso', 'Kembangkuning', 'Kentengsari', 'Mangunsari', 'Ngemplak', 'Pasangsari', 'Semen', 'Tanjungsari', 'Umbulsari', 'Windusari', 'Wonoroto'],
            ],
            'Secang' => [
                'kelurahan' => ['Secang'],
                'desa' => ['Candiretno', 'Candisari', 'Donomulyo', 'Donorejo', 'Girikulon', 'Jambewangi', 'Kalijoso', 'Karangkajen', 'Krincing', 'Madusari', 'Madyocondro', 'Ngabean', 'Ngadirojo', 'Pancuranmas', 'Payaman', 'Pirikan', 'Pucang', 'Purwosari', 'Sidomulyo'],
            ],
            'Tegalrejo' => [
                'desa' => ['Banyusari', 'Banyuurip', 'Dawung', 'Dlimas', 'Donorejo', 'Girirejo', 'Glagahombo', 'Japan', 'Kebonagung', 'Klopo', 'Mangunrejo', 'Ngadirejo', 'Ngasem', 'Purwodadi', 'Purwosari', 'Sidorejo', 'Soroyudan', 'Sukorejo', 'Tampingan', 'Tegalrejo', 'Wonokerto'],
            ],
            'Pakis' => [
                'desa' => ['Banyusidi', 'Bawang', 'Daleman Kidul', 'Daseh', 'Gejagan', 'Gondangsari', 'Gumelem', 'Jambewangi', 'Kajangsoko', 'Kaponan', 'Kenalan', 'Ketundan', 'Kragilan', 'Losari', 'Muneng', 'Munengwarangan', 'Pakis', 'Petung', 'Pogalan', 'Rejosari'],
            ],
            'Grabag' => [
                'desa' => ['Baleagung', 'Banaran', 'Banjarsari', 'Banyusari', 'Citrosono', 'Cokro', 'Giriwetan', 'Grabag', 'Kalikuto', 'Kalipucang', 'Kartoharjo', 'Ketawang', 'Klegen', 'Kleteran', 'Lebak', 'Losari', 'Ngasinan', 'Ngrancah', 'Pesidi', 'Pucungsari', 'Salam', 'Sambungrejo', 'Seworan', 'Sidogede', 'Sugihmas', 'Sumurarum', 'Tirto', 'Tlogorejo'],
            ],
            'Ngablak' => [
                'desa' => ['Bandungrejo', 'Genikan', 'Girirejo', 'Jogonayan', 'Jogoyasan', 'Kanigoro', 'Keditan', 'Madyogondo', 'Magersari', 'Ngablak', 'Pagergunung', 'Pandean', 'Selomirah', 'Seloprojo', 'Sumberejo', 'Tejosari'],
            ],
        ];

        $now = now();
        $rows = [];

        foreach ($desaPerKecamatan as $kecamatanNama => $groups) {
            $kec = $kecamatanModels[$kecamatanNama];

            foreach ($groups['kelurahan'] ?? [] as $index => $nama) {
                $rows[] = [
                    'kecamatan_id' => $kec->id,
                    'kode' => sprintf('%s10%02d', $kec->kode, $index + 1),
                    'nama' => Uppercase::text($nama),
                    'tipe' => 'kelurahan',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($groups['desa'] ?? [] as $index => $nama) {
                $rows[] = [
                    'kecamatan_id' => $kec->id,
                    'kode' => sprintf('%s20%02d', $kec->kode, $index + 1),
                    'nama' => Uppercase::text($nama),
                    'tipe' => 'desa',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        Desa::upsert($rows, ['kode'], ['kecamatan_id', 'nama', 'tipe', 'updated_at']);

        $this->call(MasterJenisPerpustakaanSeeder::class);
    }
}
