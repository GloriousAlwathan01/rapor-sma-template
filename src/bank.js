/* Bank tujuan pembelajaran (TP) awal. Kunci: '<tingkat>-<semester>'. Setiap TP dipisah '|'.
   Ini contoh umum; sekolah menyesuaikannya dengan ATP masing-masing lewat menu Mapel & TP. */
const BANK = {
'Pendidikan Agama dan Budi Pekerti': {
 '10-1':'memahami pokok-pokok ajaran agama yang dianutnya|menerapkan nilai kejujuran dan tanggung jawab dalam kehidupan sehari-hari|menjalankan ibadah secara tertib',
 '10-2':'menjelaskan makna ajaran agama dalam pergaulan remaja|menghargai perbedaan keyakinan di lingkungan sekitar|meneladani tokoh-tokoh dalam agamanya',
 '11-1':'menganalisis nilai ajaran agama dalam kehidupan bermasyarakat|menerapkan sikap saling menghormati dan toleransi|menunjukkan kepedulian terhadap sesama',
 '11-2':'mengaitkan ajaran agama dengan persoalan sosial masa kini|menghindari perilaku yang merugikan diri dan orang lain|meneladani perjuangan tokoh agama',
 '12-1':'mengevaluasi penerapan ajaran agama dalam kehidupan modern|mengembangkan sikap moderat dalam beragama|merencanakan masa depan berlandaskan nilai agama',
 '12-2':'merefleksikan peran agama dalam kehidupan berbangsa|menerapkan etika agama dalam keluarga dan masyarakat'},
'Pendidikan Pancasila': {
 '10-1':'menganalisis gagasan para pendiri bangsa tentang rumusan Pancasila|menerapkan nilai-nilai Pancasila dalam kehidupan sehari-hari|menjelaskan fungsi konstitusi dalam kehidupan bernegara',
 '10-2':'menganalisis keberagaman dalam bingkai Bhinneka Tunggal Ika|mempraktikkan gotong royong di lingkungan sekitar|menjelaskan makna keutuhan wilayah NKRI',
 '11-1':'menganalisis kedudukan Pancasila sebagai ideologi terbuka|mengkaji peluang dan tantangan penerapan nilai Pancasila|menganalisis produk perundang-undangan',
 '11-2':'menganalisis potensi konflik di tengah keberagaman dan solusinya|menjelaskan peran Indonesia dalam hubungan antarbangsa',
 '12-1':'menganalisis kasus pelanggaran hak dan pengingkaran kewajiban warga negara|mempraktikkan sikap demokratis berdasarkan UUD NRI Tahun 1945',
 '12-2':'merancang kegiatan yang memperkuat persatuan bangsa|mengevaluasi dinamika sistem pemerintahan di Indonesia'},
'Bahasa Indonesia': {
 '10-1':'menganalisis isi dan struktur teks laporan hasil observasi|menyusun teks anekdot yang mengandung kritik sosial|mengapresiasi hikayat dan cerpen',
 '10-2':'menyusun teks negosiasi secara logis dan santun|menulis teks biografi tokoh inspiratif|mengungkapkan gagasan dalam bentuk puisi',
 '11-1':'menyusun teks argumentasi dengan data pendukung|menganalisis unsur intrinsik dan ekstrinsik cerpen|menyajikan teks prosedur secara runtut',
 '11-2':'menulis karya ilmiah sederhana sesuai kaidah|menyampaikan resensi buku secara kritis|mementaskan atau menanggapi naskah drama',
 '12-1':'menyusun surat lamaran pekerjaan dengan bahasa yang tepat|menganalisis teks cerita sejarah dan novel|menulis teks editorial tentang isu aktual',
 '12-2':'menulis artikel opini berdasarkan fakta|menyusun kritik dan esai sastra'},
'Matematika': {
 '10-1':'menggunakan sifat-sifat eksponen dan logaritma|menyelesaikan masalah barisan dan deret|melakukan operasi vektor serta perbandingan trigonometri',
 '10-2':'menyelesaikan sistem persamaan dan pertidaksamaan linear|menganalisis fungsi kuadrat dan grafiknya|mengolah data statistika dan menentukan peluang kejadian majemuk',
 '11-1':'menentukan komposisi fungsi dan fungsi invers|menerapkan sifat-sifat lingkaran dan garis singgung|menghitung panjang busur dan luas juring',
 '11-2':'menganalisis hubungan dua variabel dengan diagram pencar dan regresi|menentukan korelasi antarvariabel|mengevaluasi laporan berbasis statistika',
 '12-1':'melakukan transformasi fungsi|memodelkan masalah dengan bunga majemuk dan anuitas|menyelesaikan masalah geometri ruang',
 '12-2':'menyelesaikan masalah peluang dan kombinatorika|memodelkan masalah nyata dengan fungsi yang sesuai'},
'Ilmu Pengetahuan Alam (Fisika, Kimia, Biologi)': {
 '10-1':'menerapkan pengukuran dan metode ilmiah|menjelaskan struktur atom dan sistem periodik unsur|menganalisis keanekaragaman hayati dan peran virus',
 '10-2':'menganalisis energi terbarukan dan pemanasan global|menerapkan hukum dasar kimia dalam persamaan reaksi|menganalisis komponen dan interaksi dalam ekosistem'},
'Ilmu Pengetahuan Sosial (Sosiologi, Ekonomi, Sejarah, Geografi)': {
 '10-1':'menjelaskan konsep dasar ilmu sosial dan ruang|menganalisis kelangkaan dan kebutuhan manusia|menerapkan cara berpikir sejarah',
 '10-2':'menganalisis pengaruh kerajaan Hindu-Buddha dan Islam di Indonesia|menjelaskan mekanisme pasar dan lembaga keuangan|menganalisis dinamika litosfer, atmosfer, dan hidrosfer'},
'Bahasa Inggris': {
 '10-1':'memahami gagasan utama dan informasi rinci teks deskriptif|menceritakan pengalaman dalam teks recount|berkomunikasi lisan tentang topik sehari-hari',
 '10-2':'memahami isi dan pesan teks naratif|menulis teks prosedur dan eksposisi sederhana|menyampaikan pendapat dalam diskusi',
 '11-1':'mengevaluasi informasi tersurat dan tersirat dalam teks eksposisi|menyampaikan argumen secara lisan|menulis teks eksplanasi',
 '11-2':'menganalisis teks naratif dan puisi berbahasa Inggris|menyusun teks persuasif|mempresentasikan gagasan dengan percaya diri',
 '12-1':'menyusun surat lamaran dan daftar riwayat hidup dalam bahasa Inggris|memahami teks diskusi dari berbagai sudut pandang',
 '12-2':'menulis esai argumentatif|mengomunikasikan gagasan secara lancar dan santun'},
'Pendidikan Jasmani, Olahraga, dan Kesehatan': {
 '10-1':'mempraktikkan keterampilan gerak permainan bola besar dan bola kecil|menerapkan latihan kebugaran jasmani|menunjukkan sikap sportif',
 '10-2':'mempraktikkan gerak atletik dan senam|menjelaskan pola hidup sehat dan bahaya zat adiktif|bekerja sama dalam aktivitas kelompok',
 '11-1':'menganalisis taktik dalam permainan olahraga|menyusun program latihan kebugaran|mengevaluasi keterampilan gerak spesifik',
 '11-2':'mempraktikkan aktivitas gerak berirama|menerapkan pertolongan pertama pada cedera|menunjukkan komitmen gaya hidup aktif',
 '12-1':'merancang strategi permainan olahraga|mengevaluasi tingkat kebugaran diri',
 '12-2':'merancang kegiatan olahraga untuk lingkungan sekitar|menerapkan gaya hidup sehat secara berkelanjutan'},
'Informatika': {
 '10-1':'menerapkan berpikir komputasional untuk memecahkan masalah|mengintegrasikan konten antaraplikasi perkantoran|menjelaskan cara kerja sistem komputer dan jaringan',
 '10-2':'mengolah dan menganalisis data|menulis program sederhana dengan bahasa pemrograman|menganalisis dampak sosial informatika',
 '11-1':'menerapkan strategi algoritmik standar|menganalisis struktur data dan efisiensi algoritma',
 '11-2':'mengembangkan program secara berkelompok|menjelaskan keamanan jaringan dan data',
 '12-1':'merancang basis data sederhana|mengembangkan aplikasi untuk masalah nyata',
 '12-2':'menguji dan menyempurnakan perangkat lunak|mengomunikasikan hasil proyek informatika'},
'Seni, Budaya, dan Prakarya': {
 '10-1':'mengenali unsur dan prinsip seni|berkarya dengan teknik dan bahan yang sesuai|mengapresiasi karya seni Nusantara',
 '10-2':'mengembangkan gagasan menjadi karya|membuat produk prakarya dari bahan di sekitar|mempresentasikan karya'},
'Sejarah': {
 '11-1':'menjelaskan masa penjajahan bangsa Barat di Indonesia|menganalisis perlawanan rakyat terhadap kolonialisme|mengolah sumber sejarah',
 '11-2':'menganalisis pergerakan kebangsaan Indonesia|menjelaskan masa pendudukan Jepang|menganalisis peristiwa Proklamasi Kemerdekaan',
 '12-1':'menganalisis upaya mempertahankan kemerdekaan|menjelaskan masa Demokrasi Liberal dan Demokrasi Terpimpin',
 '12-2':'menganalisis masa Orde Baru dan Reformasi|menyajikan penelitian sejarah sederhana'},
'Seni dan Budaya': {
 '11-1':'mengeksplorasi unsur seni dalam berkarya|menganalisis karya seni dari berbagai daerah',
 '11-2':'mengembangkan karya berdasarkan pengalaman sehari-hari|memberi tanggapan kritis terhadap karya seni',
 '12-1':'merancang karya seni dengan konsep yang jelas|memilih teknik dan media secara tepat',
 '12-2':'menyelenggarakan pameran atau pergelaran karya|mengevaluasi karya sendiri dan orang lain'},
'Matematika Tingkat Lanjut': {
 '11-1':'melakukan operasi bilangan kompleks|menerapkan operasi polinomial dan teorema faktor','11-2':'menggunakan matriks untuk transformasi geometri|menerapkan identitas trigonometri',
 '12-1':'menentukan limit dan turunan fungsi|menggunakan turunan untuk masalah optimasi','12-2':'menentukan integral fungsi dan penerapannya|menganalisis distribusi peluang binomial dan normal'},
'Fisika': {
 '11-1':'menganalisis gerak dengan vektor dan kinematika|menerapkan hukum Newton serta usaha dan energi','11-2':'menerapkan konsep momentum dan fluida|menganalisis gelombang, bunyi, dan termodinamika',
 '12-1':'menganalisis rangkaian listrik dan medan magnet|menjelaskan induksi elektromagnetik','12-2':'menjelaskan gejala kuantum dan relativitas|menganalisis fisika inti dan pemanfaatannya'},
'Kimia': {
 '11-1':'menjelaskan ikatan kimia dan bentuk molekul|menghitung stoikiometri dan energetika reaksi','11-2':'menganalisis laju reaksi dan kesetimbangan|menerapkan konsep asam basa',
 '12-1':'menerapkan sifat koligatif larutan|menganalisis reaksi redoks dan sel elektrokimia','12-2':'mengidentifikasi senyawa karbon dan turunannya|menjelaskan makromolekul dan pemanfaatannya'},
'Biologi': {
 '11-1':'mengaitkan struktur sel dengan fungsinya|menjelaskan transpor membran dan pembelahan sel','11-2':'menganalisis sistem organ manusia|mengaitkan gangguan fungsi organ dengan pola hidup',
 '12-1':'menjelaskan metabolisme dan materi genetik|menganalisis pola pewarisan sifat','12-2':'menjelaskan teori evolusi|menganalisis pertumbuhan makhluk hidup dan bioteknologi'},
'Geografi': {
 '11-1':'menganalisis posisi strategis Indonesia|menjelaskan persebaran flora dan fauna','11-2':'menganalisis dinamika kependudukan|menganalisis pengelolaan lingkungan dan mitigasi bencana',
 '12-1':'menjelaskan konsep wilayah dan tata ruang|menganalisis interaksi desa dan kota','12-2':'menganalisis kerja sama antarnegara|menggunakan penginderaan jauh dan SIG untuk kajian wilayah'},
'Sejarah Tingkat Lanjut': {
 '11-1':'menganalisis peradaban awal dunia|menjelaskan kerajaan besar di Nusantara','11-2':'menganalisis revolusi besar dunia dan pengaruhnya|mengevaluasi sumber sejarah',
 '12-1':'menganalisis Perang Dunia dan Perang Dingin|mengaitkan peristiwa dunia dengan Indonesia','12-2':'menganalisis perkembangan dunia kontemporer|menyusun karya tulis sejarah'},
'Sosiologi': {
 '11-1':'menganalisis kelompok sosial dan permasalahannya|menjelaskan dampak perbedaan sosial','11-2':'menganalisis konflik sosial dan penyelesaiannya|merancang upaya membangun harmoni sosial',
 '12-1':'menganalisis perubahan sosial dan globalisasi|mengkaji dampak teknologi digital pada masyarakat','12-2':'merancang pemberdayaan komunitas|melakukan penelitian sosial sederhana'},
'Ekonomi': {
 '11-1':'menganalisis pendapatan nasional dan pertumbuhan ekonomi|menjelaskan ketenagakerjaan dan inflasi','11-2':'menganalisis kebijakan moneter dan fiskal|menjelaskan APBN, APBD, dan perpajakan',
 '12-1':'menyusun siklus akuntansi perusahaan jasa|menganalisis perdagangan internasional','12-2':'menyusun laporan keuangan perusahaan dagang|menjelaskan ekonomi digital dan badan usaha'},
'Bahasa Indonesia Tingkat Lanjut': {
 '11-1':'menganalisis teks sastra dari berbagai zaman|menulis cerpen dengan sudut pandang yang kuat','11-2':'mengkaji ragam bahasa dalam masyarakat|menulis esai sastra',
 '12-1':'mengalihwahanakan karya sastra|menyusun kritik sastra','12-2':'menyunting tulisan sesuai kaidah|menerbitkan kumpulan karya'},
'Bahasa Inggris Tingkat Lanjut': {
 '11-1':'menganalisis teks sastra berbahasa Inggris|menulis esai analitis','11-2':'berdebat dalam bahasa Inggris dengan argumen yang runtut|mengevaluasi teks media',
 '12-1':'menulis makalah akademik sederhana|menafsirkan teks autentik yang kompleks','12-2':'mempresentasikan hasil kajian|menulis karya kreatif berbahasa Inggris'},
'Antropologi': {
 '11-1':'menjelaskan konsep kebudayaan dan masyarakat|menganalisis keberagaman budaya Indonesia','11-2':'melakukan pengamatan etnografi sederhana|menganalisis bahasa dan tradisi lisan',
 '12-1':'menganalisis perubahan budaya|mengkaji pengaruh globalisasi terhadap budaya lokal','12-2':'menyusun laporan etnografi|merancang upaya pelestarian budaya'},
'Koding dan Kecerdasan Artifisial': {
 '10-1':'menerapkan berpikir komputasional dan algoritma|menulis program dasar','10-2':'menjelaskan cara kerja kecerdasan artifisial|menggunakan kecerdasan artifisial secara etis',
 '11-1':'mengolah data untuk melatih model sederhana|mengembangkan program terstruktur','11-2':'merancang solusi berbasis kecerdasan artifisial|mengevaluasi bias dan dampaknya',
 '12-1':'mengembangkan proyek perangkat lunak|menguji model kecerdasan artifisial','12-2':'menyempurnakan proyek berdasarkan umpan balik|mempresentasikan solusi digital'},
'Prakarya dan Kewirausahaan': {
 '11-1':'menganalisis peluang usaha di lingkungan sekitar|merancang produk sesuai kebutuhan pasar','11-2':'memproduksi karya dengan prosedur yang tepat|menghitung biaya produksi dan harga jual',
 '12-1':'mengembangkan produk berdasarkan evaluasi|menyusun rencana usaha','12-2':'memasarkan produk secara langsung dan digital|mengevaluasi hasil usaha'},
'Bahasa Sunda': {
 '10-1':'memahami isi biantara dan paguneman dalam basa Sunda|menggunakan undak-usuk basa dengan tepat','10-2':'mengapresiasi carita pondok Sunda|menulis pengalaman pribadi dalam basa Sunda',
 '11-1':'menganalisis isi warta dan bahasan berbahasa Sunda|menyampaikan pendapat dengan basa lemes','11-2':'mengapresiasi wawacan dan sajak Sunda|menulis rumpaka atau sajak sederhana',
 '12-1':'menganalisis novel dan drama Sunda|menulis artikel berbahasa Sunda','12-2':'mementaskan karya sastra Sunda|mengaitkan kearifan lokal Sunda dengan kehidupan sehari-hari'},
'Muatan Lokal': {
 '10-1':'mengenal kekayaan budaya daerah|menggunakan bahasa atau keterampilan daerah','10-2':'mengapresiasi karya dan tradisi daerah|menerapkan kearifan lokal',
 '11-1':'menganalisis nilai kearifan lokal|mempraktikkan keterampilan daerah','11-2':'mengembangkan karya berbasis budaya daerah|mendokumentasikan tradisi daerah',
 '12-1':'mengevaluasi potensi daerah|merancang kegiatan pelestarian budaya','12-2':'mempresentasikan karya budaya daerah|menerapkan kearifan lokal dalam kehidupan'}
};
for (const b of ['Arab','Jepang','Jerman','Korea','Mandarin','Prancis']) BANK['Bahasa '+b] = {
 '11-1':`memperkenalkan diri dan keluarga dalam bahasa ${b}|memahami teks pendek sehari-hari`,'11-2':'menceritakan kegiatan sehari-hari secara lisan|menulis kalimat sederhana dengan kosakata yang tepat',
 '12-1':`memahami informasi dalam teks berbahasa ${b}|melakukan percakapan di tempat umum`,'12-2':'menulis paragraf tentang pengalaman pribadi|mempresentasikan budaya negara penutur'};

