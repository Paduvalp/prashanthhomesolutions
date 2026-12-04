<?php
$pageTitle = 'Gallery | Prashanth Home Solutions';
$activePage = 'gallery';
include __DIR__ . '/includes/header.php';
?>

<section class="banner banner-gallery"><div class="container">
  <h1>Our <span>Gallery</span></h1>
  <p>A look at the kind of work we deliver</p>
</div></section>

<section class="section">
  <div class="container">
    <div class="filters">
      <button class="on" data-f="all">All</button>
      <button data-f="kitch">Kitchen Renovation</button>
      <button data-f="bath">Bathroom Renovation</button>
      <button data-f="reno">Renovation</button>
      <button data-f="interior">Interior &amp; Ceiling</button>
      <button data-f="elec">Electrical &amp; Plumbing</button>      
      <!-- <button data-f="safety">CCTV &amp; Power</button> -->
    </div>

    <!-- To use your real photos: replace each emoji with <img src="images/your-photo.jpg" alt="..."> inside the .tile -->
    <div class="gallery">
      <div class="tile" data-c="reno" data-icon="🍳"><img src="images/gallery/kitchen8.jpeg" alt="kitchen-renov"><div class="cap">Kitchen renovation</div></div>
      <div class="tile" data-c="reno" data-icon="🍳"><img src="images/gallery/kitchen&god.jpeg" alt="kitchen-renov"><div class="cap">Kitchen renovation</div></div>
      <div class="tile" data-c="reno" data-icon="🛁"><img src="images/gallery/bathroom2.jpeg" alt="bathroom"><div class="cap">Bathroom renovation / remodel</div></div>
      <div class="tile" data-c="elec" data-icon="⚡"><img src="images/gallery/electric-5.jpeg" alt="electric"><div class="cap">Electrical wiring &amp; fittings</div></div>
      <div class="tile" data-c="reno" data-icon="🚰"><img src="images/gallery/bathroom.jpeg" alt="bathroom2"><div class="cap">Plumbing &amp; bathroom fittings</div></div>
      <div class="tile" data-c="interior" data-icon="🏗️"><img src="images/gallery/ceiling.jpeg" alt="ceiling"><div class="cap">False ceiling with cove lighting</div></div>
      <div class="tile" data-c="interior" data-icon="🛋️"><img src="images/gallery/hall6.jpeg" alt="interior"><div class="cap">Interior works</div></div>
      <div class="tile" data-c="reno" data-icon="🧱"><img src="images/gallery/hall.jpeg" alt="interior"><div class="cap">Tiles work</div></div>
      <div class="tile" data-c="interior" data-icon="🎨"><img src="images/gallery/hall10.jpeg" alt="painting"><div class="cap">Painting works</div></div>
      <div class="tile" data-c="reno" data-icon="🏠"><img src="images/gallery/hall2.jpeg" alt="hall"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen8.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen7.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen6.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen5.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen4.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen3.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="kitch" data-icon="🏠"><img src="images/gallery/kitchen.jpeg" alt="kitchen"><div class="cap">Home / flat renovation</div></div>
      <div class="tile" data-c="bath" data-icon="🏠"><img src="images/gallery/bathroom.jpeg" alt="bathroom"><div class="cap">Bathroom Renovation</div></div>
      <div class="tile" data-c="bath" data-icon="🏠"><img src="images/gallery/bathroom2.jpeg" alt="bathroom"><div class="cap">Bathroom Renovation</div></div>
      <div class="tile" data-c="bath" data-icon="🏠"><img src="images/gallery/bathroom6.jpeg" alt="bathroom"><div class="cap">Bathroom Renovation</div></div>
      <!-- <div class="tile" data-c="safety" data-icon="📹">📹<div class="cap">CCTV installation</div></div> -->
      <!-- <div class="tile" data-c="safety" data-icon="🔋">🔋<div class="cap">UPS, inverter &amp; battery</div></div> -->
      <!-- <div class="tile" data-c="safety" data-icon="☀️">☀️<div class="cap">Solar water heater</div></div> -->
    </div>
    <p class="note">Tap any tile to enlarge. Placeholders shown — swap in photos of your completed projects.</p>
  </div>
</section>

<div class="lightbox"><div></div><p></p></div>

<section class="cta-band"><div class="container">
  <h2>Like What You <span>See?</span></h2>
  <p>Let's plan your project together.</p>
  <a class="btn btn-primary" href="contact.php">Get In Touch</a>
</div></section>

<?php include __DIR__ . '/includes/footer.php'; ?>
