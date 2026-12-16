    <main>
        <div class="form-card">
            <h1>Logowanie</h1>

            <?php require __DIR__ . '/partials/form_error.php'; ?>

            <form method="post" action="<?= BASE_URL ?>/login">
                <?= \App\Csrf::field() ?>
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required>

                <label for="password">Hasło</label>
                <input type="password" id="password" name="password" required>

                <input type="submit" value="Zaloguj się">
            </form>

            <p class="form-link">Nie masz konta? <a href="<?= BASE_URL ?>/register">Zarejestruj się</a></p>
        </div>
    </main>