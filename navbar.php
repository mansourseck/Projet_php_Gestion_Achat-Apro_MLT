<nav class="navbar">
    <div class="navbar-container">
        <a class="navbar-brand" href="#">
            <img src="image/mlt.png" alt="Logo">
            Gestion achat et approvisionnement
        </a>
        <div class="navbar-right">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($auth->getCurrentUser()['nom'] ?? 'Utilisateur') ?></span>
            </div>
            <button class="btn-logout" onclick="window.location.href='logout.php'">
    <i class="fas fa-sign-out-alt"></i> Déconnexion
</button>

        </div>
    </div>
</nav>
<style>
    /* Navbar */
    .navbar {
        background: linear-gradient(135deg, #2465c4 0%, #1a5fb4 100%);
        color: var(--white);
        padding: 1rem 2rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .navbar-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        max-width: 100%;
    }

    .navbar-right {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .navbar-brand {
        display: flex;
        align-items: center;
        color: var(--white);
        font-size: 1.25rem;
        font-weight: bold;
        text-decoration: none;
    }

    .navbar-brand img {
        height: 40px;
        margin-right: 0.75rem;
    }

    .user-info {
        order: 1;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--white);
        font-size: 0.95rem;
    }

    .user-info i {
        font-size: 1.5rem;
    }

    .btn-logout {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.5rem 1rem;
    background-color: #487fedff; /* Bleu similaire aux autres boutons */
    color: var(--white);
    border: none;
    border-radius: 20px; /* Coins arrondis */
    font-size: 0.9rem;
    text-decoration: none;
    margin-right: 0.5rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    transition: background-color 0.3s ease;
    gap: 0.5rem;
}

.btn-logout:hover {
    background-color: #386daeff; /* Effet de survol */
}

</style>