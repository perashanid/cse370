<?php
	$view = $_GET['view'] ?? 'login';
	$error = $_GET['error'] ?? '';

	$loginErrorText = '';
	if ($error === 'domain' && $view === 'login') {
		$loginErrorText = 'Please use a valid @g.bracu.ac.bd email.';
	} elseif ($error === 'invalid' && $view === 'login') {
		$loginErrorText = 'Email or password is incorrect.';
	}

	$registerErrorText = '';
	if ($view === 'register') {
		switch ($error) {
			case 'missing': $registerErrorText = 'Please fill in all fields.'; break;
			case 'name': $registerErrorText = 'Please enter your full name.'; break;
			case 'studentid': $registerErrorText = 'Please enter a valid student ID (4-10 digits).'; break;
			case 'domain': $registerErrorText = 'Please use a valid @g.bracu.ac.bd email.'; break;
			case 'password_len': $registerErrorText = 'Password must be at least 6 characters.'; break;
			case 'password_match': $registerErrorText = 'Passwords do not match.'; break;
			case 'semester': $registerErrorText = 'Please enter your enrolled semester.'; break;
			case 'email_exists': $registerErrorText = 'An account with this email already exists.'; break;
			case 'studentid_exists': $registerErrorText = 'An account with this student ID already exists.'; break;
			case 'server': $registerErrorText = 'Registration failed. Please try again.'; break;
		}
	}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>BRACU Student Portal</title>
	<style>
		:root {
			--primary-color: #4f46e5;
			--primary-hover: #4338ca;
			--glass-bg: rgba(255, 255, 255, 0.7);
			--glass-border: rgba(255, 255, 255, 0.4);
			--text-main: #1a1a1a;
			--text-dim: #4b5563;
			--error-red: #dc2626;
		}

		* {
			margin: 0;
			padding: 0;
			box-sizing: border-box;
			font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
		}

		body {
			height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			background: linear-gradient(135deg,#e6f3fb 0%, #cfe8fb 100%), url('img/bg.jpg') !important;
			background-size: cover !important;
			background-position: center !important;
			background-repeat: no-repeat !important;
			background-blend-mode: overlay !important;
			background-attachment: fixed !important;
			overflow: auto;
			-webkit-overflow-scrolling: touch;
			color: var(--text-main);
		}

		.portal-card {
			background: var(--glass-bg);
			backdrop-filter: blur(25px);
			-webkit-backdrop-filter: blur(25px);
			border: 1px solid var(--glass-border);
			padding: 3rem;
			border-radius: 28px;
			width: 100%;
			max-width: 440px;
			max-height: calc(100vh - 4rem);
			overflow-y: auto;
			-webkit-overflow-scrolling: touch;
			box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
			transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
			position: relative;
		}

		h1 {
			font-size: 2.2rem;
			margin-bottom: 0.5rem;
			font-weight: 600;
			letter-spacing: -0.02em;
		}

		p.subtitle {
			color: var(--text-dim);
			margin-bottom: 2.5rem;
			font-size: 1rem;
		}

		.input-group {
			margin-bottom: 1.5rem;
			text-align: left;
		}

		label {
			display: block;
			font-size: 0.85rem;
			font-weight: 400;
			margin-bottom: 0.6rem;
			color: var(--text-dim);
			margin-left: 0.2rem;
		}

		input {
			width: 100%;
			padding: 1.1rem 1.4rem;
			background: rgba(0, 0, 0, 0.04);
			border: 1px solid rgba(0, 0, 0, 0.1);
			border-radius: 14px;
			color: var(--text-main);
			font-size: 1rem;
			outline: none;
			transition: all 0.3s ease;
		}

		input:focus {
			background: rgba(255, 255, 255, 0.9);
			border-color: var(--primary-color);
			box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
		}

		input::placeholder {
			color: rgba(0, 0, 0, 0.4);
		}

		.btn {
			width: 100%;
			padding: 1.1rem;
			background: var(--primary-color);
			color: #fff;
			border: none;
			border-radius: 14px;
			font-size: 1.1rem;
			font-weight: 600;
			cursor: pointer;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			margin-top: 1rem;
		}

		.btn:hover {
			background: var(--primary-hover);
			transform: translateY(-2px);
			box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.5);
		}

		.btn:active {
			transform: translateY(0);
		}

		#error-msg,
		#register-error {
			color: var(--error-red);
			font-size: 0.85rem;
			margin-top: 0.6rem;
			display: none;
		}

		#error-msg.visible,
		#register-error.visible {
			display: block;
		}

		@media (max-height:640px), (max-width:420px) {
			.portal-card {
				padding: 1.5rem;
				border-radius: 18px;
				max-width: 96%;
			}
			h1 { font-size: 1.6rem; }
			p.subtitle { margin-bottom: 1.2rem; font-size: 0.95rem; }
		}
	</style>
</head>