const WAJIB = {
 10:['Pendidikan Agama dan Budi Pekerti','Pendidikan Pancasila','Bahasa Indonesia','Matematika','Ilmu Pengetahuan Alam (Fisika, Kimia, Biologi)','Ilmu Pengetahuan Sosial (Sosiologi, Ekonomi, Sejarah, Geografi)','Bahasa Inggris','Pendidikan Jasmani, Olahraga, dan Kesehatan','Informatika','Seni, Budaya, dan Prakarya'],
 11:['Pendidikan Agama dan Budi Pekerti','Pendidikan Pancasila','Bahasa Indonesia','Matematika','Bahasa Inggris','Pendidikan Jasmani, Olahraga, dan Kesehatan','Sejarah','Seni dan Budaya']};
WAJIB[12] = WAJIB[11];
const PILIHAN = ['Matematika Tingkat Lanjut','Fisika','Kimia','Biologi','Geografi','Sejarah Tingkat Lanjut','Sosiologi','Ekonomi','Bahasa Indonesia Tingkat Lanjut','Bahasa Inggris Tingkat Lanjut','Bahasa Arab','Bahasa Jepang','Bahasa Jerman','Bahasa Korea','Bahasa Mandarin','Bahasa Prancis','Antropologi','Informatika','Koding dan Kecerdasan Artifisial','Prakarya dan Kewirausahaan'];
const BUKA_AWAL = ['Matematika Tingkat Lanjut','Fisika','Kimia','Biologi','Geografi','Sosiologi','Ekonomi','Bahasa Arab'];
const AGAMA = ['Islam','Kristen','Katolik','Hindu','Buddha','Khonghucu','Kepercayaan'];
const namaAgama = a => !a ? 'Pendidikan Agama dan Budi Pekerti' : a==='Kepercayaan' ? 'Pendidikan Kepercayaan terhadap Tuhan Yang Maha Esa dan Budi Pekerti' : `Pendidikan Agama ${a} dan Budi Pekerti`;
/* 8 dimensi profil lulusan: nama, bukti, latihan */
const DIMENSI = [
 ['keimanan dan ketakwaan terhadap Tuhan Yang Maha Esa','menjalankan ajaran agama dan bersikap jujur','membiasakan refleksi diri dan sikap syukur'],
 ['kewargaan','menaati kesepakatan bersama dan peduli pada lingkungan sekitar','berperan aktif dalam kegiatan bersama'],
 ['penalaran kritis','menganalisis informasi dan mengemukakan alasan yang logis','menganalisis informasi dari berbagai sumber'],
 ['kreativitas','menemukan dan mengembangkan alternatif solusi','mengembangkan gagasan baru'],
 ['kolaborasi','bekerja sama dan berbagi peran dengan teman','berbagi peran secara seimbang dalam kelompok'],
 ['kemandirian','menyelesaikan tugas tepat waktu dengan inisiatif sendiri','mengatur waktu dan menyelesaikan tugas secara mandiri'],
 ['kesehatan','menjaga kebugaran dan kebersihan diri','membiasakan pola hidup bersih dan sehat'],
 ['komunikasi','menyampaikan gagasan secara jelas dan santun','mengomunikasikan gagasan']];
const ROMAWI = {10:'X',11:'XI',12:'XII'}, EJA = {10:'sepuluh',11:'sebelas',12:'dua belas'};
const tpAwal = (nama,t,s) => ((BANK[nama]||{})[`${t}-${s}`]||'').split('|').filter(Boolean);
