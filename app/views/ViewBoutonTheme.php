<!-- Bouton de changement de thème (à inclure UNE fois dans le corps de la page).
     Les paramètres GET courants (dont « page ») sont conservés, sinon le formulaire GET les effacerait. -->
<form method="GET" action="<?= h(base_url() . '/index.php') ?>">
    <?php foreach ($_GET as $k => $v): if ($k === 'theme' || !is_string($v)) { continue; } ?>
    <input type="hidden" name="<?= h((string) $k) ?>" value="<?= h($v) ?>">
    <?php endforeach; ?>
    <button
        class="theme"
        type="submit"
        name="theme"
        value="<?= h($themeAutre) ?>"
        aria-label="Changer de thème"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path d="M0 0h24v24H0z" fill="none" />
            <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                <path d="M9.173 14.83a4 4 0 1 1 5.657-5.657" />
                <path d="m11.294 12.707l.174.247a7.5 7.5 0 0 0 8.845 2.492A9 9 0 0 1 5.642 18.36M3 12h1m8-9v1M5.6 5.6l.7.7M3 21L21 3" />
            </g>
        </svg>
    </button>
</form>
