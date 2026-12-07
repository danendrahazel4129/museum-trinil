<?php
// layout/footer.php - footer dan penutup tag; dipakai semua halaman.
// Pada halaman bersidebar, footer berada di luar <main> agar membentang di bawah sidebar dan konten.
?>
<?php if ($pakai_sidebar): ?>
            </main>
<?php endif; ?>
            <footer>
                <p>&copy; <?= date("Y") ?> Museum Trinil Ngawi</p>
                <p>Website by Danendra Hazel Ghani Elfreda</p>
                <p>NIM:250911700238</p>
            </footer>
<?php if (!$pakai_sidebar): ?>
            </main>
<?php endif; ?>
        </div>
    </body>
</html>
