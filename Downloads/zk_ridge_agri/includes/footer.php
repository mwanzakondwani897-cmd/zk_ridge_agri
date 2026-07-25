<footer id="contact">
    <div class="footer-content">
        <div class="footer-col">
            <h4>ZK Ridge Agri & Resource Consultants</h4>
            <p>Integrated Solutions for Sustainable Growth</p>
            <p style="margin-top: 20px;"><strong>Leadership:</strong><br>Zembani Sanga Kacholola<br>Founder & Principal Agronomist</p>
        </div>
        <div class="footer-col">
            <h4>Quick Links</h4>
            <a href="<?php echo $base_url; ?>index.php">Home</a>
            <a href="<?php echo $base_url; ?>pages/about.php">About Us</a>
            <a href="<?php echo $base_url; ?>pages/services.php">Services</a>
        </div>
        <div class="footer-col">
            <h4>Contact Info</h4>
            <p>📍 Farm 87A/A/1/D/1/A, Great East Road,<br>Silverest, Lusaka, Zambia</p>
            <p>📞 +260 773 917 977</p>
            <p>📞 +260 760 478 591</p>
            <p>✉️ kachololazembani@gmail.com</p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> ZK Ridge Agri & Resource Consultants Limited. All rights reserved.</p>
    </div>
</footer>

<script>
    // Add smooth scrolling to anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
</script>
</body>
</html>
