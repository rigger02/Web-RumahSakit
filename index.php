<?php
// ============================================================
//  RS Medika Prima — Hospital Website
//  Built with PHP + HTML + CSS (no JS frameworks)
// ============================================================

// Handle contact form submission
$form_success = false;
$form_error   = false;
$form_data    = [];

if (isset($_POST['submit_contact'])) {
    $name    = isset($_POST['name'])    ? trim($_POST['name'])    : '';
    $email   = isset($_POST['email'])   ? trim($_POST['email'])   : '';
    $phone   = isset($_POST['phone'])   ? trim($_POST['phone'])   : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    if ($name && $email && $message) {
        // In production: send mail / save to DB here
        $form_success = true;
        $form_data = compact('name','email','phone','subject','message');
    } else {
        $form_error = true;
    }
}

// Handle appointment booking
$appt_success = false;
$appt_error   = false;

if (isset($_POST['submit_appointment'])) {
    $appt_name    = isset($_POST['appt_name'])    ? trim($_POST['appt_name'])    : '';
    $appt_date    = isset($_POST['appt_date'])    ? trim($_POST['appt_date'])    : '';
    $appt_doctor  = isset($_POST['appt_doctor'])  ? trim($_POST['appt_doctor'])  : '';
    $appt_dept    = isset($_POST['appt_dept'])    ? trim($_POST['appt_dept'])    : '';

    if ($appt_name && $appt_date && $appt_doctor) {
        $appt_success = true;
    } else {
        $appt_error = true;
    }
}

// Active page detection
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Doctors data
$doctors = [
    ['name' => 'Dr. Amelia Santoso', 'specialty' => 'Cardiologist',    'exp' => '15 Years', 'img' => 'https://i.pravatar.cc/200?img=47', 'schedule' => 'Mon – Fri'],
    ['name' => 'Dr. Budi Prakoso',   'specialty' => 'Neurologist',     'exp' => '12 Years', 'img' => 'https://i.pravatar.cc/200?img=53', 'schedule' => 'Tue – Sat'],
    ['name' => 'Dr. Clara Wijaya',   'specialty' => 'Pediatrician',    'exp' => '10 Years', 'img' => 'https://i.pravatar.cc/200?img=45', 'schedule' => 'Mon – Thu'],
    ['name' => 'Dr. Dian Kusuma',    'specialty' => 'Orthopedic Surgeon','exp' => '18 Years','img' => 'https://i.pravatar.cc/200?img=60','schedule' => 'Wed – Sun'],
];

// Services data
$services = [
    ['icon' => '🫀', 'title' => 'Cardiology',      'desc' => 'Advanced heart care with state-of-the-art diagnostic & intervention technology.'],
    ['icon' => '🧠', 'title' => 'Neurology',        'desc' => 'Expert diagnosis and treatment of brain, spine, and nervous system disorders.'],
    ['icon' => '👶', 'title' => 'Pediatrics',       'desc' => 'Compassionate healthcare for infants, children, and adolescents.'],
    ['icon' => '🦴', 'title' => 'Orthopedics',      'desc' => 'Comprehensive care for bones, joints, and musculoskeletal conditions.'],
    ['icon' => '🔬', 'title' => 'Laboratory',       'desc' => 'ISO-certified diagnostics lab with rapid turnaround and precision results.'],
    ['icon' => '🩻', 'title' => 'Radiology',        'desc' => '3T MRI, CT-Scan, and digital X-ray with AI-assisted image analysis.'],
];

