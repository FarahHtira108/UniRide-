var btn = document.getElementById('menu-btn');
btn.addEventListener('click', function () {
  document.getElementById('sidebar').classList.toggle('open');
});
document.getElementById('q').addEventListener('input', function () {
  var v = this.value.toLowerCase();
  document.querySelectorAll('.search-table tbody tr').forEach(function (tr) {
    tr.style.display = tr.textContent.toLowerCase().indexOf(v) > -1 ? '' : 'none';
  });
});
