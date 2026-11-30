<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Mi Clínica - Inicio</title>
        <link rel="stylesheet" href="assets/css/index.css" />
    </head>
<body>
    <header>
        <div class="logo">Clínica Médica</div>
        <nav>
            <ul>
                <li><a href="index.php">Inicio</a></li>
                <li><a href="#about">Sobre Nosotros</a></li>
                <li><a href="#services">Servicios</a></li>
                <li><a href="#contact">Contacto</a></li>
                <li><a href="views/login.php">Iniciar Sesión</a></li>
                <li><a href="views/registro.php">Registrarse</a></li>
            </ul>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-content">
<img src="https://images.unsplash.com/photo-1505751172876-fa1923c5c528?auto=format&fit=crop&w=1350&q=80" alt="Clínica Médica" class="hero-image" />
            <h1>Cuidando tu salud con dedicación y profesionalismo</h1>
            <p>En nuestra clínica, ofrecemos atención personalizada con tecnología avanzada y un equipo médico experimentado.</p>
        </div>
    </section>

    <section id="about" class="about">
        <h2>Sobre Nosotros</h2>
        <p>Somos una clínica comprometida con la salud y bienestar de nuestros pacientes. Nuestra historia se basa en la atención personalizada, el uso de tecnología de punta y la experiencia médica para brindar el mejor servicio.</p>
    </section>

    <section id="services" class="services">
        <h2>Servicios</h2>
        <div class="service-list">
            <div class="service-item">
                <div class="service-icon">🩺</div>
                <div class="service-title">Consultas Generales</div>
                <div class="service-desc">Atención médica integral para toda la familia.</div>
            </div>
            <div class="service-item">
                <div class="service-icon">🧪</div>
                <div class="service-title">Diagnósticos</div>
                <div class="service-desc">Pruebas y análisis para un diagnóstico preciso.</div>
            </div>
            <div class="service-item">
                <div class="service-icon">💊</div>
                <div class="service-title">Tratamientos</div>
                <div class="service-desc">Planes de tratamiento personalizados y efectivos.</div>
            </div>
        </div>
    </section>

    <section id="contact" class="contact">
        <h2>Contacto</h2>
        <div class="contact-info">
            <p>Dirección: Calle Salud 123, Ciudad</p>
            <p>Teléfono: +1 234 567 890</p>
            <p>Email: contacto@clinica.com</p>
        </div>
        <form class="contact-form" action="#" method="post">
            <input type="text" name="nombre" placeholder="Nombre" required />
            <input type="email" name="correo" placeholder="Correo electrónico" required />
            <textarea name="mensaje" rows="4" placeholder="Mensaje" required></textarea>
            <button type="submit">Enviar</button>
        </form>
    </section>

    <footer>
        <p>© 2024 Clínica Médica. Todos los derechos reservados.</p>
        <div class="social-icons">
            <a href="#" aria-label="Facebook">📘</a>
            <a href="#" aria-label="Twitter">🐦</a>
            <a href="#" aria-label="Instagram">📸</a>
        </div>
        <p><a href="#">Términos y Privacidad</a></p>
    </footer>
    <?php include 'chat_widget.php'; ?>
</body>
</html>

