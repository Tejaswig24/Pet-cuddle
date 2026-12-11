// Pet Cuddle — shared helpers

// Used by register.php (onsubmit). The server validates again, this is just a friendly early check.
function validateRegister() {
  var fields = [['name', 'Name'], ['species', 'Species'], ['age', 'Age']];
  for (var i = 0; i < fields.length; i++) {
    var el = document.getElementById(fields[i][0]);
    if (el && el.value.trim() === '') {
      alert(fields[i][1] + ' is required.');
      el.focus();
      return false;
    }
  }
  return true;
}

// Fade out green notices after a few seconds
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.notice').forEach(function (n) {
    if (n.style.color) return;                 // leave red error notices alone
    setTimeout(function () {
      n.style.transition = 'opacity .6s';
      n.style.opacity = '0';
      setTimeout(function () { n.remove(); }, 700);
    }, 6000);
  });
});
