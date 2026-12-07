<?php
// sejarah.php - Sejarah Koleksi (tanpa sidebar: video di kiri, penjelasan di kanan)
$judul_halaman = "Sejarah Koleksi";
$pakai_sidebar = false;

// Video sejarah asal usul koleksi: isi salah satu.
//   $video_file    -> berkas MP4 lokal, mis. "video/sejarah-koleksi.mp4" (letakkan di folder video/)
//   $video_youtube -> ID video YouTube, mis. "4Vvv0F3yMtI"
$video_file    = "";
$video_youtube = "";

include "layout/header.php";
?>
                <section class="information sejarah-video" aria-labelledby="judul-sejarah">
                    <figure class="video-box">
<?php if ($video_youtube !== ""): ?>
                        <div class="video-frame">
                            <iframe src="https://www.youtube.com/embed/<?= htmlspecialchars($video_youtube) ?>" title="Video sejarah asal usul koleksi Museum Trinil" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                        </div>
<?php elseif ($video_file !== ""): ?>
                        <div class="video-frame">
                            <video controls preload="metadata">
                                <source src="<?= htmlspecialchars($video_file) ?>" type="video/mp4">
                                Peramban Anda tidak mendukung pemutar video.
                            </video>
                        </div>
<?php else: ?>
                        <div class="video-frame video-kosong">
                            <span class="video-label">Video sejarah asal usul koleksi segera tersedia</span>
                        </div>
<?php endif; ?>
                                            </figure>
                    <div class="sejarah-teks">
                        <h2 id="judul-sejarah">Sejarah Asal Usul Koleksi</h2>
                        <p>Koleksi Museum Trinil berasal dari temuan fosil di Situs Trinil, Ngawi, di tepi Sungai Bengawan Solo. Situs ini dikenal sejak penemuan fosil manusia purba oleh Eugène Dubois pada tahun 1891.</p>
                        <p>Tonton video di sebelah kiri untuk mengetahui bagaimana koleksi-koleksi tersebut ditemukan dan dikumpulkan hingga dipamerkan di museum.</p>
                        <a href="katalog.php" class="btn btn-download">Lihat Katalog Koleksi</a>
                    </div>
                </section>
<?php
include "layout/jam_buka.php";
include "layout/footer.php";
