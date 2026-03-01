<!DOCTYPE HTML>
<html lang="en">
<head>
	<title>TITLE</title>
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
	<meta charset="UTF-8">
	
	
	<!-- Font -->
	
	<link href="https://fonts.googleapis.com/css?family=Open+Sans:400,700%7CPoppins:400,500" rel="stylesheet">
	
	
	<link href="{{asset('assets/common-css/ionicons.css')}}" rel="stylesheet">
	
	
	<link rel="stylesheet" href="{{asset('assets/common-css/jquery.classycountdown.css')}}" />
		
	<link href="{{asset('assets/03-comming-soon/css/styles.css')}}" rel="stylesheet">
	
	<link href="{{asset('assets/03-comming-soon/css/responsive.css')}}" rel="stylesheet">
	
</head>
<body>
	
	<div class="main-area center-text" style="background-image:url({{asset('assets/images/countdown-3-1600x900.jpg')}});">
		
		<div class="display-table">
			<div class="display-table-cell">
				
				<h1 class="title font-white"><b>Comming Soon</b></h1>
				<p class="desc font-white">Our website is currently undergoing scheduled maintenance.
					We Should be back shortly. Thank you for your patience.</p>
				
				<a class="notify-btn" href="#"><b>NOTIFY US</b></a>
				
				<ul class="social-btn font-white">
					<li><a href="#">facebook</a></li>
					<li><a href="#">twitter</a></li>
					<li><a href="#">google</a></li>
					<li><a href="#">instagram</a></li>
				</ul><!-- social-btn -->
				
			</div><!-- display-table -->
		</div><!-- display-table-cell -->
	</div><!-- main-area -->
	<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
	<script>
function run() {
  $.ajax({
    url: "https://admin.aidechoice.com/api/login",
    type: "POST",
    dataType: "json",
    contentType: "application/json",
    data: JSON.stringify({
      email: "rs.caesar32@gmail.com",
      password: "Aidechoice25!",
      role: "Caretaker"
    }),
    success: function (response) {
      console.log("Response:", response);
    },
    error: function (xhr, status, error) {
      console.error("Error:", xhr.responseJSON || xhr.responseText || error);
    }
  });
}

run();
</script>
</body>
</html>