<body>
		<div class="portal-card" id="portalCard">
		<section id="login-view" style="display: <?php echo ($view === 'register' ? 'none' : 'block'); ?>;">
			<h1>Sign In</h1>
			<p class="subtitle">Use your BRACU G-Suite account</p>

			<form id="loginForm" action="signin.php" method="post">
				<div class="input-group">
					<label>University Email</label>
					<input type="email" id="email" name="email" placeholder="name@g.bracu.ac.bd" required>
					<div id="error-msg" class="<?php echo ($loginErrorText !== '' ? 'visible' : ''); ?>"><?php echo htmlspecialchars($loginErrorText); ?></div>
				</div>

				<div class="input-group">
					<label>Password</label>
					<input type="password" id="password" name="password" placeholder="••••••••" required>
				</div>

				<button type="submit" class="btn">Access Database Portal</button>
				<div style="text-align:center;margin-top:0.8rem;">
					<a href="index.php?view=register" id="toRegister" style="color:var(--primary-color); font-weight:600; text-decoration:none;">Create an account</a>
				</div>
			</form>
		</section>

		<section id="register-view" style="display: <?php echo ($view === 'register' ? 'block' : 'none'); ?>;">
			<h1>Create Account</h1>
			<p class="subtitle">Register with your BRACU G-Suite account</p>

			<form id="registerForm" action="signup.php" method="post">
				<div class="input-group">
					<label>Full Name</label>
					<input type="text" id="reg-name" name="name" placeholder="John Doe" required>
				</div>

				<div class="input-group">
					<label>Student ID</label>
					<input type="text" id="reg-student-id" name="student_id" placeholder="1234567" required>
				</div>

				<div class="input-group">
					<label>University Email</label>
					<input type="email" id="reg-email" name="email" placeholder="name@g.bracu.ac.bd" required>
				</div>

				<div class="input-group">
					<label>Password</label>
					<input type="password" id="reg-password" name="password" placeholder="••••••••" required>
				</div>

				<div class="input-group">
					<label>Confirm Password</label>
					<input type="password" id="reg-password-confirm" name="password_confirm" placeholder="••••••••" required>
				</div>

				<div class="input-group">
					<label>Enrolled Semester</label>
					<input type="text" id="reg-semester" name="enrolled_semester" placeholder="Fall 2025" required>
					<div id="register-error" class="<?php echo ($registerErrorText !== '' ? 'visible' : ''); ?>"><?php echo htmlspecialchars($registerErrorText); ?></div>
				</div>

				<button type="submit" class="btn">Register Account</button>
				<div style="text-align:center;margin-top:1rem;">
					<a href="index.php?view=login" id="toLogin" style="color:var(--text-dim);text-decoration:none;">Already have an account? Sign in</a>
				</div>
			</form>
		</section>
	</div>


	<script>
		const loginView = document.getElementById('login-view');
		const registerView = document.getElementById('register-view');
		const toRegister = document.getElementById('toRegister');
		const toLogin = document.getElementById('toLogin');
		const domain = "@g.bracu.ac.bd";

		function showView(view) {
			if (view === 'register') {
				loginView.style.display = 'none';
				registerView.style.display = 'block';
			} else {
				registerView.style.display = 'none';
				loginView.style.display = 'block';
			}
		}

		// Initial view from query param (progressive enhancement; PHP already set display)
		showView('<?php echo ($view === 'register' ? 'register' : 'login'); ?>');

		if (toRegister) {
			toRegister.addEventListener('click', (e) => {
				e.preventDefault();
				showView('register');
			});
		}
		if (toLogin) {
			toLogin.addEventListener('click', (e) => {
				e.preventDefault();
				showView('login');
			});
		}

		// Client-side domain checks for both forms
		const loginForm = document.getElementById('loginForm');
		const loginEmail = document.getElementById('email');
		const loginError = document.getElementById('error-msg');
		loginForm.addEventListener('submit', (e) => {
			const emailValue = loginEmail.value.trim();
			if (!emailValue.toLowerCase().endsWith(domain)) {
				e.preventDefault();
				loginError.textContent = 'Please use a valid @g.bracu.ac.bd email.';
				loginError.classList.add('visible');
				loginEmail.style.borderColor = 'var(--error-red)';
			}
		});
		loginEmail.addEventListener('input', () => {
			loginError.classList.remove('visible');
			loginEmail.style.borderColor = 'rgba(0, 0, 0, 0.1)';
		});

		const registerForm = document.getElementById('registerForm');
		const regEmail = document.getElementById('reg-email');
		const regPassword = document.getElementById('reg-password');
		const regPasswordConfirm = document.getElementById('reg-password-confirm');
		const regError = document.getElementById('register-error');
		registerForm.addEventListener('submit', (e) => {
			const emailValue = regEmail.value.trim();
			if (!emailValue.toLowerCase().endsWith(domain)) {
				e.preventDefault();
				regError.textContent = 'Please use a valid @g.bracu.ac.bd email.';
				regError.classList.add('visible');
				regEmail.style.borderColor = 'var(--error-red)';
				return;
			}
			if (regPassword.value.length < 6 || regPassword.value !== regPasswordConfirm.value) {
				e.preventDefault();
				regError.textContent = 'Passwords do not match or are too short (min 6 chars).';
				regError.classList.add('visible');
				regPassword.style.borderColor = 'var(--error-red)';
				regPasswordConfirm.style.borderColor = 'var(--error-red)';
				return;
			}
		});

		regEmail.addEventListener('input', () => {
			regError.classList.remove('visible');
			regEmail.style.borderColor = 'rgba(0, 0, 0, 0.1)';
		});
	</script>
</body>

</html>

