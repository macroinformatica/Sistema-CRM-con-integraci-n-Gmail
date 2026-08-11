<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?= $this->include('partials/alerts') ?>

<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Panel</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="javascript:;"><i class='bx bx-home-alt'></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Tablero</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h4 class="card-title">¡Bienvenido, <?= esc(session('name')) ?>!</h4>
        <p class="card-text">
            Esta es la plantilla base (layout + sidebar + topbar) lista para que construyas
            los módulos de tu nuevo proyecto. El login, recuperación de contraseña y perfil
            ya funcionan.
        </p>
    </div>
</div>

<?= $this->endSection() ?>
