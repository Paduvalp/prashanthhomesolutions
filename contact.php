<?php
$pageTitle = 'Contact Us | Prashanth Home Solutions';
$activePage = 'contact';
include __DIR__ . '/includes/header.php';
?>

<section class="banner banner-contact"><div class="container">
  <h1>Contact <span>Us</span></h1>
  <p>Get in touch — guaranteed fast &amp; reliable services</p>
</div></section>

<section class="section">
  <div class="container contact-wrap">
    <div class="info-box">
      <h3>Get In Touch</h3>
<?php if ($site['proprietor'] !== ''): ?>
      <div class="info-item"><div class="i">👤</div><div><small>Proprietor</small><?= e($site['proprietor']) ?></div></div>
<?php endif; ?>
      <div class="info-item"><div class="i">📞</div><div><small>Call us</small><a href="<?= e(tel_link($site['phone'])) ?>"><?= e($site['phone']) ?></a></div></div>
      <div class="info-item"><div class="i wa"><?= whatsapp_icon() ?></div><div><small>WhatsApp</small><a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a></div></div>
      <div class="info-item"><div class="i">✉</div><div><small>Email</small><a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></div></div>
<?php if ($site['address'] !== ''): ?>
      <div class="info-item"><div class="i">📍</div><div><small>Address</small><?= nl2br(e($site['address'])) ?></div></div>
<?php endif; ?>
<?php if ($site['hours'] !== ''): ?>
      <div class="info-item"><div class="i">🕘</div><div><small>Working hours</small><?= e($site['hours']) ?></div></div>
<?php endif; ?>
      <p style="color:#bbb;margin-top:24px">Tell us about your project and we'll get back to you quickly.</p>
    </div>

    <form id="enquiry" action="send-mail.php" method="post">
    <input type="hidden" name="source" value="contact">
      <h3>Request A Free Quote</h3>
      <div class="row">
        <div><label for="name">Your Name</label><input id="name" name="name" required maxlength="80" placeholder="Full name"></div>
        <div><label for="phone">Phone Number</label><input id="phone" name="phone" type="tel" required maxlength="20" placeholder="Mobile number"></div>
      </div>
      <label for="service">Service Needed</label>
      <select id="service" name="service">
        <option>Select Scope of Work</option>
        <option>Electrical Works</option><option>Plumbing Works</option><option>Copper Gas Pipeline</option>
        <option>False Ceiling</option><option>Interior Works</option><option>Painting Works</option>
        <option>Tiles Work</option><option>Water Proofing</option><option>CCTV Installation</option>
        <option>UPS / Inverter / Battery</option><option>Solar Water Heater</option>
        <option>Kitchen Renovation</option><option>Bathroom Renovation</option>
        <option>Home / Flat Renovation</option><option>Home Loans</option><option>Other</option>
      </select>
      <label for="message">Message</label>
      <textarea id="message" name="message" maxlength="2000" placeholder="Tell us about your requirement"></textarea>
      <!-- Spam trap: leave this hidden field in place -->
      <div class="hp" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <button class="btn btn-primary" type="submit">Submit</button>
      <div class="form-msg" role="status" aria-live="polite"></div>
    </form>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
