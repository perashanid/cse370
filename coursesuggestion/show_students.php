<html lang="en">
  <head>
      <meta charset="utf-8"/>
      <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
      <meta name="description" content="About the site"/>
      <meta name="author" content="Author name"/>
      <title> THE TITLE </title>
    
      <!-- core CSS -->
      <link href="css/bootstrap.min.css" rel="stylesheet"/>
      <link href="css/font-awesome.min.css" rel="stylesheet"/>
      <link href="css/animate.min.css" rel="stylesheet"/>
      <link href="css/main.css" rel="stylesheet"/> 
  </head>

  <body> 
    <!-- following section is used for creating the menubar in the webpage -->
	<section id="header">
		<div class="row">  
			<div class="col-md-2" style="font-size: 30px;color:#F2674A;"> ABC School </div>
			<div class="col-md-10" style="text-align: right"> 
				<a href="#"> Home </a> 
				<a href="#" style="margin-left: 20px;"> Students </a> 
				<a href="#" style="margin-left: 20px;"> Teachers  </a> 
			</div>
		</div>
	</section>
	
	<section id = "section1">
		<div class="title"> All Students List </div>
		<div style="margin-left:10%; margin-right:10%; margin-top:50px; margin-bottom:50px;text-align:center;background:#66b3ff;">
			<div class="row" style="padding:5px;"> 
				<div class="col-md-2">  Student ID </div>
				<div class="col-md-3">  Name </div>
				<div class="col-md-3">  Email </div>
				<div class="col-md-2">  CGPA </div>
				<div class="col-md-2">  Enrolled Semester </div>
		
			</div>
			
			<!-- here we will write php codes to fetch data from database and will show in the rows of this table -->
			
			<?php 
			require_once("dbconnect.php");
			$sql = "SELECT s.`StudentID`, u.`Name`, u.`Email`, s.`CGPA`, s.`Enrolled Semester` 
					FROM `student` s
					JOIN `user` u ON u.`ID` = s.`ID`
					ORDER BY s.`StudentID`";
			$result = mysqli_query($conn, $sql);
			if(mysqli_num_rows($result) > 0){
				while($row = mysqli_fetch_assoc($result)){
			?>
			<div class="row" style="padding:5px;"> 
				<div class="col-md-2">  <?php echo htmlspecialchars($row['StudentID']); ?> </div>
				<div class="col-md-3">  <?php echo htmlspecialchars($row['Name']); ?> </div>
				<div class="col-md-3">  <?php echo htmlspecialchars($row['Email']); ?> </div>
				<div class="col-md-2">  <?php echo htmlspecialchars($row['CGPA']); ?> </div>
				<div class="col-md-2">  <?php echo htmlspecialchars($row['Enrolled Semester']); ?> </div>
			</div>
			
			<?php 
				}				
			}
			?>
			
		</div>
		
		
		
		
		
	</section>

	
	<!----- Footer ----->
	<section id="footer"> 
	
	</section>
    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.isotope.min.js"></script>
    <script src="js/wow.min.js"></script>
  </body> 
</html>

