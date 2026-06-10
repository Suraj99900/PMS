</div><!-- .pms-content -->
</main><!-- .pms-main -->
</div><!-- .pms-layout -->

<script src="<?= PMS_ASSET_URL ?>js/pms.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  if (window.innerWidth <= 1024) {
    document.getElementById('sidebar').classList.toggle('open');
  } else {
    document.body.classList.toggle('sidebar-collapsed');
  }
});
</script>
</body>
</html>
