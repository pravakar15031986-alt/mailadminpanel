</div>

<!--  Sidebar Form Start -->
<div id="mySidebarsf3" class="sidebars">
  <div class="row p-3">
    <div class="col-9 my-auto">
      <h5 class="card-title mb-0" id="modalTitle">Modal Title</h5>
    </div>
    <div class="col-3 text-right">
      <a href="javascript:void(0)" class="closebtns" data-close-sidebar="mySidebarsf3" onclick="closeSidebar();">×</a>
    </div>
    <div class="col-12 mt-2" id="modalBody"></div>
  </div>
</div>
<!--  Sidebar Form End -->

</main>
<footer class="footer pt-1 pb-1">
  <div class="container-fluid">
    <div class="row text-muted">
      <div class="col-12 text-center">
        <p class="mb-0">
          <a class="text-muted" href="/" target="_blank"><strong>Email Admin</strong></a> - &copy; <a class="text-muted"
            href="https://secuodsoft.com" target="_blank"><strong>SecuodSoft</strong></a>
        </p>
      </div>
    </div>
  </div>
</footer>



</div>
</div>
</div>

<script src="assets/js/app.js"></script>
<!-- DataTables  & Plugins -->
<script src="assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<!-- SweetAlert2 -->
<script src="assets/plugins/sweetalert2/sweetalert2.min.js"></script>

<!-- Toastr -->
<script src="assets/plugins/toastr/toastr.min.js"></script>

<script src="assets/plugins/datepicker/js/bootstrap-datepicker.min.js"></script>
<!-- Select2 -->
<script src="assets/plugins/select2/js/select2.full.min.js"></script>


<!-- DataTables  & Plugins -->

<script src="assets/plugins/datable-buttons/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="assets/plugins/datable-buttons/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="assets/plugins/datable-buttons/jszip/jszip.min.js"></script>

<script src="assets/plugins/datable-buttons/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="assets/plugins/datable-buttons/datatables-buttons/js/buttons.colVis.min.js"></script>

<script src="assets/custom/js/dashboard.js"></script>





<script>
  $(function () {
    var Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000
    });

    $('.successmsg').click(function () {
      toastr.success('task details updated successfully.')
    });
    $('.infomessage').click(function () {
      toastr.info('Lorem ipsum dolor sit amet, consetetur sadipscing elitr.')
    });
    $('.erroemessage').click(function () {
      toastr.error('Lorem ipsum dolor sit amet, consetetur sadipscing elitr.')
    });
    $('.warningmessage').click(function () {
      toastr.warning('Lorem ipsum dolor sit amet, consetetur sadipscing elitr.')
    });


    $('#logoutbtn').click(function () {
      Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to Logout!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Logout!'
      }).then((result) => {
        logoutSubmit();
      })
    });

  });
</script>
<script type="text/javascript">
  $(window).on("load", function () {
    // Fade Out
    $(".loader").delay(500).fadeOut(500);
  });
</script>

<script>
  function openSidebar(id="mySidebarsf3", size="475px") {
    showLoader();
    closeAllSidebars(); // Optional: Close others first
    const el = document.getElementById(id);
    if (el) {
      el.style.width = size;
    }
    setTimeout(() => {
      hideloader();
    }, 8000);
  }

  function closeSidebar(id="mySidebarsf3") {
    const el = document.getElementById(id);
    if (el) {
      el.style.width = "0";
    }
  }

  // Optional: Close all sidebars
  function closeAllSidebars() {
    const sidebars = document.querySelectorAll('.sidebars');
    sidebars.forEach(sb => sb.style.width = "0");
  }

  function hideloader(){
    $(".loader").delay(500).fadeOut(500);

  }
  function showLoader(){
    $(".loader").fadeIn(500);
  }
</script>

<script>
(function() {
    let inactivityTime = 5 * 60 * 1000; // 5 minutes in ms
    // let inactivityTime = 10 * 1000; // 5 minutes in ms
    let timeoutId;

    function resetTimer() {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            location.reload(); // Refresh page
        }, inactivityTime);
    }

    // Track different kinds of activity
    window.onload = resetTimer;
    document.onmousemove = resetTimer;
    document.onkeypress = resetTimer;
    document.ontouchstart = resetTimer; // For mobile
    document.onclick = resetTimer;
    document.onscroll = resetTimer;
})();
</script>


</body>

</html>