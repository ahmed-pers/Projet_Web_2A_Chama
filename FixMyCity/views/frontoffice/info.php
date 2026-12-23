<?php
// View: display only. Static information page.
?>
<?php require __DIR__ . '/partials/header.php'; ?>
  <section class="block">
    <div class="block-head">
      <span class="eyebrow">HOW TO USE</span>
      <h2>How to use FixMyCity</h2>
      <p>Five simple steps to report a problem in your city.</p>
    </div>

    <ol class="steps">
      <li>
        <h2>Add a photo</h2>
        <p>Take a picture of the problem or choose one from your phone.</p>
      </li>
      <li>
        <h2>Tell us where</h2>
        <p>Type the address or street, or enter the coordinates.</p>
      </li>
      <li>
        <h2>Choose the category</h2>
        <p>Pick the type of problem: road hole, trash, water leak...</p>
      </li>
      <li>
        <h2>Add details (optional)</h2>
        <p>Write a few words if you want to.</p>
      </li>
      <li>
        <h2>Send your report</h2>
        <p>Your report goes to the department in charge of that category.</p>
      </li>
    </ol>

    <a class="btn btn-primary" href="index.php?action=report_form">Start a report</a>
  </section>
<?php require __DIR__ . '/partials/footer.php'; ?>
