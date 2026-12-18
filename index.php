<?php
session_start();

$error = '';

if (isset($_POST['clogin'])) {
    require_once 'config.php';

    $tuser = trim($_POST['tuser'] ?? '');
    $tpass = md5($_POST['tpass'] ?? '');

    $db = new Database();

    // Cari pengguna berdasarkan username
    $d = $db->get("users", [
        'username' => $tuser
    ]);

    // Verifikasi password MD5
    if ($d && $d['password'] === $tpass) {

        $role = $d['role'];

        if (in_array($role, ['admin', 'petugas'], true)) {
            session_regenerate_id(true);

            $_SESSION['id_user'] = $d['id_user'];
            $_SESSION['nama'] = $d['nama'];
            $_SESSION['username'] = $d['username'];
            $_SESSION['role'] = $role;

            if ($role === 'admin') {
                header("Location: ./admin/");
                exit;
            }

            if ($role === 'petugas') {
                header("Location: ./petugas/");
                exit;
            }
        } else {
            $error = 'Role pengguna tidak dikenali!';
        }

    } else {
        $error = 'Username atau password salah!';
    }
}
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>SIBDI | Login</title>

    <meta name="theme-color" content="#354F45">

    <script>
        (() => {
            'use strict';

            const root = document.documentElement;
            const STORAGE_KEY = 'lte-theme';
            let stored = null;

            try {
                stored = localStorage.getItem(STORAGE_KEY);
            } catch {}

            const authored = root.getAttribute('data-bs-theme');
            let resolved = 'light';

            if (stored === 'dark' || stored === 'light') {
                resolved = stored;
            } else if (authored === 'dark' || authored === 'light') {
                resolved = authored;
            }

            root.setAttribute('data-bs-theme', resolved);
            root.style.colorScheme = resolved;
        })();
    </script>

    <link rel="preload" href="./assest/css/adminlte.css" as="style">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    >

    <link rel="stylesheet" href="./assest/css/adminlte.css">

    <style>
        :root {
            --sibdi-dark: #354F45;
            --sibdi-main: #52796F;
            --sibdi-light: #DDE5D8;
            --sibdi-bg: #F7F7F2;
        }

        body.login-page {
            position: relative;
            overflow-x: hidden;
            background:
                radial-gradient(
                    circle at 15% 20%,
                    rgba(82, 121, 111, 0.18),
                    transparent 42%
                ),
                radial-gradient(
                    circle at 85% 75%,
                    rgba(221, 229, 216, 0.7),
                    transparent 45%
                ),
                var(--sibdi-bg);
            animation: ambientShift 12s ease-in-out infinite alternate;
        }

        @keyframes ambientShift {
            0% {
                background-position: 0% 0%, 100% 100%, center;
            }

            100% {
                background-position: 12% 18%, 88% 82%, center;
            }
        }

        .theme-switch-floating {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1050;
        }

        .login-box {
            position: relative;
            z-index: 2;
        }

        .login-logo a {
            text-decoration: none;
            color: var(--sibdi-dark);
            letter-spacing: 0.04em;
        }

        .login-logo i {
            color: var(--sibdi-main);
        }

        .sibdi-subtitle {
            color: #718078;
            font-size: 0.85rem;
            letter-spacing: 0.04em;
        }

        .card.sibdi-card {
            border-radius: 1rem;
            border: 1px solid rgba(82, 121, 111, 0.18);
            box-shadow: 0 18px 40px rgba(40, 60, 50, 0.13);
            backdrop-filter: blur(8px);
        }

        .login-card-body {
            border-radius: 1rem;
            padding: 1.6rem;
        }

        .form-control:focus {
            border-color: var(--sibdi-main);
            box-shadow: 0 0 0 0.2rem rgba(82, 121, 111, 0.2);
        }

        .btn-masuk-anim {
            background: var(--sibdi-dark);
            border-color: var(--sibdi-dark);
            color: #fff;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-masuk-anim:hover {
            background: var(--sibdi-main);
            border-color: var(--sibdi-main);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(53, 79, 69, 0.25);
        }

        .btn-masuk-anim:active {
            transform: translateY(0);
        }

        .btn-toggle-pass {
            cursor: pointer;
        }

        .login-box-msg {
            color: #718078;
        }

        .sibdi-alert {
            font-size: 0.9rem;
            border-radius: 0.6rem;
        }

        [data-bs-theme="dark"] .login-logo a {
            color: #DDE5D8;
        }

        [data-bs-theme="dark"] .sibdi-subtitle {
            color: #adb9b1;
        }
    </style>
