<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?= $this->include('partials/alerts') ?>

<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Contactos</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class='bx bx-home-alt'></i></a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('contactos/importar') ?>">Importar</a></li>
                <li class="breadcrumb-item active" aria-current="page">Nuevo archivo</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">Importar contactos desde Excel/CSV</h5>

                <form action="<?= base_url('contactos/importar/subir') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="archivo" class="form-label">Archivo (.xlsx, .xls o .csv, máx. 10 MB)</label>
                        <input class="form-control" type="file" id="archivo" name="archivo" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-upload"></i> Subir y procesar
                    </button>
                    <a href="<?= base_url('contactos/importar') ?>" class="btn btn-outline-secondary">Ver historial</a>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title">Columnas reconocidas</h6>
                <p class="text-muted mb-2">
                    El sistema identifica las columnas por nombre (sin importar mayúsculas, acentos u orden).
                    Solo <strong>email</strong> es obligatoria.
                </p>
                <ul class="mb-3 ps-3">
                    <li><strong>email</strong> / correo / correo electrónico <span class="badge bg-danger">obligatoria</span></li>
                    <li>nombre / nombres</li>
                    <li>apellido / apellidos</li>
                    <li>teléfono / celular</li>
                    <li>empresa</li>
                    <li>cargo / puesto</li>
                    <li>país</li>
                    <li>consentimiento / permiso <span class="text-muted">(sí/no)</span></li>
                </ul>
                <p class="text-muted mb-0 small">
                    Filas con correo inválido, repetido en el archivo, o ya existente en la base,
                    quedan registradas en el reporte con el motivo — no se pierden en silencio.
                </p>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
