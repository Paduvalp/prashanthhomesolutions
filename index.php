<?php
$pageTitle = 'Prashanth Home Solutions | Interiors, Renovation &amp; Home Services';
$pageDescription = 'Interiors, electrical, plumbing, painting, CCTV, UPS, tiles, waterproofing and complete home renovation. Quality is our 1st priority.';
$activePage = 'home';
$extraCss = ['home.css'];
include __DIR__ . '/includes/header.php';
?>

<!-- HERO: photo background + quote form -->
<section class="hero2"><div class="container">
  <div>
    <span class="eyebrow">Build your dream home</span>
    <h1>Home Interiors &amp; Renovations, <span>Done Right.</span></h1>
    <p class="lead">No project is too small for us. From electrical and plumbing to interiors, tiles and complete renovation — guaranteed fast &amp; reliable services from one trusted team.</p>
    <div class="chips"><span>🛋️ Interiors</span><span>🏠 Renovation</span><span>🛋️ Kitchen Remodeling</span><span>🚰 Bathroom Remodeling</span></div>
    <div class="actions">
      <a class="btn btn-primary" href="contact.php">Get Free Quote</a>
      <a class="btn btn-outline" href="gallery.php">View Our Work</a>
    </div>
  </div>
  <form class="quote" id="enquiry" action="send-mail.php" method="post">
    <h3 id="quote">Get A Free Quote</h3>
    <p class="sub">Tell us what you need — we'll call you back.</p>
    <input name="name" required placeholder="Your name">
    <input name="phone" type="tel" required placeholder="Phone number">
    <select name="service">
      <option>Scope of work</option>
      <option>Interior Works</option><option>Home / Flat Renovation</option><option>Kitchen Renovation</option>
      <option>Bathroom Renovation</option><option>Electrical Works</option><option>Plumbing Works</option>
      <option>Painting Works</option><option>Tiles Work</option><option>False Ceiling</option>
      <option>Water Proofing</option><option>CCTV Installation</option><option>UPS / Inverter / Battery</option>
      <option>Other</option>
    </select>
    <textarea name="message" placeholder="Brief about your requirement"></textarea>
    <button class="btn btn-primary" type="submit">Request Callback</button>
    <div class="form-msg" role="status" aria-live="polite"></div>
  </form>
</div></section>

<section class="trust"><div class="container">
  <div><b>10/25/30* Years</b><span>Warranty</span></div>
  <div><b>45-90*</b><span>Days Delivery</span></div>
  <!-- <div><b>Quality First</b><span>Best quality work</span></div> -->
  <!-- <div><b>Any Size</b><span>No project too small</span></div> -->
</div></section>

<!-- SERVICES with photo cards -->
<section class="section bg-services">
  <div class="container">
    <div class="section-title"><h2>Our Popular <span>Services</span></h2><div class="bar"></div><p>Everything your home needs, under one roof.</p></div>
    <div class="grid g3">
      <a class="pcard p3" href="services.php"><div class="in"><span class="em">🛋️</span><h3>Interior Works</h3><p>Kitchens, wardrobes, false ceilings and full-home interiors.</p></div></a>
      <a class="pcard p6" href="services.php"><div class="in"><span class="em">🏠</span><h3>Home / Flat Renovation</h3><p>Kitchen, bathroom and complete renovation or remodel.</p></div></a>
      <a class="pcard p1" href="services.php"><div class="in"><span class="em">⚡</span><h3>Electrical Works</h3><p>Safe wiring, fittings, repairs and installations.</p></div></a>
      <a class="pcard p2" href="services.php"><div class="in"><span class="em">🚰</span><h3>Plumbing &amp; Gas Pipeline</h3><p>Plumbing works and copper gas pipeline installation.</p></div></a>
      <a class="pcard p4" href="services.php"><div class="in"><span class="em">🎨</span><h3>Painting &amp; Waterproofing</h3><p>Clean finishes and protection against leakage.</p></div></a>
      <a class="pcard p5" href="services.php"><div class="in"><span class="em">📹</span><h3>CCTV, UPS &amp; Solar</h3><p>CCTV, UPS/inverter/battery and solar water heaters.</p></div></a>
    </div>
    <p style="text-align:center;margin-top:34px"><a class="btn btn-dark" href="services.php">View All Services →</a></p>
  </div>
