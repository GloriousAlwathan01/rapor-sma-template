/* Pengaturan bawaan sekolah. Ubah di sini supaya isian awalnya langsung cocok, atau biarkan kosong dan isi lewat menu Data sekolah. */
const NAMA_APP = 'Rapor SMA';
const SEKOLAH_INI = {nama:'',npsn:'',alamat:'',desa:'',kec:'',kota:'',prov:''};
/* Kepala sekolah, urut dari yang terbaru. mulai: 'tahun ajaran-semester', misalnya '2026/2027-1'. '' berarti sejak awal */
const PIMPINAN0 = () => [{nama:'',nip:'',mulai:''}];
const EKSKUL0 = ['Pramuka','PMR','Paskibra','OSIS','Futsal','Bola Basket','Bola Voli','Pencak Silat','Rohis','Seni Tari','Karya Ilmiah Remaja'];
/* Muatan lokal yang otomatis ada di kelas baru, misalnya 'Bahasa Sunda' atau 'Bahasa Jawa' */
const MULOK0 = 'Muatan Lokal';
