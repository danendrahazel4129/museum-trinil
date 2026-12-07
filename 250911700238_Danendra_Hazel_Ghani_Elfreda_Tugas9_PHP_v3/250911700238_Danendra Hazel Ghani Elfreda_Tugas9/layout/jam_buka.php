<?php
// layout/jam_buka.php - blok jadwal buka museum (dipakai Beranda dan Sejarah Koleksi)
// Format: [nomor hari (0 = Minggu), nama hari, jam buka]
$jadwal = [
    [1, "Senin",  "Tutup"],
    [2, "Selasa", "08.00–16.00"],
    [3, "Rabu",   "08.00–16.00"],
    [4, "Kamis",  "08.00–16.00"],
    [5, "Jumat",  "08.00–16.00"],
    [6, "Sabtu",  "08.00–16.00"],
    [0, "Minggu", "08.00–16.00"],
];
?>
                <section class="information jam-buka" aria-labelledby="judul-jam">
                    <div class="jam-teks">
                        <h2 id="judul-jam">Jam Buka Museum Trinil</h2>
                        <table class="jadwal">
                            <caption class="sr-only">Jadwal buka per hari</caption>
                            <tbody>
<?php foreach ($jadwal as $hari): ?>
                                <tr data-hari="<?= $hari[0] ?>"<?= $hari[2] === "Tutup" ? ' class="tutup"' : '' ?>><th scope="row"><?= $hari[1] ?></th><td><?= $hari[2] ?></td></tr>
<?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <figure>
                        <img src="https://museum.kemenbud.go.id/storage/assets/images/museums/239/2023-02-20_8448.jpg" alt="Foto Museum Trinil Ngawi">
                    </figure>
                </section>
                <script>
                    // Tandai baris hari ini pada jadwal buka
                    (function () {
                        var baris = document.querySelector('.jadwal tr[data-hari="' + new Date().getDay() + '"]');
                        if (baris) { baris.classList.add('hari-ini'); baris.setAttribute('aria-current', 'date'); }
                    })();
                </script>