</section>

<!-- FEATURE with photo background -->
<section class="feature"><div class="container"><div class="box">
  <span class="eyebrow">Why choose us</span>
  <h2 style="margin-top:14px">As The General Contractor, We First Create <span>Trust &amp; Integrity</span></h2>
  <p>We treat every project with the same care, clear communication and commitment to deadlines.</p>
  <ul class="ticks">
    <li>We are passionate &amp; trustworthy</li>
    <li>Honest and dependable</li>
    <li>Always improving</li>
    <li>Project handover as per exact time schedule</li>
    <li>Providing best quality work</li>
  </ul>
  <p style="margin-top:22px"><a class="btn btn-primary" href="about.php">About Us</a></p>
</div></div></section>

<!-- PROCESS -->
<section class="section bg-process">
  <div class="container">
    <div class="section-title"><h2>How It <span>Works</span></h2><div class="bar"></div></div>
    <div class="timeline">
      <div class="tl"><i>1</i><h3>Call / Enquire</h3><p>Share your requirement by call, WhatsApp or the quote form.</p></div>
      <div class="tl"><i>2</i><h3>Site Visit</h3><p>We visit, measure and understand your needs.</p></div>
      <div class="tl"><i>3</i><h3>Quote &amp; Plan</h3><p>A clear estimate and work plan, no surprises.</p></div>
      <div class="tl"><i>4</i><h3>Work &amp; Handover</h3><p>Quality execution, handed over on schedule.</p></div>
    </div>
  </div>
</section>

<!-- PORTFOLIO STRIP -->
<section class="section bg-work">
  <div class="container">
    <div class="section-title"><h2>Our <span>Work</span></h2><div class="bar"></div><p>A glimpse of what we do — see more in the gallery.</p></div>
    <div class="strip">
      <a class="s1" href="gallery.php"><span>Interior Works</span></a>
      <a class="s2" href="gallery.php"><span>Kitchen Renovation</span></a>
      <a class="s3" href="gallery.php"><span>Bathroom Remodel</span></a>
      <a class="s4" href="gallery.php"><span>False Ceiling</span></a>
      <a class="s5" href="gallery.php"><span>Tiles &amp; Painting</span></a>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section bg-faq">
  <div class="container">
    <div class="section-title"><h2>Frequently Asked <span>Questions</span></h2><div class="bar"></div></div>
    <div class="faq">
      <details><summary>Do you take small jobs?</summary><p>Yes. No project is too small for us — from a single repair to a full renovation.</p></details>
      <details><summary>Which services do you offer?</summary><p>Electrical, plumbing, copper gas pipeline, false ceiling, interiors, tiles, painting, waterproofing, CCTV, UPS/inverter/battery, solar water heater, water level controllers and home/flat renovation.</p></details>
      <details><summary>How do I get a quote?</summary><p>Fill in the quote form, or call 9380989804 / 8892533841. We'll arrange a visit and share an estimate.</p></details>
      <details><summary>Do you help with home loans?</summary><p>Yes, we provide home loan assistance. Contact us to know more.</p></details>
    </div>
  </div>
</section>

<section class="cta-photo"><div class="container">
  <h2>Ready To Build Your <span>Dream Home?</span></h2>
  <p>Guaranteed fast &amp; reliable services. Get in touch today.</p>
  <a class="btn btn-outline" href="tel:+918892533841">📞 8892533841</a>
</div></section>

<?php include __DIR__ . '/includes/footer.php'; ?>
