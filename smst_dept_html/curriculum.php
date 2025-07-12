<?php include 'header.php'; ?>
<?php include 'navbar.php'; ?>

<section class="inner-banner-section">
  <div class="container-fluid">
    <div class="inside-title">
      Curriculum
      <hr />
    </div>
  </div>
  <img src="assets/images/about2.png" alt="" class="img-fluid" />
</section>

<section class="curriculum-section">
  <div class="container-fluid">
    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs" id="pdfTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button
          class="nav-link active"
          id="mst-tab"
          data-bs-toggle="tab"
          data-bs-target="#mst"
          type="button"
          role="tab">
          MEDICAL SCIENCE AND TECHNOLOGY
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button
          class="nav-link"
          id="mii-tab"
          data-bs-toggle="tab"
          data-bs-target="#mii"
          type="button"
          role="tab">
          MEDICAL IMAGING AND INFORMATICS
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button
          class="nav-link"
          id="bme-tab"
          data-bs-toggle="tab"
          data-bs-target="#bme"
          type="button"
          role="tab">
          BIOMEDICAL ENGINEERING
        </button>
      </li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content border p-3" id="pdfTabsContent">
      <div class="tab-pane fade show active" id="mst" role="tabpanel">
        <h2>MEDICAL SCIENCE AND TECHNOLOGY</h2>
        <iframe
          src="assets/images/pdf/pg_mm (1).pdf"
          width="100%"
          height="800px"></iframe>
      </div>
      <div class="tab-pane fade" id="mii" role="tabpanel">
        <h2>MEDICAL IMAGING AND INFORMATICS</h2>
        <iframe
          src="assets/images/pdf/pg_mm1.pdf"
          width="100%"
          height="800px"></iframe>
      </div>
      <div class="tab-pane fade" id="bme" role="tabpanel">
        <h2>BIOMEDICAL ENGINEERING</h2>
        <iframe
          src="assets/images/pdf/pg_mm2.pdf"
          width="100%"
          height="800px"></iframe>
      </div>
    </div>
  </div>
</section>
<?php include 'footer.php'; ?>