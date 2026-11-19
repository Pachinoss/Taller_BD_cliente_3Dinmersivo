<?php
/** @var array<string, mixed> $query Consulta del bucle de admin.php. */
/** @var DtcCatalog $dtcCatalog Catálogo preparado por admin.php. */
$dtcVehicle = !empty($query['dtc_marca']) ? ['marca' => $query['dtc_marca'], 'modelo' => $query['dtc_modelo']] : null;
$diagnosis = $dtcCatalog->lookup($query['codigo'], $dtcVehicle);
$consultedAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $query['consultado_en']);
?>
<article class="admin-dtc-card" data-dtc-id="<?= (int) $query['id'] ?>">
  <header><span class="admin-dtc-code"><?= htmlspecialchars($diagnosis['code'], ENT_QUOTES) ?></span><time datetime="<?= htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?>"><?= $consultedAt ? $consultedAt->format('d/m/Y · H:i') : htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?></time></header>
  <h3><?= htmlspecialchars($diagnosis['meaning'], ENT_QUOTES) ?></h3>
  <p class="admin-dtc-client"><strong><?= htmlspecialchars($query['nombre'], ENT_QUOTES) ?></strong><br><a href="tel:<?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?></a> · <a href="mailto:<?= htmlspecialchars($query['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['email'], ENT_QUOTES) ?></a></p>
  <div class="admin-dtc-detail">
    <p><span><?= $dtcVehicle ? 'Vehículo consultado' : 'Vehículos del cliente (consulta general)' ?></span><?= htmlspecialchars($dtcVehicle ? $query['dtc_marca'] . ' ' . $query['dtc_modelo'] . ' · ' . $query['dtc_matricula'] : ($query['vehiculos'] ?: 'Sin vehículo registrado'), ENT_QUOTES) ?></p>
    <p><span>Diagnóstico inicial</span><?= htmlspecialchars($diagnosis['recommendation'], ENT_QUOTES) ?></p>
  </div>
  <?php if ($diagnosis['vehicle_reference']): $reference = $diagnosis['vehicle_reference']; ?>
    <details class="admin-dtc-reference"><summary>Referencia del fabricante</summary><p><?= htmlspecialchars($reference['applicability'], ENT_QUOTES) ?></p><p><?= htmlspecialchars($reference['scope'], ENT_QUOTES) ?></p><p><?= htmlspecialchars($reference['guidance'], ENT_QUOTES) ?></p><a href="<?= htmlspecialchars($reference['source']['url'], ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($reference['source']['title'], ENT_QUOTES) ?></a></details>
  <?php endif; ?>
  <button type="button" class="btn admin-dtc-delete" data-delete-dtc="<?= (int) $query['id'] ?>">Eliminar consulta</button>
</article>
