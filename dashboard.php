<?php
require_once __DIR__ . '/includes/init_admin.php';
?>

      <!-- partial:partials/_navbar.html -->
     <?php include_once('includes/header.php');?>
      <!-- partial -->
      <div class="container-fluid page-body-wrapper">
        <!-- partial:partials/_sidebar.html -->
        <?php include_once('includes/sidebar.php');?>
        <!-- partial -->
        <div class="main-panel">
          <div class="content-wrapper">
            <div class="row">
              <div class="col-md-12 grid-margin">
                <div class="card">
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-12">
                        <div class="d-sm-flex align-items-baseline report-summary-header">
                          <h5 class="font-weight-semibold">Report Summary</h5> <span class="ml-auto">Updated Report</span> <button class="btn btn-icons border-0 p-2"><i class="icon-refresh"></i></button>
                        </div>
                      </div>
                    </div>
                    <div class="row ">
                      <div class=" col-md-6 report-inner-cards-wrapper">
                        <div class="report-inner-card color-1">
                        <div class="inner-card-text text-white">
                           <?php 
                        $totclass = TenantQuery::count($dbh, 'tblclass', $tenantId);
?>
                          <span class="report-title">Total Class</span>
                          <h4><?php echo htmlentities($totclass);?></h4>
                          <a href="manage-class.php"><span class="report-count"> View Classes</span></a>
                        </div>
                        <div class="inner-card-icon">
                          <i class="icon-rocket"></i>
                        </div>
                      </div>
                    </div>
                      <div class="col-md-6 report-inner-cards-wrapper">
                        <div class="report-inner-card color-2">
                        <div class="inner-card-text text-white">
                          <?php 
                        $totstu = TenantQuery::count($dbh, 'tblstudent', $tenantId);
?>
                          <span class="report-title">Total Students</span>
                          <h4><?php echo htmlentities($totstu);?></h4>
                          <a href="manage-students.php"><span class="report-count"> View Students</span></a>
                        </div>
                        <div class="inner-card-icon ">
                          <i class="icon-user"></i>
                        </div>
                      </div>
                    </div>
                      <div class="col-md-6 report-inner-cards-wrapper">
                        <div class="report-inner-card color-3">
                        <div class="inner-card-text text-white">
                          <?php 
                        $totnotice = TenantQuery::count($dbh, 'tblnotice', $tenantId);
?>
                          <span class="report-title">Total Class Notice</span>
                          <h4><?php echo htmlentities($totnotice);?></h4>
                          <a href="manage-notice.php"><span class="report-count"> View Notices</span></a>
                        </div>
                        <div class="inner-card-icon ">
                          <i class="icon-doc"></i>
                        </div>
                      </div>
                    </div>
                      <div class="col-md-6 report-inner-cards-wrapper">
                        <div class="report-inner-card color-4">
                        <div class="inner-card-text text-white">
                          <?php 
                        $totpublicnotice = TenantQuery::count($dbh, 'tblpublicnotice', $tenantId);
?>
                          <span class="report-title">Total Public Notice</span>
                          <h4><?php echo htmlentities($totpublicnotice);?></h4>
                          <a href="manage-public-notice.php"><span class="report-count"> View PublicNotices</span></a>
                        </div>
                        <div class="inner-card-icon">
                          <i class="icon-doc"></i>
                        </div>
                      </div>
                    </div>
                    </div>
                    <div class="row">
                      <div class="col-md-12">
                        <div id="piechart" style="width: 100%; height: 500px;"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
           
            
          </div>
          <!-- content-wrapper ends -->
          <!-- partial:partials/_footer.html -->
         <?php include_once('includes/footer.php');?>
          <!-- partial -->
        </div>
        <!-- main-panel ends -->
      </div>
      <!-- page-body-wrapper ends -->
    </div>
    <script type="text/javascript">
      google.charts.load('current', {'packages':['corechart']});
      google.charts.setOnLoadCallback(drawChart);

      function drawChart() {

        var data = google.visualization.arrayToDataTable([
          ['Task', 'Hours per Day'],
          ['Total Class',     <?= (int)$totclass ?>],
          ['Total Students',      <?= (int)$totstu ?>],
          ['Total Class Notice',  <?= (int)$totnotice ?>],
          ['Total Public Notice', <?= (int)$totpublicnotice ?>]
        ]);

        var options = {
          title: 'My Daily Activities'
        };

        var chart = new google.visualization.PieChart(document.getElementById('piechart'));

        chart.draw(data, options);
      }
    </script>
    <!-- container-scroller -->
    <!-- plugins:js -->