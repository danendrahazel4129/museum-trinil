<?php
// data/koleksi.php - data koleksi Museum Trinil Ngawi (dipakai katalog.php untuk daftar dan detail)
// Kolom 'tahun', 'deskripsi', dan 'video' bersifat opsional; koleksi tanpa kolom tersebut
// menampilkan pemberitahuan "belum tersedia" pada halaman detail.
return [
    1 => [
        'nama'      => 'Stegodon',
        'gambar'    => 'aset gambar/images (3).jpg',
        'alt'       => 'Koleksi Gajah',
        'unggulan'  => true,
        'tahun'     => 'Pleistosen Tengah',
        'deskripsi' => 'Stegodon merupakan salah satu fauna purba yang pernah hidup di wilayah Indonesia pada masa prasejarah, khususnya pada zaman Pleistosen. Hewan ini termasuk kelompok belalai purba yang memiliki tubuh besar, gading panjang, dan ciri khas berupa geraham dengan permukaan berlekuk. Keberadaan fosil Stegodon di Museum Trinil menjadi bukti penting bahwa wilayah Ngawi, Jawa Timur, pernah menjadi habitat bagi hewan-hewan berukuran besar pada masa lampau. Fosil tersebut juga memberikan gambaran mengenai kondisi lingkungan, kehidupan fauna, serta perkembangan ekosistem purba di Indonesia. Melalui koleksi ini, pengunjung dapat mempelajari sejarah kehidupan fauna purba sekaligus memahami pentingnya pelestarian warisan paleontologi.',
        'video'     => 'Penjelasan mengenai karakteristik fisik dan habitat kerbau purba Trinil.',
    ],
    2 => [
        'nama'     => 'Panthera tigris trinilensis',
        'gambar'   => 'aset gambar/images.jpg',
        'alt'      => 'Koleksi Harimau',
        'unggulan' => false,
    ],
    3 => [
        'nama'     => 'Kepala Manusia Purba',
        'gambar'   => 'aset gambar/images (1).jpg',
        'alt'      => 'Kepala Manusia Purba',
        'unggulan' => false,
    ],
    4 => [
        'nama'     => 'Bentuk manusia purba',
        'gambar'   => 'aset gambar/images (2).jpg',
        'alt'      => 'Bentuk manusia purba',
        'unggulan' => false,
    ],
];
