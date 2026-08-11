<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?= $this->include('partials/alerts') ?>

<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">Contactos</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class='bx bx-home-alt'></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">Importaciones</li>
            </ol>
        </nav>
    </div>
    <div class="ms-auto">
        <a href="<?= base_url('contactos/importar/nuevo') ?>" class="btn btn-primary">
            <i class="bx bx-upload"></i> Nueva importación
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Archivo</th>
                        <th>Estado</th>
                        <th>Total</th>
                        <th>Válidos</th>
                        <th>Duplicados</th>
                        <th>Errores</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($batches)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Todavía no hay importaciones.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($batches as $batch): ?>
                            <?php
                                $badge = match ($batch['status']) {
                                    'completed'              => 'bg-success',
                                    'completed_with_errors'  => 'bg-warning text-dark',
                                    'failed'                 => 'bg-danger',
                                    'processing'             => 'bg-info text-dark',
                                    default                  => 'bg-secondary',
                                };
                            ?>
                            <tr>
                                <td>#<?= esc($batch['id']) ?></td>
                                <td><?= esc($batch['original_filename']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= esc($batch['status']) ?></span></td>
                                <td><?= esc($batch['total_rows']) ?></td>
                                <td><?= esc($batch['valid_rows']) ?></td>
                                <td><?= esc($batch['duplicate_rows']) ?></td>
                                <td><?= esc($batch['invalid_rows']) ?></td>
                                <td><?= esc($batch['created_at']) ?></td>
                                <td>
                                    <a href="<?= base_url('contactos/importar/reporte/' . $batch['id']) ?>" class="btn btn-sm btn-outline-primary">
                                        Ver reporte
                                    </a>
                                </td>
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
