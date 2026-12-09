// small client-side validation
// (the real checks are also done in PHP, this is just here so the user
// gets an instant message instead of waiting for the page to reload)

document.addEventListener('DOMContentLoaded', function () {

  // 1) a date input must never be before today (used on the appointment form)
  var dateInputs = document.querySelectorAll('input[type="date"]');
  var today = new Date().toISOString().split('T')[0];
  dateInputs.forEach(function (input) {
    input.setAttribute('min', today);
  });

  // 2) show a small message under the form if something required is empty
  //    (the "required" attribute already blocks the browser, this is extra)
  var forms = document.querySelectorAll('form[data-validate]');
  forms.forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var ok = true;
      form.querySelectorAll('[required]').forEach(function (field) {
        if (!field.value.trim()) {
          ok = false;
        }
      });
      if (!ok) {
        e.preventDefault();
        alert('Please fill in all the required fields.');
      }
    });
  });

});
