
<body class="bg-gray-50">
<section id="home" class="hero relative">
    <div class="hero-container">
        <div class="hero-text">
            <h1>Rij veilig met Greenshift</h1>
            <p>Zelfverzekerd de weg op met persoonlijke begeleiding en ervaren instructeurs.</p>
            <a href="#packages" class="cta-btn">Bekijk pakketten</a>
        </div>
        <img src="image/home.png" alt="Homepage banner" class="hero-img">
    </div>
</section>

<!-- STATISTIEKEN -->
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-box">
            <div class="text-3xl font-bold">95%</div>
            <div class="text-sm text-gray-400">Succesratio</div>
        </div>
        <div class="stat-box">
            <div class="text-3xl font-bold">100+</div>
            <div class="text-sm text-gray-400">Leerlingen geslaagd</div>
        </div>
        <div class="stat-box">
            <div class="text-3xl font-bold">2000+</div>
            <div class="text-sm text-gray-400">Lessen gegeven</div>
        </div>
        <div class="stat-box">
            <div class="text-3xl font-bold">5+</div>
            <div class="text-sm text-gray-400">Jaar ervaring</div>
        </div>
    </div>
</section>

<!-- OVER ONS -->
<section id="about" class="about-section">
    <div class="about-container">
        <img src="image/rij.png" alt="Over ons" class="about-img">
        <div>
            <h2>Waarom Greenshift?</h2>
            <p>
                Bij Greenshift draait rijles niet alleen om leren schakelen en sturen, maar om vertrouwen, veiligheid en groei.
                Onze instructeurs zijn geduldig en ervaren, en helpen jou om met zelfvertrouwen de weg op te gaan.
            </p>
            <a href="?page=over_ons" class="cta-btn">Ontdek meer over ons</a>
        </div>
    </div>
</section>

<!-- PAKKETTEN -->
<!-- PAKKETTEN -->
<section id="packages" class="packages-section">
    <h2 class="text-3xl font-bold text-center">Onze Rijles Pakketten</h2>
    <p class="text-center mt-2 mb-10">Kies een pakket dat bij jou past</p>

    <div class="packages-grid">
        <div class="package-box">
            <h3>Starter</h3>
            <p>10 lessen om de basis goed onder de knie te krijgen.</p>
            <div class="price">€400</div>
            <a href="?page=betalen&pakket=1" class="btn">Boek nu</a>
        </div>

        <div class="package-box highlight">
            <h3>Compleet</h3>
            <p>20 lessen inclusief voorbereiding op het praktijkexamen.</p>
            <div class="price">€750</div>
            <a href="?page=betalen&pakket=2" class="btn">Boek nu</a>
        </div>

        <div class="package-box">
            <h3>Intensief</h3>
            <p>30 lessen voor wie snel en intensief wil leren rijden.</p>
            <div class="price">€1100</div>
            <a href="?page=betalen&pakket=3" class="btn">Boek nu</a>
        </div>
    </div>
</section>

<section id="instructeurs" style="text-align: center; padding: 60px 0;">
    <a href="?page=rijinstructeurs_lijst" class="cta-btn1">
        Bekijk alle rijinstructeurs
    </a>

    <div class="instructeurs-lijst"">
        <?php include 'inc/rijinstructeurs_lijst.inc.php'; ?>
    </div>
</section>
<!-- FOOTER -->
<footer id="about" class="footer">
    <div class="footer-container">
        <!-- Over ons -->
        <div class="footer-col">
            <h3>Greenshift Rijschool</h3>
            <p>
                Wij helpen jou veilig en zelfverzekerd de weg op.
                Met ervaren instructeurs en persoonlijke begeleiding zorgen we dat je met vertrouwen je rijbewijs haalt.
            </p>
        </div>

        <!-- Snelle links -->
        <div class="footer-col">
            <h4>Snelle links</h4>
            <ul>
                <li><a href="#home">Home</a></li>
                <li><a href="?page=over_ons">Over ons</a></li>
                <li><a href="#packages">Pakketten</a></li>
                <li><a href="?page=login">Login / Registreren</a></li>
            </ul>
        </div>

        <!-- Contact -->
        <div class="footer-col">
            <h4>Contact</h4>
            <p>Email: info@greenshift.nl</p>
            <p>Tel: +31 6 12345678</p>
            <p>Adres: Rijschoolstraat 12, Arnhem</p>
        </div>
    </div>

    <div class="footer-bottom">
        © 2025 Greenshift Rijschool. Alle rechten voorbehouden.
    </div>
</footer>

</body>
</html>