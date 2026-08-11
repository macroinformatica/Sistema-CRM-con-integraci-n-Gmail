<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?= $this->include('partials/alerts') ?>

<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Contactos</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class='bx bx-home-alt'></i></a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('contactos/importar') ?>">Importaciones</a></li>
                <li class="breadcrumb-item active" aria-current="page">Reporte #<?= esc($batch['id']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-2 col-6 mb-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <h3 class="mb-0"><?= esc($batch['total_rows']) ?></h3>
                <p class="text-muted mb-0">Filas totales</p>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-6 mb-3">
        <div class="card text-center h-100 border-success">
            <div class="card-body">
                <h3 class="mb-0 text-success"><?= esc($batch['valid_rows']) ?></h3>
                <p class="text-muted mb-0">Importados</p>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-6 mb-3">
        <div class="card text-center h-100 border-warning">
            <div class="card-body">
                <h3 class="mb-0 text-warning"><?= esc($batch['duplicate_rows']) ?></h3>
                <p class="text-muted mb-0">Duplicados</p>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-6 mb-3">
        <div class="card text-center h-100 border-danger">
            <div class="card-body">
                <h3 class="mb-0 text-danger"><?= esc($batch['invalid_rows']) ?></h3>
                <p class="text-muted mb-0">Con error</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-12 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="mb-1"><strong>Archivo:</strong> <?= esc($batch['original_filename']) ?></p>
                <p class="mb-0"><strong>Estado:</strong> <?= esc($batch['status']) ?></p>
                <?php if (! empty($batch['error_summary'])): ?>
                    <p class="mb-0 text-danger small mt-2"><?= esc($batch['error_summary']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5 class="card-title mb-3">Detalle de filas no importadas o marcadas</h5>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Fila</th>
                        <th>Motivo</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($errors)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Sin filas con incidencias. Todo se importó sin problemas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($errors as $error): ?>
                            <tr>
                                <td><?= esc($error['row_number']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($error['error_type']) ?></span></td>
                                <td><?= esc($error['error_message']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= $pager->links() ?>
    </div>
</div>

<?= $this->endSection() ?>
