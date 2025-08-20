    </div>
    <!-- End Main Content -->

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>الكاشف نت</h5>
                    <p>موقع متخصص في تقديم محتوى متنوع من أفلام، أغاني، برامج، تطبيقات، إسلاميات، ألعاب ومقالات.</p>
                </div>
                <div class="col-md-4">
                    <h5>روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo BASE_URL; ?>" class="text-white">الرئيسية</a></li>
                        <li><a href="<?php echo BASE_URL; ?>category.php?type=1" class="text-white">أفلام</a></li>
                        <li><a href="<?php echo BASE_URL; ?>category.php?type=3" class="text-white">برامج كمبيوتر</a></li>
                        <li><a href="<?php echo BASE_URL; ?>category.php?type=6" class="text-white">ألعاب</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact.php" class="text-white">اتصل بنا</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>تواصل معنا</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-envelope me-2"></i> info@alkashef.net</li>
                        <li><i class="fas fa-phone me-2"></i> +123456789</li>
                        <li class="mt-3">
                            <a href="#" class="text-white me-2"><i class="fab fa-facebook fa-lg"></i></a>
                            <a href="#" class="text-white me-2"><i class="fab fa-twitter fa-lg"></i></a>
                            <a href="#" class="text-white me-2"><i class="fab fa-instagram fa-lg"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-youtube fa-lg"></i></a>
                        </li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> الكاشف نت. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Global Variables -->
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
    <!-- Custom JS -->
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <?php if (isset($extra_js)) echo $extra_js; ?>
    </body>

    </html>