</head>

<body class="login-page">

    <!-- Tombol ganti tema -->
    <button
        type="button"
        class="btn btn-sm btn-outline-secondary rounded-pill theme-switch-floating shadow-sm"
        id="themeToggleBtn"
        title="Ganti Tema Terang / Gelap"
    >
        <i class="bi bi-sun-fill" id="themeToggleIcon"></i>
    </button>

    <main class="login-box">

        <!-- Logo SIBDI -->
        <div class="text-center mb-3">
            <div class="login-logo mb-0">
            <a href="#">
                <img src="assest/img/SIBDI.png"
                    alt="Logo SIBDI"
                    style="height: 70px; width: auto;">
            </a>
        </div>

            <p class="sibdi-subtitle mb-0">
                Sistem Informasi Budidaya Ikan
            </p>

        </div>

        <div class="card sibdi-card">

            <div class="card-body login-card-body">

                <p class="login-box-msg">
                    Silakan masuk menggunakan akun Anda
                </p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger sibdi-alert" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form action="" method="post">

                    <label class="visually-hidden" for="loginUsername">
                        Username
                    </label>

                    <div class="input-group mb-3">

                        <input
                            id="loginUsername"
                            type="text"
                            class="form-control"
                            placeholder="Username"
                            name="tuser"
                            autocomplete="username"
                            required
                        >

                        <div class="input-group-text">
                            <i class="bi bi-person-fill"></i>
                        </div>

                    </div>

                    <label class="visually-hidden" for="loginPassword">
                        Password
                    </label>

                    <div class="input-group mb-3">

                        <input
                            id="loginPassword"
                            type="password"
                            class="form-control"
                            placeholder="Password"
                            name="tpass"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="input-group-text btn-toggle-pass"
                            id="togglePassword"
                            title="Tampilkan / Sembunyikan Password"
                        >
                            <i
                                class="bi bi-eye-slash-fill"
                                id="togglePasswordIcon"
                            ></i>
                        </button>

                        <div class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </div>

                    </div>

                    <div class="d-grid">

                        <button
                            type="submit"
                            class="btn btn-masuk-anim fw-semibold"
                            name="clogin"
                            value="1"
                        >
                            <i class="bi bi-box-arrow-in-right me-2"></i>
                            Masuk
                        </button>

                    </div>

                </form>

            </div>

        </div>

        <p class="text-center mt-3 small text-secondary">
            &copy; <?= date('Y') ?> SIBDI
        </p>

    </main>

    <script>
        // Tampilkan / sembunyikan password
        document.getElementById('togglePassword')?.addEventListener('click', function () {

            const input = document.getElementById('loginPassword');
            const icon = document.getElementById('togglePasswordIcon');

            if (!input || !icon) return;

            const isPass = input.type === 'password';

            input.type = isPass ? 'text' : 'password';

            icon.className = isPass
                ? 'bi bi-eye-fill'
                : 'bi bi-eye-slash-fill';

        });

        // Ganti tema terang / gelap
        (() => {

            const root = document.documentElement;
            const btn = document.getElementById('themeToggleBtn');
            const icon = document.getElementById('themeToggleIcon');
            const STORAGE_KEY = 'lte-theme';

            const syncIcon = () => {

                if (!icon) return;

                const isDark = root.getAttribute('data-bs-theme') === 'dark';

                icon.className = isDark
                    ? 'bi bi-sun-fill'
                    : 'bi bi-moon-stars-fill';

            };

            syncIcon();

            btn?.addEventListener('click', () => {

                const next = root.getAttribute('data-bs-theme') === 'dark'
                    ? 'light'
                    : 'dark';

                root.setAttribute('data-bs-theme', next);
                root.style.colorScheme = next;

                try {
                    localStorage.setItem(STORAGE_KEY, next);
                } catch {}

                syncIcon();

            });

        })();
    </script>

    <script
        src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
    ></script>

    <script
        src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
    ></script>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
    ></script>

    <script src="./assest/js/adminlte.js"></script>

</body>
</html>