// Stats
$stats = [
    ['number' => '25+',    'label' => 'Years of Excellence'],
    ['number' => '120+',   'label' => 'Specialist Doctors'],
    ['number' => '50,000+','label' => 'Patients Annually'],
    ['number' => '98%',    'label' => 'Patient Satisfaction'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RS Medika Prima — Where Healing Begins</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/index_style.css">
</head>
<body>

<!-- ============================================================
     TOPBAR
     ============================================================ -->
<div class="topbar">
  <div class="container">
    <div class="topbar-items">
      <span>📞 (021) 555-9000</span>
      <span>✉️ rsmediaprima@gmail.com</span>
    </div>
    <div class="topbar-items">
      <span>🕐 Emergency: 24 / 7</span>
      <span>📍 Jl. Kesehatan No. 1, Jakarta</span>
    </div>
  </div>
</div>

<!-- ============================================================
     NAVBAR
     ============================================================ -->
<nav class="navbar">
  <div class="container">
    <a href="?page=home" class="nav-logo">
      <div class="nav-logo-icon">🏥</div>
      <div class="nav-logo-text">
        <strong>RS Medika Prima<sup>+</sup></strong>
        <span>Excellence in Care</span>
      </div>
    </a>
    <div class="nav-links">
      <a href="?page=home"     class="<?= $page==='home'     ? 'active' : '' ?>">Home</a>
      <a href="?page=services" class="<?= $page==='services' ? 'active' : '' ?>">Services</a>
      <a href="?page=doctors"  class="<?= $page==='doctors'  ? 'active' : '' ?>">Doctors</a>
      <a href="?page=about"    class="<?= $page==='about'    ? 'active' : '' ?>">About</a>
      <a href="booking.php"  class="btn btn-primary">Book Appointment</a>
    </div>
  </div>
</nav>

<?php if ($page === 'home') : ?>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="hero">
  <div class="container">
    <div class="hero-content">
      <div class="hero-badge"><span class="badge-dot"></span> JCI Accredited Hospital — Jakarta</div>
      <h1>Your Health,<br>Our <em>Sacred</em><br>Commitment.</h1>
      <p class="hero-desc">World-class specialists, advanced technology, and compassionate care — all under one roof since 1999.</p>
      <div class="hero-actions">
        <a href="booking.php" class="btn btn-primary">📅 Book Appointment</a>
        <a href="?page=services" class="btn btn-outline">View Our Services →</a>
      </div>
    </div>

    
  </div>
</section>

<!-- ============================================================
     STATS
     ============================================================ -->
<div class="stats-banner">
  <div class="container">
    <div class="grid-4">
      <?php foreach ($stats as $s) : ?>
        <div class="stat-item">
          <div class="stat-number"><?= $s['number'] ?></div>
          <div class="stat-label"><?= $s['label'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ============================================================
     SERVICES PREVIEW
     ============================================================ -->
<section class="section services">
  <div class="container">
    <div class="text-center">
      <span class="section-tag">What We Offer</span>
      <h2 class="section-title">Comprehensive Medical Services</h2>
    </div>
    <p class="section-sub text-center">From routine check-ups to complex surgeries, RS Medika Prima+ delivers end-to-end healthcare you can trust.</p>
    <div class="grid-3">
      <?php foreach ($services as $svc) : ?>
        <div class="service-card fade-in">
          <div class="service-icon"><?= $svc['icon'] ?></div>
          <h3><?= $svc['title'] ?></h3>
          <p><?= $svc['desc'] ?></p>
          <a href="?page=services" class="service-link">Learn more →</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================================================
     DOCTORS PREVIEW
     ============================================================ -->
<section class="section doctors">
  <div class="container">
    <div class="text-center">
      <span class="section-tag">Our Team</span>
      <h2 class="section-title">Meet Our Specialists</h2>
    </div>
    <p class="section-sub text-center">Board-certified doctors with decades of combined experience dedicated to your wellbeing.</p>
    <div class="grid-4">
      <?php foreach ($doctors as $doc) : ?>
        <div class="doctor-card fade-in">
          <div class="doctor-img-wrap">
            <span class="doctor-badge">✔ Verified</span>
            <img src="<?= $doc['img'] ?>" alt="<?= htmlspecialchars($doc['name']) ?>">
          </div>
          <div class="doctor-body">
            <h3><?= htmlspecialchars($doc['name']) ?></h3>
            <div class="doctor-specialty"><?= $doc['specialty'] ?></div>
            <div class="doctor-meta">
              <span>🏅 <?= $doc['exp'] ?></span>
              <span>📅 <?= $doc['schedule'] ?></span>
            </div>
            <a href="?page=contact" class="btn btn-primary" style="font-size:.82rem;padding:.6rem 1.2rem;">Book Now</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================================================
     WHY US
     ============================================================ -->
<section class="why-us">
  <div class="container">
    <div class="text-center">
      <span class="section-tag">Why Choose Us</span>
      <h2 class="section-title" style="color:var(--white)">Trusted by Thousands,<br>Recommended by All</h2>
      <p class="section-sub">We combine cutting-edge medical technology with heartfelt human care.</p>
    </div>
    <div class="feature-grid">
      <?php
      $features = [
        ['🏆','JCI Accredited','Internationally certified for safety, quality, and patient-centered care standards.'],
        ['🔬','Latest Technology','3T MRI, robotic surgery, AI diagnostics — always investing in your outcomes.'],
        ['🌙','24/7 Emergency','Round-the-clock trauma and critical care, staffed by senior specialists at all hours.'],
        ['🌍','Multilingual Staff','English, Mandarin, Arabic, and more — healthcare without language barriers.'],
        ['💊','Integrated Pharmacy','In-house pharmacy with full formulary, same-day prescription fulfilment.'],
        ['📲','Digital Health Portal','Book, consult, track results, and receive follow-ups via our patient app.'],
      ];
      foreach ($features as $f) :
      ?>
        <div class="feature-item fade-in">
          <div class="feature-icon"><?= $f[0] ?></div>
          <h3><?= $f[1] ?></h3>
          <p><?= $f[2] ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php endif; // end home ?>


<?php if ($page === 'services') : ?>
<section class="section services" style="background:var(--white);padding-top:60px;">
  <div class="container">
    <div class="text-center" style="padding-top:2rem;">
      <span class="section-tag">Our Services</span>
      <h2 class="section-title">Full Spectrum of Care</h2>
      <p class="section-sub text-center">Every service designed around patient dignity, speed, and clinical excellence.</p>
    </div>
    <div class="grid-3">
      <?php foreach ($services as $svc) : ?>
        <div class="service-card fade-in">
          <div class="service-icon"><?= $svc['icon'] ?></div>
          <h3><?= $svc['title'] ?></h3>
          <p><?= $svc['desc'] ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<?php if ($page === 'doctors') : ?>
<section class="section doctors" style="padding-top:60px;">
  <div class="container">
    <div class="text-center" style="padding-top:2rem;">
      <span class="section-tag">Our Specialists</span>
      <h2 class="section-title">Exceptional Doctors,<br>Exceptional Outcomes</h2>
      <p class="section-sub text-center">Every physician on our roster is fellowship-trained and continuously peer-reviewed.</p>
    </div>
    <div class="grid-4">
      <?php foreach ($doctors as $doc) : ?>
        <div class="doctor-card fade-in">
          <div class="doctor-img-wrap">
            <span class="doctor-badge">✔ Verified</span>
            <img src="<?= $doc['img'] ?>" alt="<?= htmlspecialchars($doc['name']) ?>">
          </div>
          <div class="doctor-body">
            <h3><?= htmlspecialchars($doc['name']) ?></h3>
            <div class="doctor-specialty"><?= $doc['specialty'] ?></div>
            <div class="doctor-meta">
              <span>🏅 <?= $doc['exp'] ?></span>
              <span>📅 <?= $doc['schedule'] ?></span>
            </div>
            <a href="?page=contact" class="btn btn-primary" style="font-size:.82rem;padding:.6rem 1.2rem;">Book Now</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<?php if ($page === 'about') : ?>
<section class="section" style="padding-top:60px;">
  <div class="container">
    <div style="padding-top:2rem;max-width:760px;margin:0 auto;text-align:center;">
      <span class="section-tag">Our Story</span>
      <h2 class="section-title">25 Years of Healing,<br>Thousands of Lives Changed</h2>
      <p style="margin:1.5rem 0 2rem;font-size:1rem;line-height:1.85;">
        Founded in 1999 by a coalition of senior physicians, RS Medika Prima+ began as a 50-bed community hospital in South Jakarta. 
        Today we operate a 400-bed tertiary referral centre, home to more than 120 specialists, state-of-the-art surgical theatres, 
        and a 24-hour emergency department serving over 50,000 patients annually.
      </p>
      <p style="margin-bottom:2rem;font-size:1rem;line-height:1.85;">
        Our accreditation from the Joint Commission International (JCI) — renewed consistently since 2008 — reflects our unwavering 
        commitment to global standards in patient safety, infection control, and clinical governance.
      </p>
      <a href="booking.php" class="btn btn-primary">Get in Touch →</a>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- ============================================================
     FOOTER (always shown)
     ============================================================ -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a href="?page=home" class="nav-logo footer-logo">
          <div class="nav-logo-icon">🏥</div>
          <div class="nav-logo-text">
            <strong>RS Medika Prima<sup>+</sup></strong>
            <span>Excellence in Care</span>
          </div>
        </a>
        <p class="footer-about">Providing world-class healthcare to the people of Jakarta and beyond since 1999.</p>
        <div class="footer-socials">
          <a href="#" class="social-btn">f</a>
          <a href="#" class="social-btn">in</a>
          <a href="#" class="social-btn">ig</a>
          <a href="#" class="social-btn">yt</a>
        </div>
      </div>
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="?page=home">Home</a></li>
          <li><a href="?page=about">About Us</a></li>
          <li><a href="?page=services">Services</a></li>
          <li><a href="?page=doctors">Our Doctors</a></li>
          <li><a href="?page=contact">Contact</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Departments</h4>
        <ul>
          <li><a href="?page=services">Cardiology</a></li>
          <li><a href="?page=services">Neurology</a></li>
          <li><a href="?page=services">Pediatrics</a></li>
          <li><a href="?page=services">Orthopedics</a></li>
          <li><a href="?page=services">Radiology</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="#">📞 (021) 555-9000</a></li>
          <li><a href="#">✉️ rsmediaprima@gmail.com</a></li>
          <li><a href="#">📍 Jl. Kesehatan No. 1, Jakarta</a></li>
          <li><a href="#">🚨 Emergency: 119</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> RS Medika Prima+. All rights reserved.</span>
      <span>Built with PHP &amp; CSS &nbsp;·&nbsp; <a href="#">Privacy Policy</a> &nbsp;·&nbsp; <a href="#">Terms of Service</a></span>
    </div>
  </div>
</footer>

</body>
</html>