<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /** Soal pilihan ganda TWK/TIU: [topik, soal, [A..E], kunci, pembahasan] */
    private function mc(string $cat, array $rows): void
    {
        foreach ($rows as [$topic, $q, $opts, $ans, $exp]) {
            $o = [];
            foreach (array_values($opts) as $i => $t) {
                $o[] = ['key' => chr(65 + $i), 'text' => $t, 'score' => null];
            }
            Question::updateOrCreate(['category' => $cat, 'question' => $q],
                ['topic' => $topic, 'options' => $o, 'answer' => $ans, 'explanation' => $exp]);
        }
    }

    /** Soal TKP: opsi => skor (urutan A..E). */
    private function tkp(array $rows): void
    {
        foreach ($rows as [$topic, $q, $opts, $exp]) {
            $o = [];
            foreach (array_values($opts) as $i => [$t, $s]) {
                $o[] = ['key' => chr(65 + $i), 'text' => $t, 'score' => $s];
            }
            Question::updateOrCreate(['category' => 'TKP', 'question' => $q],
                ['topic' => $topic, 'options' => $o, 'answer' => null, 'explanation' => $exp]);
        }
    }

    public function run(): void
    {
        $this->mc('TWK', [
            ['Pancasila', 'Rumusan Pancasila sebagai dasar negara yang sah secara konstitusional tercantum dalam...',
                ['Pidato Ir. Soekarno 1 Juni 1945', 'Piagam Jakarta', 'Pembukaan UUD 1945 hasil sidang PPKI 18 Agustus 1945', 'Konstitusi RIS', 'UUD Sementara 1950'], 'C',
                'Rumusan yang berlaku adalah yang ada dalam Pembukaan UUD 1945 alinea keempat, disahkan PPKI 18 Agustus 1945.'],
            ['Pancasila', 'Hari Lahir Pancasila diperingati setiap tanggal...',
                ['29 Mei', '1 Juni', '22 Juni', '17 Agustus', '18 Agustus'], 'B',
                 'Pada 1 Juni 1945 Ir. Soekarno menyampaikan gagasan dasar negara dalam sidang BPUPKI.'],
            ['UUD 1945', 'Perubahan (amandemen) UUD 1945 pada tahun 1999–2002 dilakukan sebanyak... kali.',
                ['2', '3', '4', '5', '6'], 'C', 'Amandemen dilakukan empat kali: 1999, 2000, 2001, dan 2002.'],
            ['UUD 1945', 'Menurut Pasal 1 ayat (2) UUD 1945, kedaulatan berada di tangan...',
                ['MPR', 'Presiden', 'Rakyat', 'DPR', 'Mahkamah Konstitusi'], 'C', 'Kedaulatan berada di tangan rakyat dan dilaksanakan menurut UUD.'],
            ['UUD 1945', 'Lembaga negara yang berwenang menguji undang-undang terhadap UUD 1945 adalah...',
                ['Mahkamah Agung', 'Mahkamah Konstitusi', 'Komisi Yudisial', 'DPR', 'BPK'], 'B', 'Kewenangan pengujian UU terhadap UUD ada pada Mahkamah Konstitusi (Pasal 24C).'],
            ['Pilar Negara', 'Semboyan Bhinneka Tunggal Ika sebagai bagian lambang negara diatur dalam Pasal... UUD 1945.',
                ['35', '36', '36A', '36B', '36C'], 'C', 'Pasal 35 bendera, 36 bahasa, 36A lambang negara, 36B lagu kebangsaan.'],
            ['UUD 1945', 'Sistem pemerintahan yang dianut Indonesia menurut UUD 1945 adalah...',
                ['Parlementer', 'Presidensial', 'Monarki konstitusional', 'Federal', 'Semi-presidensial'], 'B', 'Presiden adalah kepala negara sekaligus kepala pemerintahan: sistem presidensial.'],
            ['Nasionalisme', 'Butir ketiga Sumpah Pemuda 28 Oktober 1928 berbunyi...',
                ['Bertanah air satu, tanah air Indonesia', 'Berbangsa satu, bangsa Indonesia', 'Menjunjung bahasa persatuan, bahasa Indonesia', 'Berbahasa daerah masing-masing', 'Bersatu dalam keberagaman'], 'C',
                'Ikrar: satu tanah air, satu bangsa, dan menjunjung bahasa persatuan, bahasa Indonesia.'],
            ['Nasionalisme', 'Organisasi pergerakan nasional yang berdiri pada 20 Mei 1908 adalah...',
                ['Sarekat Islam', 'Budi Utomo', 'Indische Partij', 'Perhimpunan Indonesia', 'Muhammadiyah'], 'B', 'Budi Utomo berdiri 20 Mei 1908; tanggalnya diperingati sebagai Hari Kebangkitan Nasional.'],
            ['Integritas & ASN', 'Berikut yang BUKAN nilai dasar ASN BerAKHLAK adalah...',
                ['Akuntabel', 'Harmonis', 'Loyal', 'Kompetitif', 'Adaptif'], 'D', 'BerAKHLAK: Berorientasi pelayanan, Akuntabel, Kompeten, Harmonis, Loyal, Adaptif, Kolaboratif.'],
            ['Integritas & ASN', 'Undang-undang yang saat ini mengatur Aparatur Sipil Negara adalah UU Nomor...',
                ['5 Tahun 2014', '20 Tahun 2023', '23 Tahun 2014', '30 Tahun 2014', '12 Tahun 2011'], 'B', 'UU No. 20 Tahun 2023 tentang ASN menggantikan UU No. 5 Tahun 2014.'],
            ['Bela Negara', 'Pasal 27 ayat (3) UUD 1945 mengatur tentang...',
                ['Hak atas pendidikan', 'Hak dan kewajiban warga negara dalam upaya pembelaan negara', 'Kebebasan beragama', 'Hak atas pekerjaan', 'Kebebasan berserikat'], 'B',
                'Setiap warga negara berhak dan wajib ikut serta dalam upaya pembelaan negara.'],
            ['Bahasa Indonesia', 'Kelompok kata baku yang tepat adalah...',
                ['Apotik', 'Atlit', 'Risiko', 'Nasehat', 'Jadual'], 'C', 'Bentuk baku: apotek, atlet, risiko, nasihat, jadwal.'],
            ['Bahasa Indonesia', 'Kalimat yang efektif adalah...',
                ['Para hadirin-hadirin dimohon berdiri.', 'Pemerintah berupaya meningkatkan kesejahteraan rakyat.', 'Agar supaya lulus ujian, belajarlah dengan rajin.', 'Mereka saling tolong-menolong satu sama lain.', 'Banyak para peserta mengikuti seleksi itu.'], 'B',
                'Pilihan lain mengandung pemborosan kata (hadirin-hadirin, agar supaya, saling...satu sama lain, banyak para).'],
            ['Otonomi Daerah', 'Penyerahan urusan pemerintahan oleh pemerintah pusat kepada daerah otonom disebut...',
                ['Dekonsentrasi', 'Desentralisasi', 'Tugas pembantuan', 'Sentralisasi', 'Federalisasi'], 'B', 'Desentralisasi = penyerahan urusan; dekonsentrasi = pelimpahan wewenang kepada wakil pusat di daerah.'],
        ]);

        $this->mc('TIU', [
            ['Numerik', '25% dari 480 ditambah 15% dari 200 adalah...', ['130', '140', '150', '160', '170'], 'C', '25% × 480 = 120; 15% × 200 = 30; jumlah = 150.'],
            ['Numerik', 'Deret 2, 6, 12, 20, 30, ... angka berikutnya adalah...', ['40', '42', '44', '46', '48'], 'B', 'Selisih bertambah 2: 4, 6, 8, 10, lalu 12 → 30 + 12 = 42.'],
            ['Numerik', '3/4 + 2/3 = ...', ['5/7', '5/12', '17/12', '7/6', '3/2'], 'C', '9/12 + 8/12 = 17/12.'],
            ['Numerik', 'Mobil melaju 60 km/jam menempuh jarak 150 km. Waktu tempuhnya adalah...', ['2 jam', '2 jam 15 menit', '2 jam 30 menit', '2 jam 45 menit', '3 jam'], 'C', '150 ÷ 60 = 2,5 jam = 2 jam 30 menit.'],
            ['Numerik', 'Umur Ani : Budi = 3 : 5 dan jumlah umur mereka 48 tahun. Selisih umur mereka adalah...', ['8', '10', '12', '14', '16'], 'C', 'Ani = 3/8 × 48 = 18; Budi = 30; selisih = 12.'],
            ['Numerik', 'Harga barang Rp200.000 didiskon 20% lalu diskon lagi 10% dari harga setelah diskon pertama. Harga akhir adalah...', ['Rp140.000', 'Rp144.000', 'Rp150.000', 'Rp154.000', 'Rp160.000'], 'B', '200.000 × 0,8 = 160.000; × 0,9 = 144.000.'],
            ['Numerik', 'A dapat menyelesaikan pekerjaan dalam 6 hari, B dalam 12 hari. Jika bekerja bersama, pekerjaan selesai dalam... hari.', ['3', '4', '5', '6', '8'], 'B', '1/6 + 1/12 = 3/12 = 1/4 per hari → 4 hari.'],
            ['Numerik', 'Rata-rata nilai 5 siswa adalah 80. Jika siswa bernilai 90 keluar, rata-rata 4 siswa tersisa adalah...', ['75', '76', '77,5', '78', '78,5'], 'C', 'Total 400 − 90 = 310; 310 ÷ 4 = 77,5.'],
            ['Numerik', '7 × 8 − 36 ÷ 4 + 5 = ...', ['48', '50', '52', '54', '56'], 'C', 'Kali/bagi dulu: 56 − 9 + 5 = 52.'],
            ['Verbal', 'Sinonim kata "efisien" adalah...', ['Boros', 'Lambat', 'Berdaya guna', 'Rumit', 'Mahal'], 'C', 'Efisien = tepat/berdaya guna dalam memakai sumber daya.'],
            ['Verbal', 'Antonim kata "transparan" adalah...', ['Jelas', 'Terbuka', 'Tertutup', 'Bening', 'Tembus'], 'C', 'Transparan berarti terbuka/tembus pandang; lawannya tertutup.'],
            ['Verbal', 'Hakim : Pengadilan = Guru : ...', ['Murid', 'Sekolah', 'Buku', 'Ilmu', 'Kelas'], 'B', 'Hubungan profesi dengan tempat bekerja.'],
            ['Logika', 'Semua pegawai negeri wajib menaati aturan. Budi adalah pegawai negeri. Kesimpulan yang tepat:', ['Budi mungkin menaati aturan', 'Budi wajib menaati aturan', 'Budi tidak wajib menaati aturan', 'Semua yang menaati aturan adalah pegawai negeri', 'Budi bukan pegawai negeri'], 'B', 'Silogisme kategorik: premis umum diterapkan pada kasus Budi.'],
            ['Logika', 'Jika hujan, maka jalan basah. Jalan tidak basah. Kesimpulannya...', ['Hujan', 'Tidak hujan', 'Mungkin hujan', 'Jalan kering karena panas', 'Tidak dapat disimpulkan'], 'B', 'Modus tollens: p → q, ¬q, maka ¬p.'],
            ['Logika', 'A lebih tinggi dari B, B lebih tinggi dari C, D lebih pendek dari C. Siapa yang paling pendek?', ['A', 'B', 'C', 'D', 'Tidak dapat ditentukan'], 'D', 'Urutan: A > B > C > D.'],
            ['Numerik', 'Deret huruf: A, C, F, J, O, ... huruf berikutnya adalah...', ['S', 'T', 'U', 'V', 'W'], 'C', 'Loncatan +2, +3, +4, +5, lalu +6: O (15) + 6 = 21 = U.'],
        ]);

        $this->tkp([
            ['Pelayanan Publik', 'Antrean di loket Anda panjang dan seorang warga marah karena menunggu lama. Sikap Anda...',
                [['Meminta maaf atas ketidaknyamanan, menjelaskan perkiraan waktu, dan tetap melayani sesuai urutan', 5], ['Meminta warga bersabar karena semua akan mendapat giliran', 4], ['Meminta rekan menangani warga tersebut', 3], ['Mendahulukan warga itu supaya tidak marah', 2], ['Membiarkan sampai ia tenang sendiri', 1]],
                'Pelayanan prima: empati, informasi jelas, dan adil bagi semua pemohon.'],
            ['Pelayanan Publik', 'Warga meminta layanan yang bukan kewenangan unit Anda. Anda...',
                [['Menjelaskan dan mengarahkan ke unit berwenang beserta persyaratannya', 5], ['Memberi tahu alamat unit yang berwenang saja', 4], ['Menyuruhnya ke loket sebelah', 3], ['Memproses meski bukan kewenangan Anda', 2], ['Mengatakan itu bukan urusan Anda', 1]],
                'Bantu hingga warga tahu langkah berikutnya tanpa melampaui kewenangan.'],
            ['Profesionalisme', 'Anda menemukan kesalahan data pada laporan yang sudah disetujui atasan dan akan diserahkan besok. Anda...',
                [['Segera melapor ke atasan dengan data perbaikan', 5], ['Memperbaiki sendiri lalu memberi tahu atasan setelahnya', 4], ['Meminta rekan memperbaiki tanpa melapor', 3], ['Menunggu sampai ada yang bertanya', 2], ['Membiarkan karena sudah disetujui', 1]],
                'Transparansi kepada atasan sebelum laporan keluar adalah yang paling bertanggung jawab.'],
            ['Jejaring Kerja', 'Rekan satu tim berbeda pendapat tajam dengan Anda tentang cara kerja. Anda...',
                [['Mengajak berdiskusi mencari titik temu berdasarkan data', 5], ['Meminta masukan atasan untuk memutuskan bersama', 4], ['Menyerahkan keputusan sepenuhnya tanpa diskusi', 3], ['Mengikuti pendapat rekan agar tidak konflik', 2], ['Tetap pada pendapat sendiri', 1]],
                'Kolaborasi dan komunikasi terbuka lebih utama daripada menang sendiri atau menghindar.'],
            ['Sosial Budaya', 'Seorang rekan bercanda menyinggung suku tertentu di depan tim yang beragam. Anda...',
                [['Menegur dengan sopan dan menjelaskan candaan itu bisa menyinggung', 5], ['Menegur keras di depan semua orang', 3], ['Mengabaikan karena hanya candaan', 2], ['Menjauh dari rekan tersebut', 2], ['Ikut tertawa', 1]],
                'Menjaga kerukunan: tegur secara santun, bukan mempermalukan.'],
            ['TIK', 'Atasan meminta laporan dengan aplikasi baru yang belum Anda kuasai. Anda...',
                [['Belajar lewat tutorial dan bertanya rekan, lalu menyelesaikan tepat waktu', 5], ['Meminta tambahan waktu sambil belajar', 4], ['Mengerjakan dengan aplikasi lama', 3], ['Meminta rekan mengerjakan', 2], ['Menolak tugas itu', 1]],
                'Adaptif terhadap teknologi dan proaktif belajar.'],
            ['Profesionalisme', 'Menjelang pulang, atasan memberi tugas mendesak. Anda...',
                [['Menerima dan menyelesaikannya, mengatur ulang rencana pribadi', 5], ['Menerima dan meminta bantuan seperlunya sambil tetap bertanggung jawab', 4], ['Memberi tahu atasan lalu mengerjakan besok pagi', 3], ['Menerima tetapi mengerjakan seadanya', 2], ['Menolak karena jam kerja habis', 1]],
                'Tugas mendesak menuntut tanggung jawab dan komunikasi.'],
            ['Anti Radikalisme', 'Kenalan mengajak Anda bergabung dalam kelompok yang menolak Pancasila dan menyebar kebencian. Anda...',
                [['Menolak tegas, memberi pemahaman, dan melapor bila membahayakan', 5], ['Menolak dan menasihati tanpa melapor', 4], ['Menghindar tanpa berkomentar', 3], ['Hadir sekali untuk melihat', 2], ['Bergabung agar tidak dijauhi', 1]],
                'Setia pada Pancasila dan NKRI, serta berani bersikap.'],
            ['Integritas', 'Warga menawarkan "uang terima kasih" agar urusannya dipercepat. Anda...',
                [['Menolak, menjelaskan layanan tanpa biaya, dan melaporkan sesuai aturan gratifikasi', 5], ['Menolak dengan tegas', 4], ['Mengabaikan tawaran itu', 3], ['Menerima lalu menyerahkan ke kas kantor', 2], ['Menerima sebagian', 1]],
                'Gratifikasi harus ditolak dan dilaporkan.'],
            ['Jejaring Kerja', 'Kerja sama dengan instansi lain terhambat karena komunikasi lambat. Anda...',
                [['Proaktif menghubungi, menjadwalkan koordinasi rutin, dan mendokumentasikan', 5], ['Mengirim pengingat resmi secara berkala', 4], ['Meminta atasan menegur instansi tersebut', 3], ['Mengerjakan bagian instansi lain sendiri', 3], ['Menghentikan pekerjaan sampai mereka merespons', 1]],
                'Inisiatif dan koordinasi terstruktur membangun jejaring.'],
            ['Sosial Budaya', 'Anda ditempatkan di daerah dengan adat berbeda. Anda...',
                [['Mempelajari adat setempat dan berbaur dengan warga', 5], ['Bertanya kepada rekan senior seperlunya', 4], ['Menyesuaikan diri hanya di kantor', 3], ['Menghindari kegiatan warga', 2], ['Tetap dengan kebiasaan sendiri', 1]],
                'Menghargai keberagaman dan beradaptasi.'],
            ['Profesionalisme', 'Anda membuat kesalahan yang merugikan tim. Anda...',
                [['Mengakui, meminta maaf, memperbaiki, dan mencegah terulang', 5], ['Memperbaiki diam-diam tanpa memberi tahu', 4], ['Mengakui tetapi menyalahkan beban kerja', 3], ['Diam berharap tidak diketahui', 2], ['Menyalahkan rekan', 1]],
                'Akuntabilitas: akui, perbaiki, dan belajar.'],
        ]);
    }
}
